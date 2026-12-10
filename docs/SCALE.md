# Escalabilidade — Revenda de Carros — 2026-12-07

## Degrau atual: 2 (local) — smoke k6 rodando
| Data | Alvo | Carga | p95 | Erro | Onde |
|---|---|---|---|---|---|
| 2026-12-08 | `GET /health` | 10 VUs, 30 s (300 req) | 10,65 ms | 0% | dev local (WSL2, compose) |

Só prova que o porteiro funciona (`scripts/load/smoke.js`, sai com código ≠ 0 se reprovar). Não é número de escala: sem staging, sem dados, sem as rotas da tabela abaixo.
Tudo abaixo é **meta e estimativa**. Vira número real no degrau 2 (k6 contra staging com dados do tamanho do cenário). Banco vazio mente: o seed do teste tem o volume do cenário.

## Cenários (definidos pelo usuário; as premissas marcadas * são minhas)
| | 10 matrizes | 50 matrizes | 100 matrizes |
|---|---|---|---|
| Filiais (1–3 por matriz) | até 30 | até 150 | até 300 |
| Veículos (150/matriz)* | 1.500 | 7.500 | 15.000 |
| Usuários do painel (15/matriz)* | 150 | 750 | 1.500 |
| Painel simultâneo (30% logado no pico)* | 50 | 250 | 500 |
| Vitrine simultânea no pico* | 200 | 1.000 | 2.000 |
| Conexões WebSocket (painel + vitrine)* | ~250 | ~1.250 | ~2.500 |
| Schemas MySQL (+ central) | 11 | 51 | 101 |

## Rotas que o teste de carga mede
| Rota | Por quê |
|---|---|
| `GET /` e `GET /carros?filtros` da vitrine (SSR + API) | a mais pedida (Google + compradores) |
| `GET /carros/{slug}` da vitrine (SSR) | página de entrada pelo Google |
| `POST /v1/auth/login` (painel) | pico na abertura da loja (8h–9h); hash de senha consome CPU |
| `GET /v1/veiculos?filtros` (painel, busca no estoque) | a mais pesada do painel (filtros + paginação) |
| `POST /v1/leads` | escrita + evento em tempo real; não pode perder lead |
| WebSocket: N conexões abertas + broadcast de mudança de status | o Reverb precisa aguentar as conexões do cenário |

## Metas (limites de aprovação no k6)
- Vitrine e busca: **p95 < 500 ms**, erro < 1%.
- Login: p95 < 800 ms.
- Lead: p95 < 500 ms, **0 leads perdidos** (conta no banco = conta enviada).
- Tempo real: mudança no painel chega à vitrine em **< 2 s** com as conexões do cenário abertas.
- O teste roda 10 min em cada cenário. Primeiro o de 10, depois 50 e 100 só quando o anterior passar.

## Estimativa de infraestrutura (a confirmar no degrau 2)
| Cenário | Proposta | Observação |
|---|---|---|
| 10 | 1 servidor, 4 vCPU / 8 GB, todos os serviços | MySQL com ~3 GB de buffer pool |
| 50 | 1 servidor, 8 vCPU / 16 GB | cache da vitrine obrigatório (degrau 3) |
| 100 | 2 nós no Swarm: nó A = MySQL + Redis (8 vCPU/32 GB); nó B = api, worker, reverb, vitrine-ssr, caddy | separar o banco é o primeiro corte; a app escala por réplicas |

**Gatilhos para o próximo passo** (medidos pelo alerta, não por calendário):
- CPU do MySQL > 70% no pico → separar o banco em nó próprio.
- p95 da vitrine > 500 ms com cache → +réplicas de `vitrine-ssr`/`api`.
- Conexões WebSocket > 5.000 → Reverb com scaling via Redis (`REVERB_SCALING_ENABLED`) e +réplicas.
- Uma matriz sozinha > 30% da carga → mover o schema dela para outro MySQL (a conexão já é por tenant, ADR 0001).

## Riscos de escala próprios desta arquitetura
- **Um usuário MySQL por matriz = sem pool compartilhado.** Com PHP-FPM (conexão por requisição) isso funciona. **Não usar Laravel Octane** sem medir antes: ele mantém conexões vivas por worker × tenant. `max_connections` dimensionado para workers × 1.
- **Migrations em N schemas:** com 100 schemas, o deploy roda 100 migrations. A estimativa é de minutos. Precisam ser compatíveis com a versão anterior (expand/contract), porque durante o deploy convivem schemas migrados e não migrados.
- **Cache por matriz:** toda chave começa com o tenant (`t:{id}:vitrine:lista:{hash-filtros}`), com invalidação por evento (`VehicleUpdated` → limpa as chaves da matriz). Status e preço não ficam em cache longo: o tempo real depende deles.
- **Fotos:** a maior parte do tráfego. Imagens reprocessadas em tamanhos fixos (WebP), servidas pelo Caddy com cache longo. CDN fica para quando o tráfego de imagens pesar.
- **Busca:** índice MySQL composto nos filtros da vitrine (status, marca, modelo, preço, ano), só depois do `EXPLAIN`. Busca textual (Meilisearch etc.) só se o MySQL não atender à meta, o que não é esperado com 150 veículos por matriz.

## Custo dos testes
| Item | Quando roda | Custo |
|---|---|---|
| Unitários + integração (Pest, Vitest) | todo PR | minutos de CI (GitHub Actions; repositório privado tem uma cota mensal grátis, conferir o plano) |
| Isolamento entre matrizes (2 schemas, usuários reais) | todo PR | ~1 min a mais: MySQL como service container no CI |
| E2E Playwright (375 e 1280 px) | todo PR que toca `apps/web` | o mais caro em minutos. Filtro por pasta para rodar só quando precisa |
| Carga k6 cenário 10 (porteiro, degrau 6) | todo merge na `main`, contra staging | o k6 roda **no próprio servidor de staging** (não gasta minuto de CI com espera) |
| Carga k6 cenários 50/100 | manual, antes de vender para a 50ª/100ª matriz | staging precisa do tamanho de produção nesse dia (servidor temporário por hora) |
| **Servidor de staging** | sempre ligado | o maior custo fixo de teste: ~metade do servidor de produção do cenário 10 |

## Número de escala
Ainda não existe. Primeira medição: cenário 10 em staging, depois da fatia 1.

## Pendências do usuário
- Confirmar as premissas * (usuários por matriz, % simultâneo, pico da vitrine) quando houver o primeiro cliente real.
- Escolher o provedor do servidor nacional (produção + staging).
