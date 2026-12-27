#!/usr/bin/env python3
"""
Kantorku Ai — Universal Multi-Provider Autonomous Coding Agent Runner
Supports Google Gemini API, Anthropic Claude API, OpenAI, OpenRouter, DeepSeek,
and any Custom OpenAI-Compatible Endpoint (Groq, Together, Ollama, vLLM).
Emits Kantorku stream-json NDJSON events for real-time 3D Office & Team Chat sync.
"""

from __future__ import annotations

import argparse
import base64
import fnmatch
import json
import os
import re
import shutil
import socket
import ssl
import subprocess
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path
from typing import Any

IMAGE_MIME_MAP = {
    ".png": "image/png",
    ".jpg": "image/jpeg",
    ".jpeg": "image/jpeg",
    ".webp": "image/webp",
    ".gif": "image/gif",
}
MAX_VISION_IMAGE_BYTES = 6 * 1024 * 1024
RETRYABLE_HTTP_CODES = {429, 500, 502, 503, 529}
BACKOFF_DELAYS = (1.5, 3.5, 7.0)
COMPACTION_TURN_THRESHOLD = 28
COMPACTION_KEEP_RECENT = 10
COMPACTION_CHAR_LIMIT = 1500
EXCLUDED_SEARCH_DIRS = {
    ".git",
    "node_modules",
    "vendor",
    ".dart_tool",
    "build",
    "dist",
    ".next",
    "__pycache__",
}

TEXT_ONLY_MODEL_PATTERNS = (
    "deepseek-chat",
    "deepseek-reasoner",
    "deepseek-coder",
    "deepseek-v3",
    "deepseek-r1",
    "qwen-coder",
    "qwen2.5-coder",
    "qwen-2.5-coder",
    "qwen3-coder",
    "qwq",
    "codestral",
    "devstral",
    "codellama",
    "starcoder",
    "yi-coder",
    "o1-mini",
    "o3-mini",
    "llama-3.1-",
    "llama-3.3-",
)


TOOLS_SPEC = [
    {
        "name": "read_file",
        "description": "Read a text or image file (.png/.jpg/.webp) inside the workspace (optionally line slice for text).",
        "parameters": {
            "type": "object",
            "properties": {
                "Path": {"type": "string", "description": "Relative or absolute path inside workspace"},
                "StartLine": {"type": "integer", "description": "1-based start line (optional)"},
                "EndLine": {"type": "integer", "description": "1-based end line (optional)"},
            },
            "required": ["Path"],
        },
    },
    {
        "name": "write_file",
        "description": "Create or overwrite a file inside the workspace.",
        "parameters": {
            "type": "object",
            "properties": {
                "Path": {"type": "string", "description": "Relative or absolute path inside workspace"},
                "Content": {"type": "string", "description": "Complete file contents"},
            },
            "required": ["Path", "Content"],
        },
    },
    {
        "name": "edit_file",
        "description": "Replace exact Target text with Replacement inside an existing file.",
        "parameters": {
            "type": "object",
            "properties": {
                "Path": {"type": "string", "description": "Relative or absolute path inside workspace"},
                "Target": {"type": "string", "description": "Exact existing string to replace"},
                "Replacement": {"type": "string", "description": "Replacement text"},
            },
            "required": ["Path", "Target", "Replacement"],
        },
    },
    {
        "name": "list_dir",
        "description": "List files and directories inside a workspace directory.",
        "parameters": {
            "type": "object",
            "properties": {
                "Path": {"type": "string", "description": "Directory path (default '.')"},
            },
        },
    },
    {
        "name": "grep_search",
        "description": "Fast regex or text search across files in the workspace (excludes node_modules, vendor, .git).",
        "parameters": {
            "type": "object",
            "properties": {
                "Query": {"type": "string", "description": "Regex or literal text pattern to search for"},
                "Path": {"type": "string", "description": "Optional directory or file path inside workspace (default '.')"},
            },
            "required": ["Query"],
        },
    },
    {
        "name": "find_by_name",
        "description": "Find files inside the workspace matching a filename/glob pattern (excludes node_modules, vendor, .git).",
        "parameters": {
            "type": "object",
            "properties": {
                "Pattern": {"type": "string", "description": "Substring or glob pattern such as '*.dart' or 'OrderController'"},
                "Path": {"type": "string", "description": "Optional subdirectory inside workspace (default '.')"},
            },
            "required": ["Pattern"],
        },
    },
    {
        "name": "generate_image",
        "description": "Generate an image asset (.png) from a detailed visual prompt and save it to OutputPath inside the workspace.",
        "parameters": {
            "type": "object",
            "properties": {
                "Prompt": {"type": "string", "description": "Detailed visual generation prompt"},
                "OutputPath": {"type": "string", "description": "Output PNG path inside workspace, e.g. 'public/images/hero.png'"},
                "AspectRatio": {
                    "type": "string",
                    "enum": ["1:1", "9:16", "16:9"],
                    "description": "Optional aspect ratio ('1:1', '9:16', or '16:9')",
                },
            },
            "required": ["Prompt", "OutputPath"],
        },
    },
    {
        "name": "run_command",
        "description": "Execute a non-interactive shell command inside the workspace (e.g. build, test, audit).",
        "parameters": {
            "type": "object",
            "properties": {
                "CommandLine": {"type": "string", "description": "Shell command to execute"},
                "toolSummary": {"type": "string", "description": "Short summary of the command"},
            },
            "required": ["CommandLine"],
        },
    },
]


def emit_ndjson(obj: dict[str, Any]) -> None:
    sys.stdout.write(json.dumps(obj, ensure_ascii=False) + "\n")
    sys.stdout.flush()


def model_supports_vision(provider: str, model: str) -> bool:
    p_low = provider.lower().strip()
    m_low = model.lower().strip()
    if p_low == "deepseek" and "vl" not in m_low and "vision" not in m_low:
        return False
    if any(pat in m_low for pat in TEXT_ONLY_MODEL_PATTERNS):
        if "-vl" not in m_low and "vision" not in m_low:
            return False
    return True


def resolve_safe_path(workspace: Path, raw_path: str) -> Path:
    p = Path(raw_path)
    target = p.resolve() if p.is_absolute() else (workspace / p).resolve()
    ws_real = workspace.resolve()
    if target != ws_real and ws_real not in target.parents:
        raise ValueError(f"Path outside workspace is not allowed: {raw_path}")
    return target


def build_ssl_context() -> ssl.SSLContext:
    ctx = ssl.create_default_context()
    ca_candidates: list[str] = []
    env_cert = os.environ.get("SSL_CERT_FILE", "").strip()
    if env_cert:
        ca_candidates.append(env_cert)
    try:
        import certifi  # type: ignore

        ca_candidates.append(certifi.where())
    except Exception:
        pass
    ca_candidates.extend(
        [
            "/etc/ssl/cert.pem",
            "/etc/ssl/certs/ca-certificates.crt",
            "/etc/pki/tls/certs/ca-bundle.crt",
            "/opt/homebrew/etc/ca-certificates/cert.pem",
        ]
    )
    for ca_file in ca_candidates:
        if ca_file and os.path.isfile(ca_file):
            try:
                ctx.load_verify_locations(cafile=ca_file)
                break
            except Exception:
                pass
    return ctx


def _parse_retry_after(headers: Any, default_delay: float) -> float:
    if not headers:
        return default_delay
    raw = headers.get("Retry-After") or headers.get("retry-after")
    if not raw:
        return default_delay
    try:
        parsed = float(str(raw).strip())
        if parsed > 0:
            return min(60.0, max(default_delay, parsed))
    except ValueError:
        pass
    return default_delay


def http_json(url: str, headers: dict[str, str], payload: dict[str, Any], timeout: int = 180) -> dict[str, Any]:
    body_bytes = json.dumps(payload).encode("utf-8")
    ctx = build_ssl_context()

    for attempt in range(len(BACKOFF_DELAYS) + 1):
        req = urllib.request.Request(
            url=url,
            data=body_bytes,
            headers={"Content-Type": "application/json", "User-Agent": "KantorkuAi/2.1", **headers},
            method="POST",
        )
        try:
            with urllib.request.urlopen(req, timeout=timeout, context=ctx) as resp:
                return json.loads(resp.read().decode("utf-8"))
        except urllib.error.HTTPError as err:
            body = err.read().decode("utf-8", errors="replace")
            if err.code in RETRYABLE_HTTP_CODES and attempt < len(BACKOFF_DELAYS):
                delay = _parse_retry_after(err.headers, BACKOFF_DELAYS[attempt])
                time.sleep(delay)
                continue
            raise RuntimeError(f"HTTP {err.code} from AI provider: {body[:600]}") from err
        except (urllib.error.URLError, TimeoutError, socket.timeout, ConnectionResetError, ssl.SSLError) as net_err:
            is_cert_err = isinstance(net_err, ssl.SSLCertVerificationError) or (
                isinstance(net_err, urllib.error.URLError)
                and isinstance(getattr(net_err, "reason", None), ssl.SSLCertVerificationError)
            )
            if not is_cert_err and attempt < len(BACKOFF_DELAYS):
                time.sleep(BACKOFF_DELAYS[attempt])
                continue
            raise RuntimeError(f"Network/timeout error from AI provider: {net_err}") from net_err

    raise RuntimeError("Exhausted retries calling AI provider.")


def _compact_tool_string(text: str) -> str:
    if len(text) <= COMPACTION_CHAR_LIMIT or "...[compacted " in text:
        return text
    head = text[:750]
    tail = text[-500:]
    omitted = len(text) - len(head) - len(tail)
    return f"{head}\n...[compacted {omitted} chars from earlier turn]...\n{tail}"


def compact_openai_messages(messages: list[dict[str, Any]]) -> None:
    if len(messages) <= COMPACTION_TURN_THRESHOLD:
        return
    cutoff = max(2, len(messages) - COMPACTION_KEEP_RECENT)
    for idx in range(2, cutoff):
        msg = messages[idx]
        role = msg.get("role")
        content = msg.get("content")
        if role == "tool" and isinstance(content, str) and len(content) > COMPACTION_CHAR_LIMIT:
            msg["content"] = _compact_tool_string(content)
        elif role == "user" and isinstance(content, list):
            has_img = any(isinstance(b, dict) and b.get("type") == "image_url" for b in content)
            if has_img:
                msg["content"] = "[Earlier visual inspection image(s) compacted to preserve context window]"


def compact_anthropic_messages(messages: list[dict[str, Any]]) -> None:
    if len(messages) <= COMPACTION_TURN_THRESHOLD:
        return
    cutoff = max(1, len(messages) - COMPACTION_KEEP_RECENT)
    for idx in range(1, cutoff):
        msg = messages[idx]
        if msg.get("role") != "user" or not isinstance(msg.get("content"), list):
            continue
        for block in msg["content"]:
            if not isinstance(block, dict) or block.get("type") != "tool_result":
                continue
            tr_content = block.get("content")
            if isinstance(tr_content, str) and len(tr_content) > COMPACTION_CHAR_LIMIT:
                block["content"] = _compact_tool_string(tr_content)
            elif isinstance(tr_content, list):
                compacted_sub: list[dict[str, Any]] = []
                for sub in tr_content:
                    if isinstance(sub, dict) and sub.get("type") == "image":
                        compacted_sub.append({"type": "text", "text": "[Earlier image block compacted]"})
                    elif isinstance(sub, dict) and sub.get("type") == "text" and isinstance(sub.get("text"), str):
                        compacted_sub.append({"type": "text", "text": _compact_tool_string(sub["text"])})
                    else:
                        compacted_sub.append(sub)
                block["content"] = compacted_sub


def compact_gemini_contents(contents: list[dict[str, Any]]) -> None:
    if len(contents) <= COMPACTION_TURN_THRESHOLD:
        return
    cutoff = max(1, len(contents) - COMPACTION_KEEP_RECENT)
    for idx in range(1, cutoff):
        parts = contents[idx].get("parts")
        if not isinstance(parts, list):
            continue
        new_parts: list[dict[str, Any]] = []
        for pt in parts:
            if not isinstance(pt, dict):
                continue
            if "inlineData" in pt:
                continue
            if "functionResponse" in pt and isinstance(pt["functionResponse"], dict):
                resp = pt["functionResponse"].get("response")
                if isinstance(resp, dict) and isinstance(resp.get("output"), str) and len(resp["output"]) > COMPACTION_CHAR_LIMIT:
                    resp["output"] = _compact_tool_string(resp["output"])
            new_parts.append(pt)
        contents[idx]["parts"] = new_parts


def _run_grep_search(workspace: Path, query: str, raw_path: str) -> str:
    if not query:
        return "Error: Query is required for grep_search."
    target = resolve_safe_path(workspace, raw_path or ".")
    if not target.exists():
        return f"Error: path not found: {raw_path}"

    rg_bin = shutil.which("rg")
    if rg_bin:
        cmd = [
            rg_bin,
            "-n",
            "--no-heading",
            "--color",
            "never",
            "--max-count",
            "80",
        ]
        for ex in EXCLUDED_SEARCH_DIRS:
            cmd.extend(["--glob", f"!{ex}/**"])
        cmd.extend(["--", query, str(target)])
        proc = subprocess.run(cmd, cwd=str(workspace), capture_output=True, text=True, timeout=30)
        out = (proc.stdout or "").strip()
        if not out:
            return f"No matches found for '{query}'."
        lines = out.splitlines()
        ws_prefix = str(workspace.resolve()) + os.sep
        cleaned = [ln.replace(ws_prefix, "", 1) for ln in lines[:150]]
        suffix = f"\n... ({len(lines) - 150} more matches truncated)" if len(lines) > 150 else ""
        return "\n".join(cleaned) + suffix

    try:
        regex = re.compile(query, re.IGNORECASE)
    except re.error:
        regex = re.compile(re.escape(query), re.IGNORECASE)

    matches: list[str] = []
    ws_real = workspace.resolve()
    files_to_scan = [target] if target.is_file() else target.rglob("*")
    for fpath in files_to_scan:
        if len(matches) >= 150:
            break
        if not fpath.is_file():
            continue
        rel_parts = fpath.relative_to(ws_real).parts
        if any(part in EXCLUDED_SEARCH_DIRS for part in rel_parts):
            continue
        if fpath.suffix.lower() in IMAGE_MIME_MAP or fpath.stat().st_size > 2 * 1024 * 1024:
            continue
        try:
            text = fpath.read_text(encoding="utf-8", errors="ignore")
        except Exception:
            continue
        rel_str = str(fpath.relative_to(ws_real))
        for line_no, line in enumerate(text.splitlines(), start=1):
            if regex.search(line):
                matches.append(f"{rel_str}:{line_no}: {line[:240]}")
                if len(matches) >= 150:
                    break

    return "\n".join(matches) if matches else f"No matches found for '{query}'."


def _run_find_by_name(workspace: Path, pattern: str, raw_path: str) -> str:
    pat = pattern.strip()
    if not pat:
        return "Error: Pattern is required for find_by_name."
    target = resolve_safe_path(workspace, raw_path or ".")
    if not target.is_dir():
        return f"Error: directory not found: {raw_path}"

    pat_low = pat.lower()
    has_glob = any(ch in pat_low for ch in ("*", "?", "["))
    ws_real = workspace.resolve()
    results: list[str] = []

    for root, dirs, files in os.walk(target):
        dirs[:] = sorted(d for d in dirs if d not in EXCLUDED_SEARCH_DIRS)
        root_path = Path(root)
        for fname in sorted(files):
            full = root_path / fname
            rel_str = str(full.relative_to(ws_real))
            fname_low = fname.lower()
            rel_low = rel_str.lower()
            matched = (
                fnmatch.fnmatch(fname_low, pat_low) or fnmatch.fnmatch(rel_low, pat_low)
                if has_glob
                else (pat_low in fname_low or pat_low in rel_low)
            )
            if matched:
                results.append(rel_str)
                if len(results) >= 200:
                    return "\n".join(results) + "\n... (truncated at 200 files)"

    return "\n".join(results) if results else f"No files matching '{pattern}'."


def _run_generate_image(
    workspace: Path,
    prompt: str,
    output_path: str,
    aspect_ratio: str,
    provider: str,
    base_url: str,
    api_key: str,
) -> str:
    clean_prompt = prompt.strip()
    if not clean_prompt:
        return "Error: Prompt is required for generate_image."
    target = resolve_safe_path(workspace, output_path)
    target.parent.mkdir(parents=True, exist_ok=True)
    ratio = aspect_ratio if aspect_ratio in ("1:1", "9:16", "16:9") else "1:1"
    rel_out = str(target.relative_to(workspace.resolve()))

    gemini_key = api_key if provider == "gemini" else os.environ.get("GEMINI_API_KEY", "").strip()
    if gemini_key:
        gemini_base = base_url.rstrip("/") if provider == "gemini" else "https://generativelanguage.googleapis.com/v1beta"
        g_headers = {"x-goog-api-key": gemini_key}
        last_err = ""

        # 1) Try gemini-2.5-flash-image via generateContent
        flash_url = f"{gemini_base}/models/gemini-2.5-flash-image:generateContent"
        for gen_cfg in (
            {"responseModalities": ["IMAGE", "TEXT"], "imageConfig": {"aspectRatio": ratio}},
            {"responseModalities": ["IMAGE", "TEXT"]},
        ):
            try:
                data = http_json(
                    flash_url,
                    g_headers,
                    {
                        "contents": [{"parts": [{"text": f"{clean_prompt} (aspect ratio {ratio})"}]}],
                        "generationConfig": gen_cfg,
                    },
                    timeout=120,
                )
                parts = ((data.get("candidates") or [{}])[0].get("content") or {}).get("parts") or []
                for pt in parts:
                    inline = pt.get("inlineData") or pt.get("inline_data")
                    if isinstance(inline, dict) and inline.get("data"):
                        img_bytes = base64.b64decode(inline["data"])
                        target.write_bytes(img_bytes)
                        return f"Generated image saved to {rel_out} ({len(img_bytes)} bytes, gemini-2.5-flash-image, {ratio})."
            except Exception as exc:
                last_err = str(exc)

        # 2) Fallback to imagen-3.0-generate-002 via predict
        try:
            imagen_url = f"{gemini_base}/models/imagen-3.0-generate-002:predict"
            data = http_json(
                imagen_url,
                g_headers,
                {
                    "instances": [{"prompt": clean_prompt}],
                    "parameters": {"sampleCount": 1, "aspectRatio": ratio},
                },
                timeout=120,
            )
            preds = data.get("predictions") or []
            b64_str = preds[0].get("bytesBase64Encoded") if preds and isinstance(preds[0], dict) else None
            if b64_str:
                img_bytes = base64.b64decode(b64_str)
                target.write_bytes(img_bytes)
                return f"Generated image saved to {rel_out} ({len(img_bytes)} bytes, imagen-3.0-generate-002, {ratio})."
        except Exception as exc:
            last_err = str(exc)

        return f"Error generating image via Gemini endpoint: {last_err or 'no image bytes returned'}"

    openai_key = api_key if provider == "openai" else os.environ.get("OPENAI_API_KEY", "").strip()
    if openai_key:
        oai_base = base_url.rstrip("/") if provider == "openai" else "https://api.openai.com/v1"
        img_url = f"{oai_base}/images/generations" if oai_base.endswith("/v1") else f"{oai_base}/v1/images/generations"
        oai_headers = {"Authorization": f"Bearer {openai_key}"}
        gpt_size = {"1:1": "1024x1024", "9:16": "1024x1536", "16:9": "1536x1024"}[ratio]
        dalle_size = {"1:1": "1024x1024", "9:16": "1024x1792", "16:9": "1792x1024"}[ratio]
        last_err = ""

        for payload in (
            {"model": "gpt-image-1", "prompt": clean_prompt, "n": 1, "size": gpt_size},
            {"model": "dall-e-3", "prompt": clean_prompt, "n": 1, "size": dalle_size, "response_format": "b64_json"},
        ):
            try:
                data = http_json(img_url, oai_headers, payload, timeout=120)
                item = (data.get("data") or [{}])[0]
                if item.get("b64_json"):
                    img_bytes = base64.b64decode(item["b64_json"])
                    target.write_bytes(img_bytes)
                    return f"Generated image saved to {rel_out} ({len(img_bytes)} bytes, {payload['model']}, {ratio})."
                if item.get("url"):
                    ctx = build_ssl_context()
                    with urllib.request.urlopen(str(item["url"]), timeout=60, context=ctx) as resp:
                        img_bytes = resp.read()
                    target.write_bytes(img_bytes)
                    return f"Generated image saved to {rel_out} ({len(img_bytes)} bytes, {payload['model']}, {ratio})."
            except Exception as exc:
                last_err = str(exc)

        return f"Error generating image via OpenAI endpoint: {last_err or 'no image returned'}"

    return (
        f"Image generation unavailable: provider '{provider}' has no native image generation endpoint "
        "and neither GEMINI_API_KEY nor OPENAI_API_KEY is configured in environment."
    )


def execute_tool(
    workspace: Path,
    name: str,
    args: dict[str, Any],
    *,
    supports_vision: bool = True,
    provider: str = "custom",
    base_url: str = "",
    api_key: str = "",
) -> tuple[str, dict[str, str] | None]:
    try:
        if name == "read_file":
            target = resolve_safe_path(workspace, str(args.get("Path", "")))
            if not target.is_file():
                return f"Error: file not found: {args.get('Path')}", None
            mime = IMAGE_MIME_MAP.get(target.suffix.lower())
            if mime:
                raw_bytes = target.read_bytes()
                rel_label = str(target.relative_to(workspace.resolve()))
                if not supports_vision:
                    return (
                        f"[Image file verified on disk: {rel_label} ({len(raw_bytes)} bytes) — current model is text-only, skipping base64 vision block]",
                        None,
                    )
                if len(raw_bytes) > MAX_VISION_IMAGE_BYTES:
                    return f"Image {target.name} is too large ({len(raw_bytes)} bytes; max {MAX_VISION_IMAGE_BYTES} bytes).", None
                b64 = base64.b64encode(raw_bytes).decode("ascii")
                return (
                    f"[Image loaded for visual inspection: {rel_label} ({mime}, {len(raw_bytes)} bytes)]",
                    {"mime": mime, "b64": b64, "label": rel_label},
                )
            lines = target.read_text(encoding="utf-8", errors="replace").splitlines()
            start = max(1, int(args.get("StartLine") or 1))
            end = min(len(lines), int(args.get("EndLine") or min(len(lines), start + 399)))
            sliced = [f"{idx}: {lines[idx - 1]}" for idx in range(start, end + 1)]
            return f"Showing lines {start}-{end} of {len(lines)}:\n" + "\n".join(sliced), None

        if name == "write_file":
            target = resolve_safe_path(workspace, str(args.get("Path", "")))
            target.parent.mkdir(parents=True, exist_ok=True)
            content = str(args.get("Content", ""))
            target.write_text(content, encoding="utf-8")
            return f"Wrote {len(content)} bytes to {target.relative_to(workspace.resolve())}", None

        if name == "edit_file":
            target = resolve_safe_path(workspace, str(args.get("Path", "")))
            if not target.is_file():
                return f"Error: file not found: {args.get('Path')}", None
            src = target.read_text(encoding="utf-8", errors="replace")
            old = str(args.get("Target", ""))
            new = str(args.get("Replacement", ""))
            if old not in src:
                return "Error: Target text not found in file. Read the file first to verify exact text.", None
            updated = src.replace(old, new, 1)
            target.write_text(updated, encoding="utf-8")
            return f"Updated {target.relative_to(workspace.resolve())}", None

        if name == "list_dir":
            rel = str(args.get("Path") or ".")
            target = resolve_safe_path(workspace, rel)
            if not target.is_dir():
                return f"Error: directory not found: {rel}", None
            entries = sorted(target.iterdir(), key=lambda x: (not x.is_dir(), x.name.lower()))
            out = [f"{'[DIR]' if e.is_dir() else '[FILE]'} {e.name}" for e in entries[:200]]
            return ("\n".join(out) if out else "(empty directory)"), None

        if name == "grep_search":
            return _run_grep_search(workspace, str(args.get("Query") or ""), str(args.get("Path") or ".")), None

        if name == "find_by_name":
            return _run_find_by_name(workspace, str(args.get("Pattern") or ""), str(args.get("Path") or ".")), None

        if name == "generate_image":
            msg = _run_generate_image(
                workspace=workspace,
                prompt=str(args.get("Prompt") or ""),
                output_path=str(args.get("OutputPath") or ""),
                aspect_ratio=str(args.get("AspectRatio") or "1:1"),
                provider=provider,
                base_url=base_url,
                api_key=api_key,
            )
            return msg, None

        if name == "run_command":
            cmd = str(args.get("CommandLine", "")).strip()
            if not cmd:
                return "Error: empty CommandLine", None
            proc = subprocess.run(
                cmd,
                shell=True,
                cwd=str(workspace),
                capture_output=True,
                text=True,
                timeout=300,
            )
            combined = (proc.stdout or "") + ("\n" + proc.stderr if proc.stderr else "")
            if len(combined) > 12000:
                combined = combined[:6000] + "\n...[truncated]...\n" + combined[-5000:]
            return f"Exit code: {proc.returncode}\n{combined.strip()}", None

        return f"Error: unknown tool '{name}'", None
    except Exception as exc:
        return f"Tool execution error ({name}): {exc}", None


def run_openai_compatible_loop(
    provider: str,
    base_url: str,
    api_key: str,
    model: str,
    system_prompt: str,
    user_prompt: str,
    workspace: Path,
    max_steps: int,
) -> tuple[str, int, int, bool]:
    url = base_url.rstrip("/") + "/chat/completions"
    headers = {"Authorization": f"Bearer {api_key}"}
    if "openrouter.ai" in url:
        headers["HTTP-Referer"] = "https://kantorku.ai"
        headers["X-Title"] = "Kantorku Ai"

    supports_vision = model_supports_vision(provider, model)
    tools = [
        {
            "type": "function",
            "function": {
                "name": t["name"],
                "description": t["description"],
                "parameters": t["parameters"],
            },
        }
        for t in TOOLS_SPEC
    ]
    messages: list[dict[str, Any]] = [
        {"role": "system", "content": system_prompt},
        {"role": "user", "content": user_prompt},
    ]
    in_tok = 0
    out_tok = 0
    step_idx = 1
    final_text = ""

    for _ in range(max_steps):
        compact_openai_messages(messages)
        data = http_json(url, headers, {"model": model, "messages": messages, "tools": tools})
        usage = data.get("usage") or {}
        in_tok += int(usage.get("prompt_tokens") or 0)
        out_tok += int(usage.get("completion_tokens") or 0)

        choice = (data.get("choices") or [{}])[0]
        msg = choice.get("message") or {}
        content = msg.get("content") or ""
        tool_calls = msg.get("tool_calls") or []

        if isinstance(content, str) and content.strip():
            final_text = content.strip()
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "agent_response",
                        "state": "DONE",
                        "text_delta": final_text,
                        "agent_response": {"text": final_text},
                        "duration_seconds": 0.8,
                    },
                }
            )
            step_idx += 1

        if not tool_calls:
            return final_text or "Tugas selesai dieksekusi.", in_tok, out_tok, True

        messages.append(msg)
        pending_images: list[dict[str, str]] = []
        for tc in tool_calls:
            fn = tc.get("function") or {}
            t_name = str(fn.get("name") or "")
            raw_args = fn.get("arguments") or "{}"
            try:
                parsed_args = json.loads(raw_args) if isinstance(raw_args, str) else raw_args
            except Exception:
                parsed_args = {}

            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "ACTIVE",
                        "tool_info": {"name": t_name, "parameters": parsed_args},
                    },
                }
            )
            t0 = time.time()
            result_str, img_payload = execute_tool(
                workspace,
                t_name,
                parsed_args,
                supports_vision=supports_vision,
                provider=provider,
                base_url=base_url,
                api_key=api_key,
            )
            dur = round(max(0.1, time.time() - t0), 2)
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "DONE",
                        "duration_seconds": dur,
                        "tool_info": {"name": t_name, "parameters": parsed_args, "output": result_str[:500]},
                    },
                }
            )
            step_idx += 1
            messages.append(
                {
                    "role": "tool",
                    "tool_call_id": tc.get("id") or f"call_{step_idx}",
                    "content": result_str,
                }
            )
            if img_payload and supports_vision:
                pending_images.append(img_payload)
        if pending_images and supports_vision:
            img_blocks: list[dict[str, Any]] = [
                {"type": "text", "text": "Attached image(s) from read_file for visual inspection:"}
            ]
            for ip in pending_images:
                img_blocks.append(
                    {"type": "image_url", "image_url": {"url": f"data:{ip['mime']};base64,{ip['b64']}"}}
                )
            messages.append({"role": "user", "content": img_blocks})

    return final_text or f"Batas langkah agen ({max_steps}) tercapai sebelum tugas selesai.", in_tok, out_tok, False


def run_anthropic_loop(
    base_url: str,
    api_key: str,
    model: str,
    system_prompt: str,
    user_prompt: str,
    workspace: Path,
    max_steps: int,
) -> tuple[str, int, int, bool]:
    url = base_url.rstrip("/") + "/v1/messages"
    headers = {
        "x-api-key": api_key,
        "anthropic-version": "2023-06-01",
    }
    supports_vision = model_supports_vision("anthropic", model)
    tools = [
        {
            "name": t["name"],
            "description": t["description"],
            "input_schema": t["parameters"],
        }
        for t in TOOLS_SPEC
    ]
    messages: list[dict[str, Any]] = [{"role": "user", "content": user_prompt}]
    in_tok = 0
    out_tok = 0
    step_idx = 1
    final_text = ""

    for _ in range(max_steps):
        compact_anthropic_messages(messages)
        data = http_json(
            url,
            headers,
            {
                "model": model,
                "max_tokens": 8192,
                "system": system_prompt,
                "messages": messages,
                "tools": tools,
            },
        )
        usage = data.get("usage") or {}
        in_tok += int(usage.get("input_tokens") or 0)
        out_tok += int(usage.get("output_tokens") or 0)

        blocks = data.get("content") or []
        tool_uses = []
        for b in blocks:
            if b.get("type") == "text" and str(b.get("text", "")).strip():
                final_text = str(b["text"]).strip()
                emit_ndjson(
                    {
                        "event": "step_update",
                        "step_update": {
                            "step_index": step_idx,
                            "step_type": "agent_response",
                            "state": "DONE",
                            "text_delta": final_text,
                            "duration_seconds": 0.8,
                        },
                    }
                )
                step_idx += 1
            elif b.get("type") == "tool_use":
                tool_uses.append(b)

        if not tool_uses:
            return final_text or "Tugas selesai dieksekusi.", in_tok, out_tok, True

        messages.append({"role": "assistant", "content": blocks})
        tool_results = []
        for tu in tool_uses:
            t_name = str(tu.get("name") or "")
            parsed_args = tu.get("input") if isinstance(tu.get("input"), dict) else {}
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "ACTIVE",
                        "tool_info": {"name": t_name, "parameters": parsed_args},
                    },
                }
            )
            t0 = time.time()
            result_str, img_payload = execute_tool(
                workspace,
                t_name,
                parsed_args,
                supports_vision=supports_vision,
                provider="anthropic",
                base_url=base_url,
                api_key=api_key,
            )
            dur = round(max(0.1, time.time() - t0), 2)
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "DONE",
                        "duration_seconds": dur,
                        "tool_info": {"name": t_name, "parameters": parsed_args, "output": result_str[:500]},
                    },
                }
            )
            step_idx += 1
            tr_content: Any = result_str
            if img_payload and supports_vision:
                tr_content = [
                    {"type": "text", "text": result_str},
                    {
                        "type": "image",
                        "source": {
                            "type": "base64",
                            "media_type": img_payload["mime"],
                            "data": img_payload["b64"],
                        },
                    },
                ]
            tool_results.append(
                {
                    "type": "tool_result",
                    "tool_use_id": tu.get("id"),
                    "content": tr_content,
                }
            )
        messages.append({"role": "user", "content": tool_results})

    return final_text or f"Batas langkah agen ({max_steps}) tercapai sebelum tugas selesai.", in_tok, out_tok, False


def run_gemini_loop(
    base_url: str,
    api_key: str,
    model: str,
    system_prompt: str,
    user_prompt: str,
    workspace: Path,
    max_steps: int,
) -> tuple[str, int, int, bool]:
    clean_model = model.removeprefix("models/")
    url = f"{base_url.rstrip('/')}/models/{clean_model}:generateContent"
    gemini_headers = {"x-goog-api-key": api_key}
    supports_vision = model_supports_vision("gemini", clean_model)
    fn_decls = [
        {
            "name": t["name"],
            "description": t["description"],
            "parameters": t["parameters"],
        }
        for t in TOOLS_SPEC
    ]
    contents: list[dict[str, Any]] = [{"role": "user", "parts": [{"text": user_prompt}]}]
    in_tok = 0
    out_tok = 0
    step_idx = 1
    final_text = ""

    for _ in range(max_steps):
        compact_gemini_contents(contents)
        data = http_json(
            url,
            gemini_headers,
            {
                "systemInstruction": {"parts": [{"text": system_prompt}]},
                "contents": contents,
                "tools": [{"functionDeclarations": fn_decls}],
            },
        )
        usage = data.get("usageMetadata") or {}
        in_tok += int(usage.get("promptTokenCount") or 0)
        out_tok += int(usage.get("candidatesTokenCount") or 0)

        cand = (data.get("candidates") or [{}])[0]
        model_content = cand.get("content") or {"role": "model", "parts": []}
        parts = model_content.get("parts") or []
        fn_calls = []

        for pt in parts:
            if "text" in pt and str(pt["text"]).strip():
                final_text = str(pt["text"]).strip()
                emit_ndjson(
                    {
                        "event": "step_update",
                        "step_update": {
                            "step_index": step_idx,
                            "step_type": "agent_response",
                            "state": "DONE",
                            "text_delta": final_text,
                            "duration_seconds": 0.8,
                        },
                    }
                )
                step_idx += 1
            if "functionCall" in pt:
                fn_calls.append(pt["functionCall"])

        if not fn_calls:
            return final_text or "Tugas selesai dieksekusi.", in_tok, out_tok, True

        contents.append(model_content)
        resp_parts = []
        for fc in fn_calls:
            t_name = str(fc.get("name") or "")
            parsed_args = fc.get("args") if isinstance(fc.get("args"), dict) else {}
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "ACTIVE",
                        "tool_info": {"name": t_name, "parameters": parsed_args},
                    },
                }
            )
            t0 = time.time()
            result_str, img_payload = execute_tool(
                workspace,
                t_name,
                parsed_args,
                supports_vision=supports_vision,
                provider="gemini",
                base_url=base_url,
                api_key=api_key,
            )
            dur = round(max(0.1, time.time() - t0), 2)
            emit_ndjson(
                {
                    "event": "step_update",
                    "step_update": {
                        "step_index": step_idx,
                        "step_type": "tool",
                        "tool_name": t_name,
                        "state": "DONE",
                        "duration_seconds": dur,
                        "tool_info": {"name": t_name, "parameters": parsed_args, "output": result_str[:500]},
                    },
                }
            )
            step_idx += 1
            resp_parts.append(
                {
                    "functionResponse": {
                        "name": t_name,
                        "response": {"output": result_str},
                    }
                }
            )
            if img_payload and supports_vision:
                resp_parts.append(
                    {
                        "inlineData": {
                            "mimeType": img_payload["mime"],
                            "data": img_payload["b64"],
                        }
                    }
                )
        contents.append({"role": "user", "parts": resp_parts})

    return final_text or f"Batas langkah agen ({max_steps}) tercapai sebelum tugas selesai.", in_tok, out_tok, False


def main() -> int:
    parser = argparse.ArgumentParser(description="Kantorku Universal Multi-Provider Agent Runner")
    parser.add_argument("--provider", required=True, choices=["gemini", "anthropic", "openai", "openrouter", "deepseek", "custom"])
    parser.add_argument("--base-url", required=True)
    parser.add_argument("--model", required=True)
    parser.add_argument("--workspace", required=True)
    parser.add_argument("--prompt-file", required=True)
    parser.add_argument("--max-steps", type=int, default=100)
    args = parser.parse_args()

    api_key = os.environ.get("KANTOR_UNIVERSAL_API_KEY", "").strip()
    if not api_key:
        sys.stderr.write("Error: KANTOR_UNIVERSAL_API_KEY environment variable is empty.\n")
        return 2

    workspace = Path(args.workspace).resolve()
    workspace.mkdir(parents=True, exist_ok=True)
    user_prompt = Path(args.prompt_file).read_text(encoding="utf-8")

    system_prompt = (
        "Anda adalah spesialis senior di Kantorku Ai. Patuhi 100% catatan revisi manual, brief, "
        "dan lampiran referensi klien sebagai prioritas tertinggi. Kerjakan instruksi secara tuntas, "
        "rapi, cepat, anti-slop, dan berstandar agensi produksi mahal di dalam direktori workspace. "
        "Gunakan tool read_file, write_file, edit_file, list_dir, grep_search, find_by_name, "
        "generate_image, dan run_command secara efisien, dan berikan update ringkas dalam Bahasa Indonesia."
    )

    try:
        if args.provider == "gemini":
            summary, in_tok, out_tok, completed = run_gemini_loop(
                args.base_url, api_key, args.model, system_prompt, user_prompt, workspace, args.max_steps
            )
        elif args.provider == "anthropic":
            summary, in_tok, out_tok, completed = run_anthropic_loop(
                args.base_url, api_key, args.model, system_prompt, user_prompt, workspace, args.max_steps
            )
        else:
            summary, in_tok, out_tok, completed = run_openai_compatible_loop(
                args.provider, args.base_url, api_key, args.model, system_prompt, user_prompt, workspace, args.max_steps
            )

        usage_obj = {"input_tokens": in_tok, "output_tokens": out_tok}
        result_obj: dict[str, Any] = {
            "status": "SUCCESS" if completed else "FAILED",
            "response": summary,
            "usage": usage_obj,
        }
        if not completed:
            result_obj["error"] = f"Belum selesai — proses berhenti pada batas langkah ({args.max_steps})."

        emit_ndjson(
            {
                "event": "result",
                "result": result_obj,
                "usage": usage_obj,
            }
        )
        return 0 if completed else 3
    except Exception as exc:
        sys.stderr.write(f"Universal Agent Error ({args.provider}/{args.model}): {exc}\n")
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
