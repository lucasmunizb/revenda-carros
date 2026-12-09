---
name: revisar-pr
description: Checklist de revisão de diff/PR do revenda-carros — testes novos cobrindo o aceite, isolamento de tenant, segurança nos arquivos tocados, LGPD, migrations e carga. Use em "revisa", "review", "posso abrir o PR?", "confere o diff", antes de entregar commits de uma feature, ou quando o agente revisor for chamado.
---

# Revisar PR

Leia o diff inteiro (`git diff main...HEAD` e `git status` para não-commitados) e os arquivos que ele toca, não só as linhas mudadas.

Para cada item: **ok / falha / n.a.**, com arquivo:linha como evidência. "Não vi" não é ok.

1. **Testes** — comportamento novo tem teste novo; cada critério de aceite da spec/plano tem teste correspondente; nenhum teste foi afrouxado para passar.
2. **Suíte verde** — rode `docker compose run --rm api composer test`, `composer lint`, `composer analyse` (e `web npm test|run lint|run typecheck` se tocou `apps/web`). Cole o resumo.
3. **Tenant** — dado de matriz só na conexão do tenant; existe teste A-não-vê-B para endpoint novo com dado de matriz.
4. **Segurança** (`seguranca-site` só nos arquivos tocados) — FormRequest, Policy em rota com ID, Resource na saída, throttle em rota pública/auth, bindings em SQL, upload seguro, sem segredo no diff.
5. **LGPD** (`.claude/rules/dados-pessoais.md`) — campo pessoal novo tem finalidade, criptografia quando sensível, não vai para log, tem caminho de exclusão.
6. **Migrations** — append-only, pasta certa (central × tenant), expand/contract, índice justificado.
7. **Carga** — tocou rota quente (vitrine, busca, listagem)? Tem número do k6 antes/depois; sem N+1 (eager loading), paginação com limite.
8. **Arquitetura e desempenho** (`.claude/rules/arquitetura.md`, ADR 0004) — regra de negócio em Action (não em controller/command/job); Eloquent sem Repository; Strategy só para fornecedor trocável; nada abstraído antes da 3ª repetição; listagem paginada com eager loading; trabalho lento em Job; cache com invalidação; `composer analyse` (nível 8) limpo; nenhum `ignoring()` novo no `ArchTest` sem justificativa.
9. **Docs** — `CLAUDE.md` e rules continuam verdadeiros; nada de spec copiada para lá.

Saída: achados por severidade (crítico, alto, médio, baixo), cada um com evidência e correção proposta. Fim: "pode abrir o PR" ou "não pode, por causa de X".
