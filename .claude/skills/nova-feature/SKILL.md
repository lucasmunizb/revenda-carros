---
name: nova-feature
description: Procedimento para construir qualquer feature nova no revenda-carros (API Laravel multi-tenant, vitrine/painel Angular) — design curto, plano, TDD, entrega com commits prontos. Use sempre que o pedido for "cria", "adiciona", "implementa", "nova tela/rota/endpoint/cadastro", ou a próxima tarefa do plano em docs/superpowers/plans, mesmo que o usuário não fale em "feature".
---

# Nova feature

O objetivo é que cada feature chegue com teste que prova o aceite e sem contexto acumulado.

1. **Tamanho.** Bug ou mudança pequena (1–2 arquivos, sem decisão) → pule para o passo 3. Senão:
2. **Design curto.** `superpowers:brainstorming` → `docs/superpowers/specs/<data>-<feature>-design.md` com no máximo ~1 página: problema, aceite verificável (cada item vira teste), fora de escopo, riscos LGPD/segurança/carga em uma linha cada. Depois `superpowers:writing-plans` → `docs/superpowers/plans/<data>-<feature>.md`. Mostre e espere o OK. Se já existe plano aprovado com a tarefa, use-o.
3. **Central ou tenant?** Decida onde o dado mora antes do primeiro teste (ver skill `migration`). Dado de matriz → conexão do tenant + teste de isolamento (matriz A não vê B).
4. **TDD por item de aceite** (`.claude/rules/tdd.md`): RED → GREEN → REFACTOR. O hook roda o teste relacionado a cada edição; não ignore um bloqueio dele.
5. **Checagens antes de dizer "pronto"** (todas em container):
   - `docker compose run --rm api composer test` · `composer lint` · `composer analyse`
   - se tocou o front: `docker compose run --rm web npm test` · `npm run lint` · `npm run typecheck`
   - rota pública ou listagem quente: rode o k6 (`docker compose --profile tools run --rm k6`) e anote o número.
6. **Tela?** Front está adiado (`.claude/rules/ia-limites.md`). Só com pedido explícito; aí carregue `frontend-ux`.
7. **Entrega.** Peça ao agente `revisor` a revisão do diff. Depois entregue os commits prontos: um `git add <arquivo>` por linha, `git commit -m "<tipo>(escopo): ..."` sem menção a IA, e diga o que ficou de fora do commit e por quê.
8. **Contexto.** Feature longa: grave o estado em `docs/SESSION-STATE.md` e sugira `/clear` entre etapas.
