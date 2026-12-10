# Segurança — revenda-carros — 2026-12-10

Checklist `seguranca-site` sobre o que existe: `/health`, CLI de criação de matriz, imagens, borda, stack e CI. Não há login, formulário, upload, rota com ID nem servidor. Item sem código fica "não existe", não "ok". Não substitui pentest.

## Resumo
Nenhum achado crítico no código existente. gitleaks (histórico inteiro) sem achado, semgrep 0 achados em 198 arquivos, `composer audit` e `npm audit` sem vulnerabilidades (2026-12-10).
Antes de produção, os três maiores: backup (não existe), TLS (não existe) e MFA para quem administra a plataforma.

## Resolver quando a funcionalidade nascer
| Item | O que exigir | Onde fecha |
|---|---|---|
| 1.1 Senha e conta | hoje só mínimo 12 e máximo 72 bytes no `tenant:create`; faltam senhas vazadas, recuperação e invalidar sessões | Tarefa 6 |
| 1.3 / 4.1 Rate limit | login 5/min por IP+e-mail; lead e rotas públicas com limite | Tarefas 6, 12 |
| 1.6 / 1.7 Sessão e cookie | `config/session.php`: `secure` sem valor; fixar `true`, com teste; regenerar sessão no login | Tarefa 6 |
| 1.8 IDOR | Policy em toda rota com ID; ID de outra matriz → 404 | Tarefas 7, 9, 11, 13 |
| 3.1 Validação | FormRequest em toda entrada | Tarefa 6 em diante |
| 3.4 XSS | escapar o nome da loja na política publicada | Tarefa 14 |
| 3.5 Upload | mime real, tamanho, reprocessar, sem EXIF | Tarefa 11 |
| 3.7 CSRF | Sanctum SPA com token | Tarefas 5, 6 |
| 4.2 CORS | mesma origem; não há `config/cors.php`, conferir o padrão do framework ao criar `/api` | Tarefa 5 |
| 4.5 Canais de tempo real | autorizar canal privado por matriz | Tarefa 13 |
| 4.6 Bots | honeypot e tempo mínimo no lead; Turnstile se houver abuso | Tarefa 12 |
| 5.2 CSP | falta `default-src`; CSP por app | Tarefa 15 |

## Abertos hoje
| Item | Severidade | Evidência | Ação |
|---|---|---|---|
| 2.1 TLS | alta (antes de prod) | só porta 80 no `stack.yml` | Tarefa 15 |
| 5.7 Backup e restore | alta (antes de prod) | não há rotina | com o servidor |
| 1.4 MFA | alta (antes de prod) | não existe | painel admin e donos de matriz |
| 6.2 / 6.3 Alertas e auditoria | alta (antes de prod) | não existem | alertas no deploy; auditoria junto do painel |
| 1.9 Usuários MySQL `@'%'` | média | `infra/mysql/prod-users.sh` | restringir à rede de dados |
| 6.1 Logs | média | só stderr, sem log estruturado | no deploy |
| 8.2 Pentest | média | nunca feito | antes do lançamento |
| 5.4 Redis sem senha | baixa | `stack.yml`, só rede interna | senha como Docker secret |
| 5.4 Portas de dev abertas na rede | baixa | `docker-compose.yml`: 3306 (root/root), 8000, 4200, 4300, 8090 | prender em `127.0.0.1` (a decidir) |
| 4.1 `/health` sem limite | baixa | público e consulta banco e Redis | limitar na borda |
| 7.1 Visibilidade do repositório | a conferir | a proteção da `main` foi lida pela API pública, o que indica repositório público | confirmar no GitHub; se for público sem querer, tornar privado |

## Conferido
| Item | Evidência |
|---|---|
| 1.2 Hash de senha | cast `hashed` em `Models/Tenant/User.php` |
| 1.9 Menor privilégio no banco | usuários separados; `PrivilegesTest`, `IsolationTest` |
| 4.3 Erros internos | `APP_DEBUG=false` na imagem; `ProblemJson` sem detalhe em 500 |
| 5.1 Segredos | Docker secrets em prod; `.env` no `.gitignore`; gitleaks no CI |
| 5.2 Cabeçalhos | `infra/caddy/Caddyfile`, `make test-caddy` |
| 5.3 Dependências | audit e Trivy no CI; Dependabot |
| 5.8 Containers | API como `www-data`, Caddy não-root |
| 7.4 Rotas esquecidas | página de boas-vindas removida (`SemPaginaInicialTest`) |

HSTS está sem `includeSubDomains` de propósito: na vitrine o domínio é da matriz, e forçaria HTTPS nos outros subdomínios dela. Se for usar, só no host do painel (Tarefa 15).

## Painel admin da plataforma (fatia futura)
Concentra o maior risco: login separado das matrizes, MFA obrigatório, acesso por VPN ou lista de IPs, trilha de auditoria. Grafana, Portainer e afins nunca expostos direto.
