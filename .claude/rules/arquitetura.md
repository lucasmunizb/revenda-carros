---
paths:
  - "apps/api/app/**"
  - "apps/api/routes/**"
---
# Arquitetura e desempenho (ADR 0004)

Exemplo de referência: `app/Actions/Tenants/CreateTenant.php` + teste (Tarefa 4 do plano principal). Copie o formato.

## Organização
- Fluxo: FormRequest valida → Controller fino (Policy, chama a Action, devolve Resource) → Action → Eloquent → Resource.
- Regra de negócio mora em Action: `app/Actions/<Domínio>/<Verbo><Substantivo>.php`, `final`, um `handle()` público com parâmetros tipados, dependências pelo construtor.
- Controller, comando Artisan, job e listener **chamam** a Action; nunca copiam a regra.
- Leitura simples (listar/mostrar) pode ficar no controller usando scopes do model. Action nasce quando há regra, mais de um model ou efeito colateral.
- Consulta reutilizada = scope no model. Sem Repository, sem camada sobre o Eloquent.
- Strategy só para fornecedor trocável: interface + `Fake<X>` + `<Fornecedor><X>` em `app/<Integração>/`, ligação no `AppServiceProvider`. Sem fábricas à mão: o container resolve.
- Antes de escrever, procure Action/scope/helper que já faça isso. Abstraia na 3ª repetição, não antes.
- SOLID na prática: uma Action, um caso de uso; fornecedor novo = classe nova (sem `if` por fornecedor); interfaces pequenas; serviço externo sempre por interface.
- `composer analyse` (Larastan 8) e `composer lint` (Pint/PSR-12) limpos.

## Desempenho
- Models são estritos fora de produção: N+1 quebra o teste. Corrija com eager loading (`with`), não desligando a regra.
- Listagem sempre paginada (máx. 50 por página) e com eager loading do que o Resource usa.
- Trabalho lento vai para Job: e-mail, foto, sincronização FIPE, API externa. A vitrine nunca chama API externa durante a requisição; FIPE é consultada na tabela `fipe`.
- Cache da vitrine: chave por matriz, TTL e invalidação por evento (`VehicleUpdated`). Nunca cachear dado de usuário sem o usuário na chave.
- Índice novo só com a consulta e o `EXPLAIN` no PR.
- Rota quente nova (vitrine, busca do painel, lead) entra no k6.

Verificação automática: `apps/api/tests/Arch/ArchTest.php` e `tests/Unit/StrictModelsTest.php`.
