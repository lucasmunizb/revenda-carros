# 0003 — Monorepo com deploy separado por serviço
Status: Proposed   Data: 2026-12-07   Tipo: duas mãos

## Contexto
São 2 pessoas, uma API em Laravel e dois apps Angular que mudam juntos a cada feature (contrato da API + tela). Os serviços sobem separados no Swarm.

## Decisão
Um repositório só:
```
apps/api/        Laravel
apps/web/        workspace Angular (projects: vitrine, painel, libs)
infra/           Caddyfile, stacks do Swarm, scripts de provisionamento
docs/            adr/, superpowers/, runbooks/
```
Sem Nx/Turborepo. O CI roda os jobs filtrados por pasta (`paths`), cada app tem seu Dockerfile e imagem, e cada serviço tem seu deploy.

## Opções consideradas
| Opção | Por que não |
|---|---|
| Um repositório por app | Uma feature vira 2 PRs coordenados, para um time de 2 pessoas |
| Monorepo com Nx | Ferramenta a mais para aprender e manter, sem ganho com 3 projetos |

## Consequências
- Uma mudança no contrato da API e na tela entra num PR só.
- O CI precisa de filtro por pasta para não rodar tudo sempre.

## Como reverter
Separar com `git subtree split` por pasta. Custo: horas.

## Revisar em
Se o CI passar de 15 min por PR, ou se entrar um terceiro app (ex.: Ionic).
