#!/usr/bin/env python3
"""
Direct process launcher that reads an argv JSON payload from stdin.
Used on Windows so Symfony Process never sends long multi-line prompts through
cmd.exe (which truncates >8,191 chars and corrupts !var!, quotes, and newlines).
"""
from __future__ import annotations

import json
import os
import signal
import subprocess
import sys


def main() -> int:
    raw = sys.stdin.read()
    if not raw.strip():
        sys.stderr.write("win_exec_proxy: empty stdin payload\n")
        return 2

    payload = json.loads(raw)
    argv = payload.get("argv")
    if not isinstance(argv, list) or not argv:
        sys.stderr.write("win_exec_proxy: invalid argv payload\n")
        return 2

    creation_flags = getattr(subprocess, "CREATE_NO_WINDOW", 0) if os.name == "nt" else 0
    proc = subprocess.Popen(
        [str(arg) for arg in argv],
        stdin=subprocess.DEVNULL,
        stdout=sys.stdout,
        stderr=sys.stderr,
        creationflags=creation_flags,
    )

    def _handle_stop(_signum, _frame) -> None:
        try:
            proc.terminate()
        except OSError:
            pass

    signal.signal(signal.SIGTERM, _handle_stop)
    if os.name != "nt":
        signal.signal(signal.SIGINT, _handle_stop)

    try:
        return int(proc.wait())
    finally:
        if proc.poll() is None:
            try:
                proc.terminate()
                proc.wait(timeout=2)
            except Exception:
                try:
                    proc.kill()
                except Exception:
                    pass


if __name__ == "__main__":
    sys.exit(main())
