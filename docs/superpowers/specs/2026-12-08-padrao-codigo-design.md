# Padrão de código — revenda-carros — design

Data: 2026-12-08 · Tipo: padrão transversal · ADR: `docs/adr/0004-padrao-codigo-actions.md`

## Por quê
O medo do usuário é **lentidão**: o painel é o mesmo sistema para todas as filiais de todas as matrizes, e a vitrine é onde o comprador desiste se a página demora. Metas em `docs/SCALE.md`: vitrine/busca p95 < 500 ms, login < 800 ms, mudança do painel na vitrine < 2 s.
Junto, o usuário quer código organizado (PSR, SOLID, padrões) para 2 devs + IA manterem e reusarem.

## Metas, não-metas, anti-metas
- **Meta:** regras de desempenho verificadas por máquina (teste/CI), não por memória; um lugar só para cada regra de negócio, reusada por painel, comando e job.
- **Não-meta:** trocar de banco/framework "facilmente"; arquitetura para 10 anos.
- **Anti-meta (falha mesmo funcionando):** camadas que escondem consultas (Repository sobre Eloquent); padrão aplicado "porque é boa prática" sem variação real; feature simples exigindo 5 arquivos.

## Abordagens consideradas
| | Escolha |
|---|---|
| A. Laravel puro (lógica no controller/model) | não: duplica regra já na Tarefa 4 (criar matriz por comando hoje, pelo painel depois) |
| **B. Laravel + Actions** | **escolhida pelo usuário** |
| C. Camadas completas (DDD/Clean, Repository, DTO em tudo) | não: 3–5 arquivos por feature para 2 pessoas; Repository esconde N+1 |

## Organização (API)
1. **Fluxo:** FormRequest (valida) → Controller fino (autoriza via Policy, chama a Action, devolve Resource) → **Action** → Eloquent direto → API Resource.
2. **Action:** `app/Actions/<Domínio>/<Verbo><Substantivo>.php` (ex.: `app/Actions/Tenants/CreateTenant.php`), classe `final`, um método público `handle(...)` com parâmetros tipados, dependências pelo construtor (container injeta). Nomes em inglês, como o resto do plano.
3. **Quem chama a Action:** controller, comando Artisan, job e listener — nunca copiar a regra.
4. **Leitura simples** (listar, mostrar) pode ficar no controller com scopes do model; Action nasce quando há regra (validação de negócio, mais de um model, efeito colateral).
5. **Consulta reutilizada:** scope no model (`scopeAvailable`, `scopeAtLocation`). Sem Repository.
6. **Strategy só para fornecedor trocável:** interface + `Fake<X>` (testes) + `<Fornecedor><X>` em `app/<Integração>/` (como `app/Fipe/FipeSource`, `app/Lookup/VehicleLookup`), ligação no `AppServiceProvider`. Factory: o container do Laravel; não criar fábricas à mão. Factories de model só para teste.
7. **Reuso:** antes de escrever, procurar Action/scope/helper existente. Abstrair na 3ª repetição, não na 1ª.
8. **SOLID na prática:** S = uma Action, um caso de uso; O = fornecedor novo é classe nova, não `if`; L/I = interfaces pequenas (só o que o chamador usa); D = serviço externo sempre por interface.
9. **PSR:** PSR-4 (autoload) e PSR-12/PER via Pint (`composer lint`, já no hook). Larastan sobe do nível 6 para **8** (decisão minha: o código é minúsculo, subir agora custa quase nada; depois custa caro).
10. **Pastas por domínio** (`app/Domain/<Contexto>`) só quando passar de ~15 models; até lá, `app/Actions/<Domínio>`.

## Desempenho (API) — regras que a máquina confere
1. `Model::shouldBeStrict(! app()->isProduction())` no `AppServiceProvider`: consulta repetida em listagem (lazy loading/N+1) **quebra o teste**; em produção, lazy loading vira log de aviso.
2. Listagem sempre paginada, com limite máximo (50) e eager loading do que o Resource usa.
3. Trabalho lento vai para **fila** (Job): e-mail, processamento de foto, sincronização FIPE, chamada a API externa. A vitrine nunca chama API externa durante a requisição; a FIPE é consultada no nosso banco (`fipe`, atualizada mensalmente).
4. **Cache da vitrine** por matriz, com TTL e invalidação por evento (`VehicleUpdated` limpa a chave). Nunca cachear dado por usuário sem o usuário na chave.
5. Índice novo só com a consulta e o `EXPLAIN` no PR.
6. Rota quente nova (vitrine, busca do painel, lead) entra no k6; o porteiro de carga (Fase 5) barra quem piorar.

## Verificação
- **Teste de arquitetura com o `arch()` do Pest** (já instalado, sem dependência nova): controllers não usam `DB` facade; Actions não dependem de `Illuminate\Http`; classes em `App\Actions` são `final` e têm `handle`; sem `dd`/`dump`/`var_dump` (preset `php`); preset `security`. Formato a conferir na doc do Pest na execução.
- **Rule** `.claude/rules/arquitetura.md` (paths `apps/api/app/**`) com as regras acima, apontando o exemplo de referência.
- **Exemplo de referência:** `CreateTenant` da Tarefa 4 do plano principal (comando `tenant:create` chama a Action). A Tarefa 4 é ajustada para isso.
- `revisar-pr` ganha o item "arquitetura e desempenho".

## Front (Angular) — vale quando o front voltar (adiado)
Standalone + `OnPush`, pastas por feature, estado com signals por feature, rotas lazy, imagens lazy, vitrine em SSR com cache HTTP. Vira rule só quando o front for retomado.

## Legado
O código atual (`HealthController`, `ProblemJson`, `DockerSecrets`) não tem regra de negócio; nada a migrar. Daqui em diante, código novo segue o padrão.

## Deixado para quem implementa
Forma exata das expectativas `arch()` no Pest 5; ajustes de tipo que o Larastan 8 pedir no código existente.
