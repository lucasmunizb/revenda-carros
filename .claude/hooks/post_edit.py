#!/usr/bin/env python3
"""PostToolUse Edit|Write: formata, faz lint e roda o teste relacionado ao arquivo (no container).
Falhou -> decision block com a saída: é o que fecha o ciclo RED/GREEN."""
import os
import re

from _lib import ROOT, block, payload, rel, run, tail

API = ["docker", "compose", "run", "--rm", "-T", "api"]
WEB = ["docker", "compose", "run", "--rm", "-T", "web"]


def api_tests_for(r):
    """Teste relacionado: o próprio teste, testes que citam a classe, ou a suíte toda."""
    if r.startswith("apps/api/tests/") and r.endswith("Test.php"):
        return [r.removeprefix("apps/api/")]
    cls = os.path.basename(r).removesuffix(".php")
    ok, out = run(["git", "grep", "-l", "-w", cls, "--", "apps/api/tests"], timeout=20)
    hits = [f.removeprefix("apps/api/") for f in out.split() if f.endswith(".php")] if ok else []
    return hits  # vazio = pest sem argumento = suíte toda (pequena; o Stop também cobre)


def api(r):
    inner = r.removeprefix("apps/api/")
    return [("pint", API + ["./vendor/bin/pint", inner]),
            ("pest", API + ["./vendor/bin/pest", *api_tests_for(r)])]


def web(r):
    inner = r.removeprefix("apps/web/")
    steps = [("prettier", WEB + ["npx", "prettier", "--write", inner])]
    if re.search(r"\.(ts|html)$", inner):
        steps.append(("eslint", WEB + ["npx", "eslint", inner]))
    m = re.match(r"projects/([\w-]+)/", inner)
    if m and inner.endswith(".ts"):
        spec = inner if inner.endswith(".spec.ts") else inner.removesuffix(".ts") + ".spec.ts"
        if os.path.exists(os.path.join(ROOT, "apps/web", spec)):
            steps.append(("ng test", WEB + ["npx", "ng", "test", m.group(1), "--no-watch", "--no-progress", "--include", spec]))
    return steps


def main():
    path = (payload().get("tool_input") or {}).get("file_path", "")
    r = rel(path) if path else ""
    if "/vendor/" in r or "/node_modules/" in r:
        return
    if r.startswith("apps/api/") and r.endswith(".php"):
        steps = api(r)
    elif r.startswith("apps/web/") and re.search(r"\.(ts|html|scss|css|json)$", r):
        steps = web(r)
    else:
        return
    for name, cmd in steps:
        ok, out = run(cmd)
        if not ok:
            block(f"{name} falhou em {r}:\n{tail(out)}")


if __name__ == "__main__":
    main()
