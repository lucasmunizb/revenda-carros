---
paths:
  - "apps/api/database/migrations/**"
  - "apps/api/app/Models/**"
  - "apps/api/app/Http/Requests/**"
---
# Dados pessoais (LGPD)

Matriz = controladora, plataforma = operadora. Lead expira em 12 meses.

- Minimização: só coleta o campo que tem uso descrito na spec. Campo novo de pessoa precisa de finalidade escrita no PR.
- CPF, documento, telefone e tokens de terceiros: cast `encrypted` no model. Se precisar buscar por eles, coluna extra com hash (HMAC) indexada.
- Nunca logar CPF, telefone, e-mail, senha ou token: nem em `Log::`, nem em exception context, nem no Sentry (seguranca-site 2.3).
- Todo dado pessoal tem caminho de exclusão/anonimização (direito do titular) e entra no job de expiração de lead quando for lead.
- O usuário MySQL da matriz só tem SELECT, INSERT e UPDATE: excluir na aplicação = marcar (soft delete). Apagar de verdade (expiração de 12 meses ou pedido do titular) é do usuário `expurgo`, com SELECT e DELETE só nas tabelas com dado a expurgar; nasce com a primeira delas (leads, Tarefa 12).
- Dado de cartão nunca passa pelo servidor: só token do gateway.
