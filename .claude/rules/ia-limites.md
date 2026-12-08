# Limites do agente

- **Tudo via Docker.** Nada é instalado no host: nem PHP, Composer, Node, npm, Playwright ou k6. Comandos sempre no formato `docker compose run --rm <serviço> ...` (ver CLAUDE.md). Precisa de ferramenta nova → serviço/imagem no compose.
- **Git:** o agente nunca roda `add`, `commit`, `push`, `merge`, `rebase`, `reset`, `cherry-pick`, `revert`, `am`. Entrega os comandos prontos para o usuário copiar (um `git add` por arquivo). Sem menção a IA na mensagem.
- **Não toca:** `.env*` (exceto `.env.example`), segredos, lockfiles à mão, migrations já commitadas, branch `main` direto, produção.
- **Não roda:** `rm -rf`, `DROP`/`TRUNCATE`, `migrate:fresh`/`db:wipe`, `docker compose down -v`, `docker stack rm|deploy`, `kubectl delete`. Deploy só pela esteira de CI.
- Os hooks em `.claude/hooks/` garantem o acima; se um bloquear, não contorne: explique e peça ao usuário.
- Frontend adiado por decisão do usuário (2026-12-08): não criar tokens, componentes ou telas sem pedido explícito.
