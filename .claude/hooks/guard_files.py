#!/usr/bin/env python3
"""PreToolUse Read|Edit|Write: .env nunca; lockfile e migration já commitada nunca à mão."""
import os
import re
import subprocess

from _lib import ROOT, deny, payload, rel

LOCKFILES = {"composer.lock", "package-lock.json"}


def main():
    data = payload()
    path = (data.get("tool_input") or {}).get("file_path", "")
    if not path:
        return
    name = os.path.basename(path)
    if re.fullmatch(r"\.env(\.(?!example$)[\w.-]+)?", name):
        deny("Bloqueado: .env guarda segredos e o agente não lê nem escreve. Use .env.example.")
    if data.get("tool_name") == "Read":
        return
    if name in LOCKFILES:
        deny(f"Bloqueado: {name} só muda via composer/npm no container, nunca à mão.")
    r = rel(path)
    if "/database/migrations/" in f"/{r}" and name.endswith(".php"):
        tracked = subprocess.run(["git", "ls-files", "--error-unmatch", r], cwd=ROOT, capture_output=True).returncode == 0
        if tracked:
            deny("Bloqueado: migration já commitada é append-only. Crie uma migration nova (expand/contract).")


if __name__ == "__main__":
    main()
