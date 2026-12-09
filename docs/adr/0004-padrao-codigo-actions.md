# 0004 — Regra de negócio em Actions, Eloquent direto e desempenho verificado por teste
Status: Proposed   Data: 2026-12-08   Tipo: transversal

## Contexto
O risco que o usuário quer evitar é lentidão: o painel atende todas as filiais de todas as matrizes no mesmo sistema, e a vitrine perde o comprador se demora (metas em `docs/SCALE.md`: p95 < 500 ms na vitrine e na busca). São 2 devs + IA escrevendo código, e o plano ainda não diz onde mora a regra de negócio. A Tarefa 4 já precisa da mesma regra (criar matriz) em dois lugares: o comando hoje e o painel depois.
Spec: `docs/superpowers/specs/2026-12-08-padrao-codigo-design.md`.

## Decisão
FormRequest → Controller fino → **Action** (`app/Actions/<Domínio>/<VerboSubstantivo>.php`, `final`, um `handle()`) → Eloquent direto (scopes para consulta reutilizada) → API Resource. Sem Repository. Strategy (interface + Fake + fornecedor) só para fornecedor trocável. Desempenho garantido por máquina: `Model::shouldBeStrict()` fora de produção (N+1 quebra o teste), paginação com limite, trabalho lento em fila, cache da vitrine com invalidação por evento, índice só com `EXPLAIN`, porteiro k6. PSR-12 via Pint; Larastan nível 8.

## Opções consideradas
| Opção | Pontuação (0–3 × peso) | Por que não |
|---|---|---|
| A. Laravel puro (lógica no controller/model) | aderência 3·3, reversão 3·3, operação 3·2, segurança 2·2, escala 2·2, curva 3·1, tempo 3·1 = 37 | duplica regra entre comando, painel e job já na Tarefa 4 |
| **B. Laravel + Actions** | 3·3, 3·3, 3·2, 2·2, 3·2, 3·1, 2·1 = **39** | — |
| C. Camadas completas (DDD/Clean, Repository, DTO) | 1·3, 1·3, 2·2, 2·2, 1·2, 1·1, 1·1 = 18 | 3–5 arquivos por feature para 2 pessoas; Repository esconde N+1 |

## Consequências
- Positivas: uma regra, um lugar, reusada por painel/comando/job; cada Action testada isolada; N+1 vira teste vermelho em vez de lentidão em produção.
- Negativas / dívida: um arquivo a mais por caso de uso; Larastan 8 pede tipos mais precisos (mais tempo por PR no começo).
- Operação: nenhum serviço novo. Escala: o porteiro k6 depende da Fase 5 (staging).

## Como reverter
Action é uma classe chamada pelo controller: dá para inlinear de volta, arquivo por arquivo. Custo: horas. Larastan volta ao nível 6 mudando uma linha.

## Verificação
- Rule `.claude/rules/arquitetura.md`.
- Testes `arch()` do Pest em `apps/api/tests/Arch/` (camadas, `final`, sem `dd`, preset `security`).
- Exemplo de referência: `app/Actions/Tenants/CreateTenant.php` (Tarefa 4).
- Item "arquitetura e desempenho" na skill `revisar-pr`.

## Revisar em
Quando passar de ~15 models (pastas por domínio) ou se uma Action passar de ~150 linhas com frequência.
