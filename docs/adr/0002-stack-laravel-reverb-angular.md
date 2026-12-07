# 0002 — Laravel API + Reverb + Angular (SSR na vitrine, SPA no painel)
Status: Proposed   Data: 2026-12-07   Tipo: uma mão

## Contexto
É preciso ter uma vitrine pública encontrada no Google, um painel/CRM rico, tempo real (estoque, leads e, no futuro, conversas), pagamento via gateway e NF-e no futuro. O time tem 2 pessoas. O usuário quer um front moderno e um caminho para app mobile.

## Decisão
- **Backend:** Laravel (estável atual), API REST `/v1` com erros `problem+json`, Sanctum com cookie `httpOnly` só em `painel.*` e `stancl/tenancy` (ADR 0001).
- **Tempo real:** Laravel Reverb com Redis, e Laravel Echo no Angular. O WebSocket abre só no navegador.
- **Front:** workspace Angular (estável atual) com dois apps: `vitrine` (`@angular/ssr`) e `painel` (SPA). Libs compartilhadas de UI/tokens e de cliente da API.
- **Borda:** Caddy com TLS sob demanda (o `ask` consulta se o domínio está cadastrado).

## Opções consideradas
| Opção | Pontos (0–42) | Por que não |
|---|---|---|
| Go API + WebSocket próprio + Angular | 25 | Tenancy, filas, auth e NF-e teriam de ser feitos à mão. O desempenho não importa nessa escala |
| Laravel + Livewire (monolito) | 37 | Mais simples, mas não atende o requisito de front rico nem o reaproveitamento em app mobile (decisão de produto) |
| **Laravel + Reverb + Angular** | 34 | escolhida |

## Consequências
- Positivas: tenancy multi-banco pronta, NF-e madura em PHP (`sped-nfe`), SDKs dos gateways, Angular → Ionic no futuro.
- Negativas: duas linguagens (PHP e TS) e um processo Node a mais em produção (SSR). Cookie de sessão restrito ao painel: o domínio da revenda serve só a vitrine, sem login.
- Operação: são 8 serviços no Swarm (caddy, vitrine-ssr, painel, api, worker, reverb, mysql, redis).

## Como reverter
Por partes: a API é um contrato REST e pode ser reescrita por rota atrás do Caddy. Já o front em Angular não reverte barato.

## Verificação
- HTML da página do veículo contém nome e preço sem JS (teste E2E com JS desligado).
- Teste de arquitetura no front: `vitrine` não importa nada de `painel`, e vice-versa (só via libs).

## Revisar em
Antes da fatia do app mobile, ou se o SSR passar de p95 500 ms no k6.
