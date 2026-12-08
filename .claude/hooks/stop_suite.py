#!/usr/bin/env python3
"""Stop: roda a suíte completa do app que tem mudança no working tree; vermelho -> block."""
from _lib import block, payload, run, tail


def changed(prefix):
    ok, out = run(["git", "status", "--porcelain", "--", prefix], timeout=20)
    return ok and out.strip() != ""


def main():
    if payload().get("stop_hook_active"):
        return  # já continuou uma vez por causa deste hook: não entra em loop
    failures = []
    if changed("apps/api"):
        ok, out = run(["docker", "compose", "run", "--rm", "-T", "api", "composer", "test"])
        if not ok:
            failures.append("API (composer test):\n" + tail(out, 30))
    if changed("apps/web"):
        ok, out = run(["docker", "compose", "run", "--rm", "-T", "web", "npm", "test"])
        if not ok:
            failures.append("WEB (npm test):\n" + tail(out, 30))
    if failures:
        block("Suíte vermelha — corrija antes de encerrar:\n\n" + "\n\n".join(failures))


if __name__ == "__main__":
    main()
