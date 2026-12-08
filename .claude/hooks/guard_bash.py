#!/usr/bin/env python3
"""PreToolUse Bash: bloqueia comando destrutivo, git que altera histórico/remoto, prod e .env."""
import re

from _lib import deny, payload

RULES = [
    (r"\brm\s+(-[a-zA-Z]*r[a-zA-Z]*f|-[a-zA-Z]*f[a-zA-Z]*r|-r\s+-f|-f\s+-r|--recursive\s+--force|--force\s+--recursive)\b",
     "rm -rf é proibido para o agente; apague arquivo por arquivo ou peça ao usuário."),
    (r"\bgit\s+(add|commit|push|merge|rebase|reset|cherry-pick|revert|am)\b",
     "Quem commita é o usuário: entregue os `git add`/`git commit` prontos para copiar."),
    (r"\b(DROP|TRUNCATE)\s+(DATABASE|SCHEMA|TABLE|USER)\b",
     "DROP/TRUNCATE manual é proibido; mudança de schema só por migration."),
    (r"\b(db:wipe|migrate:fresh|migrate:reset)\b",
     "Apaga o banco local; peça ao usuário."),
    (r"\bdocker\s+(stack\s+(rm|deploy)|volume\s+(rm|prune)|system\s+prune)\b|\bdocker\s+compose\b.*\bdown\b.*\s(-v|--volumes)\b",
     "Remove volume/stack ou faz deploy: deploy só pela esteira de CI, limpeza só pelo usuário."),
    (r"\bkubectl\s+delete\b", "kubectl delete é proibido para o agente."),
    (r"(^|[\s/\"'=<>])\.env(\.(?!example\b)[\w-]+)?(?=$|[\s\"';|&)<>])",
     "Ler/escrever .env é proibido (segredos). Use .env.example ou peça ao usuário."),
]


def main():
    cmd = (payload().get("tool_input") or {}).get("command", "")
    for pattern, reason in RULES:
        if re.search(pattern, cmd, re.IGNORECASE if "DROP" in pattern else 0):
            deny(f"Bloqueado pelo hook do projeto: {reason}")


if __name__ == "__main__":
    main()
