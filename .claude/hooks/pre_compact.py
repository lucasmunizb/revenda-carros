#!/usr/bin/env python3
"""PreCompact: grava checkpoint em disco (a compactação não leva o estado junto)
e instrui o resumo a preservar tarefa e próximo passo."""
import json
import os
from datetime import datetime

from _lib import ROOT, payload, run

MARK = "## Checkpoint automático (PreCompact)"


def last_user_prompt(transcript):
    last = ""
    try:
        with open(transcript, encoding="utf-8") as f:
            for line in f:
                try:
                    e = json.loads(line)
                except ValueError:
                    continue
                c = (e.get("message") or {}).get("content") if e.get("type") == "user" else None
                if isinstance(c, str) and not c.startswith("<"):
                    last = c
    except (OSError, TypeError):
        pass
    return last.strip()[:800]


def main():
    data = payload()
    _, branch = run(["git", "branch", "--show-current"], timeout=10)
    _, status = run(["git", "status", "--short"], timeout=10)
    block = "\n".join([
        MARK,
        f"Gravado: {datetime.now():%Y-%m-%d %H:%M} ({data.get('trigger', '?')})   branch: {branch.strip()}",
        "### Último pedido do usuário",
        last_user_prompt(data.get("transcript_path")) or "(não encontrado)",
        "### Working tree",
        "```", status.strip() or "(limpo)", "```", "",
    ])
    boot = os.path.join(ROOT, "docs/BOOTSTRAP-STATE.md")
    path = boot if os.path.exists(boot) else os.path.join(ROOT, "docs/SESSION-STATE.md")
    old = open(path, encoding="utf-8").read() if os.path.exists(path) else "# Estado da sessão\n"
    old = old.split(MARK)[0].rstrip() + "\n\n"  # substitui o checkpoint anterior, mantém o resto
    with open(path, "w", encoding="utf-8") as f:
        f.write(old + block)
    print(f"Preserve no resumo: a tarefa atual, decisões tomadas nesta sessão e o próximo passo exato. "
          f"Checkpoint gravado em {os.path.relpath(path, ROOT)}; leia-o ao retomar.")


if __name__ == "__main__":
    main()
