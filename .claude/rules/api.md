---
paths:
  - "apps/api/routes/**"
  - "apps/api/app/Http/**"
  - "apps/api/bootstrap/app.php"
---
# API (Laravel)

- Todo input passa por FormRequest no servidor: tipo, tamanho, formato. `$fillable` explícito; nunca `$guarded = []` nem `$request->all()` no `create/update` (seguranca-site 3.1).
- Toda rota com ID tem Policy/Gate (`authorize`, `can:` middleware). Recurso de outra matriz responde 404, não 403 (seguranca-site 1.8).
- Saída sempre por API Resource: nada de model cru (hash, token, CPF vazam) (seguranca-site 2.4).
- Isolamento de tenant: query de dado da matriz só na conexão do tenant inicializada pelo stancl; nunca `DB::connection()` manual nem `tenant_id` vindo do request. Teste que prova que matriz A não lê dado da matriz B.
- Erro sai como Problem JSON (`App\Exceptions\ProblemJson`), sem stack trace nem mensagem interna (seguranca-site 4.3).
- Login, recuperação de senha, cadastro e formulários públicos (lead) têm throttle (`RateLimiter`) (seguranca-site 1.3, 4.1). Formulário público: honeypot (→ Turnstile se houver abuso).
- SQL só com bindings; coluna de ORDER BY vinda do request passa por allowlist (seguranca-site 3.3).
- Webhook de gateway valida assinatura antes de qualquer efeito; operação financeira é idempotente (seguranca-site 4.5, 3.8).
- Upload só via `Storage::disk('media')`: mime real + extensão + tamanho, nome gerado, nunca SVG (seguranca-site 3.5).
