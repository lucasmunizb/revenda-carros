#!/usr/bin/env python3
"""SessionStart: stdout vira contexto. Escala, branch, CI, alertas e próximo passo."""
import os
import re
import shutil

from _lib import ROOT, run


def section(path, title):
    try:
        text = open(os.path.join(ROOT, path), encoding="utf-8").read()
    except OSError:
        return ""
    m = re.search(rf"^## {re.escape(title)}\s*\n(.*?)(?=^## |\Z)", text, re.S | re.M)
    return m.group(1).strip() if m else ""


def main():
    _, branch = run(["git", "branch", "--show-current"], timeout=10)
    if shutil.which("gh"):
        _, ci = run(["gh", "run", "list", "--limit", "1", "--json", "status,conclusion,name,headBranch"], timeout=20)
    else:
        ci = "gh não instalado no host — ver aba Actions do GitHub"
    out = [
        f"branch: {branch.strip()}",
        f"escala: {section('docs/SCALE.md', 'Número de escala') or 'ver docs/SCALE.md'}",
        f"último CI: {ci.strip()}",
        "alertas: nenhum configurado ainda (observabilidade = Fase 5 do bootstrap)",
    ]
    nxt = section("docs/BOOTSTRAP-STATE.md", "Próximo passo exato") or section("docs/SESSION-STATE.md", "Próximo passo")
    if nxt:
        out.append("próximo passo:\n" + nxt)
    print("\n".join(out))


if __name__ == "__main__":
    main()
