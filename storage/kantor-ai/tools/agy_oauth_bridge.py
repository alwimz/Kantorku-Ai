#!/usr/bin/env python3
"""
Cross-platform bridge for Antigravity CLI (`agy`) Google OAuth login.
Uses PTY on POSIX (macOS/Linux) and detached stdio pipes on Windows so web users
can sign in with Google directly from the browser without opening a terminal.
"""
from __future__ import annotations

import argparse
import json
import os
import queue
import re
import signal
import struct
import subprocess
import sys
import threading
import time
from datetime import datetime, timezone
from urllib.parse import parse_qs, urlparse

IS_WINDOWS = os.name == "nt"
if not IS_WINDOWS:
    import fcntl
    import pty
    import select
    import termios


OAUTH_URL_RE = re.compile(r"https://accounts\.google\.com/o/oauth2/auth[^\s\x07\x1b\"'<>]+")
OSC_RE = re.compile(r"\x1b\]8;[^\x07\x1b]*(?:\x07|\x1b\\)")
ANSI_RE = re.compile(r"\x1b\[[0-9;?]*[A-Za-z]")


def iso_now() -> str:
    return datetime.now(timezone.utc).isoformat()


def write_state(session_file: str, data: dict) -> None:
    os.makedirs(os.path.dirname(session_file), exist_ok=True)
    payload = json.dumps(data, indent=2)
    tmp = f"{session_file}.tmp"
    for attempt in range(8):
        try:
            with open(tmp, "w", encoding="utf-8") as fh:
                fh.write(payload)
            os.replace(tmp, session_file)
            return
        except OSError:
            if attempt < 7:
                time.sleep(0.04)
    with open(session_file, "w", encoding="utf-8") as fh:
        fh.write(payload)


def append_log(log_file: str, msg: str) -> None:
    try:
        os.makedirs(os.path.dirname(log_file), exist_ok=True)
        with open(log_file, "a", encoding="utf-8", errors="replace") as lf:
            lf.write(f"[{iso_now()}] {msg}\n")
    except OSError:
        pass


def extract_code(raw: str) -> str:
    val = raw.strip()
    if not val:
        return ""
    if val.startswith("http://") or val.startswith("https://"):
        parsed = urlparse(val)
        qs = parse_qs(parsed.query)
        if "code" in qs and qs["code"]:
            return qs["code"][0].strip()
    return val


def token_ready(token_paths: list[str], initial_mtimes: dict[str, float]) -> bool:
    for token_path in token_paths:
        try:
            st = os.stat(token_path)
            if st.st_size <= 0:
                continue
            prev_mtime = initial_mtimes.get(token_path, 0.0)
            if prev_mtime > 0:
                if st.st_mtime > prev_mtime:
                    return True
            else:
                return True
        except OSError:
            continue
    return False


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--home", required=True)
    parser.add_argument("--session-file", required=True)
    parser.add_argument("--code-file", required=True)
    parser.add_argument("--binary", required=True)
    parser.add_argument("--timeout", type=int, default=300)
    args = parser.parse_args()

    norm_home = os.path.abspath(args.home)
    os.makedirs(norm_home, exist_ok=True)
    log_file = os.path.splitext(args.session_file)[0] + ".log"
    append_log(log_file, f"start pid={os.getpid()} py={sys.executable} bin={args.binary} home={norm_home}")
    cli_dir = os.path.join(norm_home, ".gemini", "antigravity-cli")
    token_paths = [
        os.path.join(cli_dir, "antigravity-oauth-token-unified"),
        os.path.join(cli_dir, "antigravity-oauth-token"),
    ]
    initial_mtimes: dict[str, float] = {}
    for tp in token_paths:
        if os.path.isfile(tp) and os.path.getsize(tp) > 0:
            initial_mtimes[tp] = os.path.getmtime(tp)

    def cleanup_backup() -> None:
        for tp in token_paths:
            bp = f"{tp}.bak"
            if os.path.isfile(bp):
                try:
                    os.remove(bp)
                except OSError:
                    pass

    def restore_backup_if_needed() -> None:
        if any(os.path.isfile(tp) and os.path.getsize(tp) > 0 for tp in token_paths):
            return
        for tp in token_paths:
            bp = f"{tp}.bak"
            if os.path.isfile(bp) and os.path.getsize(bp) > 0:
                try:
                    os.replace(bp, tp)
                except OSError:
                    pass

    state = {
        "status": "starting",
        "auth_url": None,
        "pid": os.getpid(),
        "started_at": iso_now(),
        "updated_at": iso_now(),
        "message": "Menyiapkan sesi login Google OAuth...",
    }
    write_state(args.session_file, state)

    env = dict(os.environ)
    env["HOME"] = norm_home
    # Force agy to read/write OAuth tokens in the isolated account directory instead of
    # Windows Credential Manager / macOS Keychain so pool accounts stay strictly isolated.
    env["AGY_CLI_FORCE_FILE_TOKEN_STORAGE"] = "1"
    if IS_WINDOWS:
        # Go's os.UserHomeDir() on Windows reads USERPROFILE, not HOME.
        # Keep SystemRoot/WINDIR intact so Winsock DNS (getaddrinfow) never fails with WSANO_RECOVERY.
        env["USERPROFILE"] = norm_home
        sys_root = env.get("SystemRoot") or env.get("SYSTEMROOT") or env.get("WINDIR") or r"C:\Windows"
        env.setdefault("SystemRoot", sys_root)
        env.setdefault("WINDIR", sys_root)
        env.setdefault("COMSPEC", os.path.join(sys_root, "System32", "cmd.exe"))
    env["BROWSER"] = "true"
    env["TERM"] = "xterm-256color"
    env["NO_COLOR"] = "1"
    # Prevent proxy variables from breaking local OAuth exchanges if inherited
    for k in ("ALL_PROXY", "all_proxy"):
        env.pop(k, None)

    master_fd: int | None = None
    win_queue: queue.Queue[bytes] = queue.Queue()
    proc: subprocess.Popen[bytes] | None = None

    def cleanup_child() -> None:
        if proc is None:
            return
        if IS_WINDOWS:
            try:
                proc.terminate()
            except Exception:
                pass
            try:
                proc.wait(timeout=2)
            except Exception:
                try:
                    proc.kill()
                except Exception:
                    pass
            return

        try:
            os.killpg(os.getpgid(proc.pid), signal.SIGTERM)
        except Exception:
            try:
                proc.terminate()
            except Exception:
                pass
        try:
            proc.wait(timeout=2)
        except Exception:
            try:
                os.killpg(os.getpgid(proc.pid), signal.SIGKILL)
            except Exception:
                try:
                    proc.kill()
                except Exception:
                    pass
        if master_fd is not None:
            try:
                os.close(master_fd)
            except OSError:
                pass

    def handle_term(_signum, _frame) -> None:
        cleanup_child()
        sys.exit(0)

    signal.signal(signal.SIGTERM, handle_term)
    if not IS_WINDOWS:
        signal.signal(signal.SIGINT, handle_term)

    raw_buf = ""
    sent_method_enter = False
    auth_url = None
    code_submitted_at = 0.0
    deadline = time.time() + max(30, args.timeout)

    try:
        append_log(log_file, "spawning agy login --no-browser")
        if IS_WINDOWS:
            creation_flags = getattr(subprocess, "CREATE_NO_WINDOW", 0)
            proc = subprocess.Popen(
                [args.binary, "login", "--no-browser"],
                stdin=subprocess.PIPE,
                stdout=subprocess.PIPE,
                stderr=subprocess.STDOUT,
                env=env,
                cwd=norm_home,
                creationflags=creation_flags,
            )
            append_log(log_file, f"spawned agy pid={proc.pid}")

            def _win_reader() -> None:
                assert proc is not None and proc.stdout is not None
                fd = proc.stdout.fileno()
                while True:
                    try:
                        data = os.read(fd, 4096)
                    except OSError:
                        break
                    if not data:
                        break
                    win_queue.put(data)

            threading.Thread(target=_win_reader, daemon=True).start()
        else:
            master_fd, slave_fd = pty.openpty()
            fcntl.ioctl(slave_fd, termios.TIOCSWINSZ, struct.pack("HHHH", 60, 160, 0, 0))
            proc = subprocess.Popen(
                [args.binary, "login", "--no-browser"],
                stdin=slave_fd,
                stdout=slave_fd,
                stderr=slave_fd,
                env=env,
                cwd=norm_home,
                close_fds=True,
                start_new_session=True,
            )
            os.close(slave_fd)

        def write_child(payload: bytes) -> None:
            assert proc is not None
            if IS_WINDOWS:
                assert proc.stdin is not None
                proc.stdin.write(payload)
                proc.stdin.flush()
            else:
                assert master_fd is not None
                os.write(master_fd, payload)

        def read_chunk() -> bytes:
            if IS_WINDOWS:
                try:
                    chunk = win_queue.get(timeout=0.25)
                except queue.Empty:
                    return b""
                parts = [chunk]
                while True:
                    try:
                        parts.append(win_queue.get_nowait())
                    except queue.Empty:
                        break
                return b"".join(parts)

            assert master_fd is not None
            rlist, _, _ = select.select([master_fd], [], [], 0.25)
            if not rlist:
                return b""
            try:
                return os.read(master_fd, 8192)
            except OSError:
                return b""
        while time.time() < deadline:
            if token_ready(token_paths, initial_mtimes):
                cleanup_backup()
                state.update(
                    {
                        "status": "connected",
                        "auth_url": None,
                        "updated_at": iso_now(),
                        "message": "Akun Google berhasil terhubung dan siap digunakan!",
                    }
                )
                write_state(args.session_file, state)
                return 0

            # Check if user submitted an authorization code from the web dashboard
            if os.path.isfile(args.code_file):
                try:
                    with open(args.code_file, "r", encoding="utf-8") as cf:
                        raw_code = cf.read()
                    os.remove(args.code_file)
                except OSError:
                    raw_code = ""

                code = extract_code(raw_code)
                if code:
                    try:
                        newline = b"\r\n" if IS_WINDOWS else b"\r"
                        write_child(code.encode("utf-8"))
                        time.sleep(0.2)
                        write_child(newline)
                        code_submitted_at = time.time()
                        state.update(
                            {
                                "status": "verifying",
                                "updated_at": iso_now(),
                                "message": "Memverifikasi kode dengan Google...",
                            }
                        )
                        write_state(args.session_file, state)
                    except OSError as exc:
                        state.update(
                            {
                                "status": "error",
                                "updated_at": iso_now(),
                                "message": f"Gagal mengirim kode ke proses login: {exc}",
                            }
                        )
                        write_state(args.session_file, state)
                        return 1

            chunk = read_chunk()
            if chunk:
                text = chunk.decode("utf-8", errors="replace")
                raw_buf = (raw_buf + text)[-24000:]
                append_log(log_file, f"chunk len={len(chunk)} text={text[:160]!r}")

                clean_buf = ANSI_RE.sub("", OSC_RE.sub("", raw_buf))
                if not sent_method_enter and (
                    "Continue with Google" in clean_buf
                    or "Google OAuth" in clean_buf
                    or "Select login method" in clean_buf
                ):
                    time.sleep(0.25)
                    write_child(b"\r\n" if IS_WINDOWS else b"\r")
                    sent_method_enter = True

                if auth_url is None:
                    matches = OAUTH_URL_RE.findall(raw_buf)
                    if matches:
                        # Pick the longest match (OSC-8 hyperlink contains full unwrapped URL)
                        best = max(matches, key=len)
                        if "client_id=" in best and "state=" in best:
                            auth_url = best
                            state.update(
                                {
                                    "status": "awaiting_auth",
                                    "auth_url": auth_url,
                                    "updated_at": iso_now(),
                                    "message": "Klik tombol Buka Login Google di bawah, login akun Gmail Anda, lalu tempel kode otorisasi jika ditampilkan.",
                                }
                            )
                            write_state(args.session_file, state)

                clean_tail = ANSI_RE.sub("", OSC_RE.sub("", raw_buf[-1800:]))
                lower_tail = clean_tail.lower()
                if code_submitted_at > 0 and (
                    "got an error:" in lower_tail
                    or "token exchange failed" in lower_tail
                    or "invalid_grant" in lower_tail
                    or "failed to exchange" in lower_tail
                    or "error exchanging" in lower_tail
                    or "press any key to go back" in lower_tail
                ):
                    if "not allowed by policy" in lower_tail or "403 forbidden" in lower_tail:
                        err_msg = (
                            "Koneksi ke oauth2.googleapis.com diblokir oleh proxy/sandbox server saat ini (403). "
                            "Jalankan server langsung dari Terminal komputer Anda lalu ulangi Login Google."
                        )
                    elif "invalid_grant" in lower_tail:
                        err_msg = "Kode otorisasi sudah kedaluwarsa atau pernah dipakai. Klik \"Login Google (Browser)\" lagi untuk kode baru."
                    else:
                        err_line = ""
                        for ln in clean_tail.splitlines():
                            if "error" in ln.lower() or "failed" in ln.lower() or "response:" in ln.lower():
                                err_line = ln.strip()
                                break
                        err_msg = f"Verifikasi kode gagal: {err_line}" if err_line else "Kode otorisasi ditolak oleh Google. Silakan mulai ulang sesi login."

                    state.update(
                        {
                            "status": "error",
                            "auth_url": None,
                            "updated_at": iso_now(),
                            "message": err_msg,
                        }
                    )
                    write_state(args.session_file, state)
                    return 1

            if proc.poll() is not None:
                # Drain final output on Windows before checking error
                if IS_WINDOWS:
                    time.sleep(0.1)
                    extra = read_chunk()
                    if extra:
                        raw_buf = (raw_buf + extra.decode("utf-8", errors="replace"))[-24000:]

                if token_ready(token_paths, initial_mtimes):
                    cleanup_backup()
                    state.update(
                        {
                            "status": "connected",
                            "auth_url": None,
                            "updated_at": iso_now(),
                            "message": "Akun Google berhasil terhubung dan siap digunakan!",
                        }
                    )
                    write_state(args.session_file, state)
                    return 0

                restore_backup_if_needed()
                clean_err = ANSI_RE.sub("", OSC_RE.sub("", raw_buf[-600:])).strip()
                state.update(
                    {
                        "status": "error",
                        "updated_at": iso_now(),
                        "message": "Proses login berhenti sebelum selesai. Klik Login via Browser untuk mencoba lagi.",
                        "detail": clean_err[-240:] if clean_err else None,
                    }
                )
                write_state(args.session_file, state)
                return 1

        restore_backup_if_needed()
        state.update(
            {
                "status": "expired",
                "auth_url": None,
                "updated_at": iso_now(),
                "message": "Sesi login kedaluwarsa (lebih dari 5 menit). Klik Login via Browser untuk memulai ulang.",
            }
        )
        write_state(args.session_file, state)
        return 1
    except Exception as exc:
        append_log(log_file, f"exception {type(exc).__name__}: {exc}")
        restore_backup_if_needed()
        state.update(
            {
                "status": "error",
                "auth_url": None,
                "updated_at": iso_now(),
                "message": f"Bridge login error ({type(exc).__name__}): {exc}",
            }
        )
        write_state(args.session_file, state)
        return 1
    finally:
        append_log(log_file, "finally cleanup_child")
        if not token_ready(token_paths, initial_mtimes):
            restore_backup_if_needed()
        cleanup_child()


if __name__ == "__main__":
    sys.exit(main())
