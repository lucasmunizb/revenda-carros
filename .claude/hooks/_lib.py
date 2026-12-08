"""Helpers dos hooks. Roda no python3 do host (já existe); PHP/Node só via docker compose."""
import json
import os
import subprocess
import sys

ROOT = os.environ.get("CLAUDE_PROJECT_DIR") or os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))


def payload():
    try:
        return json.load(sys.stdin)
    except ValueError:
        return {}


def run(cmd, timeout=280):
    """Roda no ROOT; devolve (ok, saída combinada)."""
    try:
        p = subprocess.run(cmd, cwd=ROOT, capture_output=True, text=True, timeout=timeout)
        return p.returncode == 0, (p.stdout + p.stderr)
    except subprocess.TimeoutExpired:
        return False, f"timeout ({timeout}s): {' '.join(cmd)}"


def tail(text, lines=40):
    return "\n".join(text.strip().splitlines()[-lines:])


def deny(reason):
    """PreToolUse/bloqueio: exit 2, stderr vira o motivo para o Claude."""
    print(reason, file=sys.stderr)
    sys.exit(2)


def block(reason):
    """PostToolUse/Stop: decision block com o motivo."""
    print(json.dumps({"decision": "block", "reason": reason}))
    sys.exit(0)


def rel(path):
    return os.path.relpath(os.path.abspath(path), ROOT)
