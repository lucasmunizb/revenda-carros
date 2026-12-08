# TDD estrito

- Teste primeiro, sempre: RED (rodou e falhou pelo motivo certo) → GREEN (código mínimo) → REFACTOR (verde de novo). Exemplo vivo: `docs/EXAMPLE-TDD.md`.
- Falhar por erro de sintaxe/import não conta como RED.
- Nunca ajuste o teste para caber na implementação; se o teste estava errado, diga por quê antes de mudá-lo.
- Toda mudança de comportamento traz teste novo ou alterado. PR sem teste novo não passa no `revisar-pr`.
- Testes da API usam MySQL real (banco `testing`), não SQLite: o comportamento multi-tenant depende do MySQL.
- Bug: primeiro um teste que reproduz, depois a correção.
