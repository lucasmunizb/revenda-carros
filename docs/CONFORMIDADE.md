# Conformidade — revenda-carros (2026-12-09; item 18 em 2026-12-10)

Avaliado só o que existe no código: API de criação de matriz. Não há vitrine, painel real, formulário, venda nem e-mail. Não é declaração de conformidade.

## Resumo
1 ok · 3 parciais · 11 ausentes ou não verificáveis · 7 não se aplicam hoje. Maiores riscos: política gravada com campos "[preencher]"; retenção prometida sem rotina; sem governança (encarregado, incidentes, contratos).

## Checklist
| # | Item | Status | Evidência | Risco |
|---|---|---|---|---|
| 1 | Política de privacidade | parcial | `resources/legal/privacidade.md`: rascunho com [preencher], sem rota | alto |
| 2 | Termos com aceite registrado | ausente | não há termos nem tabela de aceite | alto |
| 3 | Consentimento de cookies | n.a. hoje | sem front público; política declara só cookies necessários | baixo |
| 4 | Formulários | n.a. hoje | formulário de lead é de fatia futura (aceite com versão está na spec) | alto quando existir |
| 5 | Reembolso | n.a. | o site não vende online nesta fatia | baixo |
| 6 | Coleta mínima | parcial | só nome e e-mail da equipe; sem CPF | baixo |
| 7 | Acesso, exportação e exclusão | ausente | sem rota; exclusão só da matriz inteira | alto |
| 8 | Google Analytics | n.a. | não usado | — |
| 9 | Rastreadores | n.a. | nenhum script de terceiro | — |
| 10 | Terceiros | ausente | hospedagem não definida; sem contrato de operador | alto |
| 11 | Auditoria de acessibilidade | não verificado | front adiado | médio |
| 12 | Textos alternativos | não verificado | front adiado | médio |
| 13 | Contraste | não verificado | front adiado | médio |
| 14 | Teclado | não verificado | front adiado | médio |
| 15 | Botões claros | não verificado | front adiado | médio |
| 16 | Depoimentos | n.a. | não há | — |
| 17 | Promessas | não verificado | sem texto de venda | baixo |
| 18 | Licenças | ok (dependências) | 133 pacotes PHP e 652 npm sem copyleft forte: `nette/*` permite BSD-3; MPL-2.0 (`lightningcss`) e CC-BY-4.0 (`caniuse-lite`) só em dev. Sem imagens ou fontes ainda | baixo |
| 19 | Dados da empresa | ausente | CNPJ, endereço e encarregado não informados | alto |
| 20 | Leis aplicáveis | parcial | política cita LGPD, CDC, Marco Civil e foro; faltam termos | médio |
| 21 | E-mails | n.a. | nenhum envio | — |
| 22 | Assinaturas e checkout | não verificado | cobrança das matrizes ainda não desenhada | alto quando existir |

## Governança LGPD
| Item | Status | Risco |
|---|---|---|
| Encarregado | ausente | alto |
| Registro de operações | primeira versão abaixo | médio |
| Relatório de impacto | não avaliado | médio |
| Canal de direitos do titular | ausente | alto |
| Resposta a incidentes (3 dias úteis) | ausente | alto |
| Contratos com operadores | ausente | alto |
| Retenção e descarte | prazos escritos, nenhuma rotina | alto |
| Treinamento e política interna | ausente | médio |

## Registro das operações (primeira versão)
| Dado | Onde | Titular | Finalidade | Retenção |
|---|---|---|---|---|
| e-mail de login | central `user_index` | equipe | achar a matriz no login | enquanto o usuário existir |
| nome e e-mail | matriz `users` | equipe | acesso ao painel | a definir |
| nome da loja | central `tenants.data` | empresa (pode ser nome de pessoa) | identificar a matriz | vida da matriz |
| telefone e endereço da filial | matriz `locations` | empresa | contato comercial | vida da matriz |
| contatos (futuro) | matriz `leads` | consumidor | responder interesse | 12 meses |

## Medidas de segurança (art. 46)
| Medida | Status |
|---|---|
| TLS | ausente (Tarefa 15) |
| Criptografia em repouso | parcial: só a senha do banco de cada matriz; disco e backup sem definição |
| Hash de senhas | ok (bcrypt) |
| Dado pessoal em log | parcial: erros de migration mascarados |
| Controle de acesso | parcial: usuários de banco separados; papéis sem policies; sem MFA |
| Trilha de auditoria | ausente |
| Descarte | ausente |

## Pendências do usuário
Razão social, CNPJ, endereço, encarregado, e-mail de privacidade, provedor de hospedagem e país, prazo dos backups, contratos com operadores, revisão por advogado.

## Adiado com o front
Rotas `/privacidade` e `/termos` e os itens 11 a 15 entram na fatia da vitrine (Tarefas 12 e 14).

## Antes da vitrine ir ao ar
1. **Alto:** `tenant:create` precisa coletar os dados da loja, ou a política ser republicável; hoje cada matriz grava a v1 com "[preencher]".
2. **Alto:** rotinas de expurgo (contatos 12 meses; registros de acesso 6 meses), prometidas no texto e ainda inexistentes (Tarefa 12).
3. Termos de uso com aceite registrado e canal de direitos do titular.
