# 0001 — Multi-tenant com um schema e um usuário MySQL por matriz
Status: Proposed   Data: 2026-12-07   Tipo: uma mão

## Contexto
SaaS para revendas de carros. Cada matriz (tenant) tem filiais, garagem, estoque, leads e, no futuro, pagamentos e NF-e. O requisito do usuário é que dados de matrizes diferentes nunca se misturem, mesmo com bug no código. O time tem 2 pessoas, a infra é um servidor próprio com Docker Swarm e a hipótese de escala é 50 matrizes no 1º ano.

## Decisão
Um container MySQL 8, com **um schema por matriz** (`tenant_<slug>`) e **um usuário MySQL por matriz**, com permissão só no seu schema. O app é compartilhado e troca de conexão por requisição via `stancl/tenancy`, identificando a matriz pelo domínio (vitrine) ou pela sessão (painel). O banco central guarda só matrizes, domínios, o índice `e-mail → matriz`, o catálogo FIPE e os planos.

## Opções consideradas
| Opção | Por que não |
|---|---|
| Banco único com `tenant_id` | Descartada pelo usuário: um bug de escopo vaza dados entre matrizes |
| Um container de banco por matriz | RAM (~300–500 MB cada), backups e migrations multiplicados por N, sem ganho de isolamento real sobre o usuário por schema |
| Pilha inteira (app + banco) por matriz | Custo de operação proibitivo para 2 pessoas |

## Consequências
- Positivas: o isolamento é garantido pelo próprio MySQL (permissão) e não só pelo código. Backup e restore podem ser feitos por matriz. Um servidor atende dezenas de matrizes.
- Negativas: as migrations rodam em N schemas a cada deploy, e um schema que falhar trava o deploy. Relatórios entre matrizes (admin) exigem consulta em N schemas. Senha de cada usuário MySQL precisa ficar guardada cifrada no central.
- Operação: o comando `tenant:create` cria o schema, o usuário e as migrations de forma atômica (se algo falhar, desfaz). Backup diário por schema.

## Como reverter
Consolidar em banco único com `tenant_id` = migrar dados schema a schema e reescrever todas as consultas. Custo: semanas. Na prática, não reverte; só evolui (ex.: schemas grandes saem para outro servidor MySQL, porque a conexão já é por tenant).

## Verificação
- Teste de integração no CI: o usuário MySQL da matriz A recebe erro de permissão no schema da B.
- Teste de API: um ID da matriz B consultado pela sessão da A → 404.
- Teste de canal: o usuário da A não consegue assinar `tenant.{B}.crm`.

## Revisar em
Ao passar de 200 matrizes, ou quando um único MySQL passar de 70% de RAM/CPU no pico.
