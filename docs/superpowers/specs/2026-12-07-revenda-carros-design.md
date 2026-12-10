# Revenda de Carros (SaaS) — Design da Fatia 1

Data: 2026-12-07 · Status: aprovado pelo usuário em 2026-12-07

## Por quê e para quem
SaaS para revendas de carros. Cada revenda contratada ganha uma **vitrine pública** do seu estoque (encontrada no Google e acessada pelo comprador) e um **painel** para a equipe gerir estoque e leads. Os dados de cada revenda são sensíveis (clientes, CPF, negociações), por isso o requisito central é **nunca misturar dados entre revendas**, mesmo se houver bug no código. O time tem 2 pessoas.

## Modelo de domínio (decidido pelo usuário)
- **Tenant = Matriz.** Cada matriz contratante tem um schema MySQL próprio. Dentro dela:
  - **Filiais** (showrooms): cada uma tem o estoque local dela.
  - **Garagem** (opcional, uma por matriz): estoque fora de showroom, ligado à matriz e não a uma filial.
- Todo veículo tem exatamente **um local**: uma filial ou a garagem da matriz. Transferir veículo = trocar o local (com registro de quem e quando).
- **Usuário pertence a uma única matriz**, sem acesso entre matrizes. As permissões internas definem o que ele faz (papéis), e um usuário pode ter acesso a todas as filiais da matriz.
- Login: o banco central guarda só o índice `e-mail → matriz` (o e-mail é único na plataforma). A senha, o perfil e as permissões ficam no schema da matriz. O painel descobre a matriz pelo e-mail e, a partir daí, a sessão roda no schema dela.

## Fatia 1 — o que entra (cada critério vira teste)
1. **Criar revenda** (comando de admin): cria o schema MySQL `tenant_<slug>`, um usuário MySQL com permissão **só** nesse schema, roda as migrations e cadastra a revenda e o subdomínio no banco central.
   - Aceite: o usuário MySQL da revenda A recebe erro de permissão ao tentar `SELECT` no schema da B.
2. **Login da equipe** em `painel.revendacarros.com.br` (Sanctum com cookie `httpOnly`, `Secure`, `SameSite=Lax`, sem token em localStorage). O usuário pertence a uma revenda, e o painel só mostra dados dela.
   - Aceite: o usuário da revenda A que chama a API com o ID de um carro da B recebe 404.
   - Aceite: login com rate limit (5 tentativas/min por IP+e-mail).
3. **Filiais e garagem**: CRUD de filial; ativar/desativar a garagem da matriz.
4. **Estoque** no painel: CRUD de veículo (marca/modelo/versão/ano **escolhidos do catálogo FIPE**, km, preço, cor, câmbio, combustível, placa, chassi, descrição, local, status `disponível | reservado | vendido`) e fotos (upload validado por tipo e tamanho, reprocessadas no servidor e guardadas por matriz). Filtro do estoque por local.
   - Aceite: veículo sem local é recusado; transferência grava histórico.
   - **Catálogo FIPE** no banco central (marcas, modelos, anos, código FIPE), atualizado por job mensal; o veículo guarda o código FIPE.
5. **Vitrine SSR** (uma por matriz, com filtro por filial) em `<slug>.revendacarros.com.br` e, opcionalmente, no domínio próprio da revenda: lista com filtros (marca, modelo, faixa de preço, ano), página do veículo com `<title>`/meta/`canonical`/JSON-LD `Vehicle`.
   - Aceite: o HTML da página do carro já chega com o nome e o preço do veículo (sem depender de JS).
6. **Tempo real na vitrine**: mudar o status ou o preço no painel atualiza a vitrine aberta em até 2 s, sem recarregar.
7. **Lead**: formulário "tenho interesse" (nome, telefone, e-mail opcional, mensagem, aceite da política de privacidade) cria um lead ligado ao veículo e à filial dele, e o lead aparece no painel em tempo real. Sem CPF nesta fatia (minimização).
   - Aceite: o lead guarda a versão da política aceita e a data do aceite.
   - Aceite: um job diário apaga leads sem interação há mais de 12 meses.
   - Aceite: o lead da revenda A nunca chega ao canal da B.
8. **Domínio próprio**: o admin cadastra `lojadolucas.com.br` para a revenda. O HTTPS é emitido sob demanda só para domínios cadastrados, a URL do navegador continua a da revenda e o `canonical` aponta o domínio próprio.
   - Aceite: um domínio não cadastrado não recebe certificado.

## Fora de escopo (fatias seguintes)
Conversas/chat do CRM (e WhatsApp), pagamento via gateway, **adaptador real** da consulta por placa/chassi (a estrutura entra na fatia 1, ver abaixo), NF-e, app mobile (Ionic), cobrança das revendas (planos do SaaS), painel de admin web (na fatia 1 o admin usa comandos), relatórios, integração com portais (OLX/Webmotors).

## Abordagens consideradas
| Opção | Pontos (0–42) | Decisão |
|---|---|---|
| **A — Laravel API + Reverb + Angular (SSR vitrine / SPA painel)** | 34 | **Escolhida**: tenancy multi-banco pronta, NF-e madura em PHP, front rico, caminho para Ionic |
| B — Go API + WebSocket próprio + Angular | 25 | Infraestrutura feita à mão (tenancy, filas, auth, NF-e) para um time de 2 |
| C — Laravel + Livewire (monolito) | 37 | Mais simples, mas não atende o requisito de front rico e app mobile (decisão de produto do usuário) |

Multi-tenant: **descartado** banco único com `tenant_id` (decisão do usuário). Descartado um container de banco por revenda (RAM, backups e migrations multiplicados por N). **Escolhido**: 1 container MySQL, 1 schema e 1 usuário MySQL por revenda.

## Arquitetura (decidida)
- **Backend**: Laravel (versão estável atual) como API REST `/v1`, erros em `problem+json`. `stancl/tenancy` com identificação por domínio (vários domínios por revenda) e banco por tenant, com usuário MySQL próprio. O banco **central** guarda só revendas, domínios, usuários do admin e planos; nenhum dado de cliente final.
- **Tempo real**: Laravel Reverb + Laravel Echo no Angular. Só canais privados, autorizados no Laravel (revisto em 2026-12-10): `tenant.{id}.estoque` (vitrine, pela matriz do host) e `tenant.{id}.crm` (painel, pela matriz da sessão). O WebSocket só abre no navegador, nunca no render SSR.
- **Frontend**: Angular (versão estável atual), num workspace com dois apps: `vitrine` (SSR, `@angular/ssr`) e `painel` (SPA). Bibliotecas compartilhadas: tokens/UI e cliente da API.
- **Banco/cache/fila**: MySQL 8 · Redis (fila, cache, pub/sub do Reverb).
- **Borda**: Caddy com TLS sob demanda, cujo endpoint `ask` consulta a API ("o domínio está cadastrado?"). Rotas: `painel.*` → SPA, `ws.*` → Reverb, `api.*` → Laravel, qualquer outro host → vitrine SSR.
- **Repositório**: monorepo — `apps/api` (Laravel), `apps/web` (workspace Angular com `vitrine` e `painel`), `infra/` (Caddy, stacks do Swarm), `docs/`. Sem Nx/Turborepo: o CI usa filtro por pasta. Cada app gera sua própria imagem, e o deploy é separado por serviço.
- **Infra**: Docker Swarm em servidor próprio no Brasil, com IP fixo. Serviços: caddy, vitrine-ssr, painel (estático), api, worker de fila, reverb, mysql, redis.

## LGPD (decidido)
A matriz é a **controladora** dos dados dos clientes dela, e a plataforma é **operadora**. Cada matriz tem sua política de privacidade, gerada a partir de um modelo nosso e versionada. Leads sem interação são apagados após **12 meses** (confirmado pelo usuário).

## Escala
Cenários definidos pelo usuário: 10, 50 e 100 matrizes, com 1 a 3 filiais cada, vários usuários e logins simultâneos. Detalhes, metas do k6 e estimativa de servidor em `docs/SCALE.md`.

## Versões (conferidas em 2026-12-07)
- **Laravel 13** (lançado em mar/2026; PHP 8.3–8.5 → usar **PHP 8.4**). O Laravel 14 é esperado no 1º tri/2027; a atualização entra como tarefa quando sair.
- **Angular 22** (lançado em jun/2026, suporte ativo até jun/2027 e LTS até jun/2028).
- **stancl/tenancy v3.10.1**: suporta Laravel 13 e tem o `PermissionControlledMySQLDatabaseManager` (cria um usuário MySQL por tenant, confirmado no código-fonte da branch 3.x). A v4 ainda não tem release estável e **não** será usada.
- **Laravel Reverb**: suporta Laravel 10.47–13, com escala horizontal via Redis.
- **MySQL 8.4 LTS**, **Redis 7**, **Node LTS** (a versão exata é conferida no scaffold, contra a exigida pelo Angular 22).

## Consulta por placa/chassi ligada à FIPE
Fornecedor ainda não escolhido (o usuário vai validar o custo). Opções: SENATRAN via SERPRO (oficial, por faixa de volume, contrato com CNPJ) ou intermediários (consultadeplaca.net, Direct Data etc., com fonte e termos a conferir).

**Fluxo no cadastro do veículo:**
1. O usuário digita a placa **ou** o chassi, e o sistema valida o formato antes de cobrar consulta (placa antiga/Mercosul; chassi com 17 caracteres, sem I/O/Q).
2. `VehicleLookup` consulta o fornecedor e devolve um formato **nosso**: placa, chassi, marca, modelo, ano de fabricação/modelo, cor, combustível e os códigos FIPE, se vierem.
3. `FipeMatcher` liga o resultado ao catálogo FIPE central:
   - se veio o código FIPE e ele existe no catálogo, o vínculo é direto;
   - senão, busca por marca + modelo + ano-modelo e devolve candidatos ordenados.
   - **Nunca escolhe sozinho quando há mais de um candidato.** O usuário confirma a versão numa lista curta.
4. O formulário vem preenchido, com tudo editável. O veículo grava o `codigo_fipe` + `ano_modelo` (o vínculo) e a origem dos dados (`manual | consulta:<fornecedor>`).

**Regras:**
- Dado de proprietário (nome, CPF) é descartado no adaptador e nunca chega ao banco nem ao log.
- Cada consulta fica registrada no schema da matriz (quem, quando, fornecedor, custo, placa/chassi), o que serve para cobrar ou limitar por matriz.
- O resultado técnico fica em cache por chassi dentro da matriz, para não pagar duas vezes pelo mesmo carro.
- Limite mensal de consultas por matriz, configurável.
- Trocar de fornecedor = escrever um adaptador novo. Nada muda no matcher, no formulário nem no banco.

**Na fatia 1:** entram o contrato `VehicleLookup`, o `FipeMatcher` (a parte difícil, independente de fornecedor), o registro de consultas e um adaptador **fake** para testes. O formulário já tem o campo "placa ou chassi" atrás de uma feature flag desligada. **Fatia futura:** o adaptador real do fornecedor escolhido, que só liga a flag.

## Riscos
- **Vazamento entre revendas**: o usuário MySQL é por schema e o teste de isolamento roda no CI. Canais privados autorizados no servidor.
- **LGPD**: o lead tem nome e telefone. Política de privacidade com aceite no formulário, retenção definida, rota de exclusão planejada para a fatia de CRM, nada de dado pessoal em log.
- **Segurança**: upload validado e reprocessado; rate limit em login e lead; captcha/anti-bot no formulário de lead; cabeçalhos de segurança no Caddy.
- **Carga**: a vitrine é pública e indexável. Cache da listagem por revenda e teste k6 da vitrine desde o dia 1.
- **Operação**: as migrations rodam em N schemas a cada deploy. Precisa ser idempotente e o deploy deve falhar rápido se um schema falhar.

## Decisões do autor (sem pergunta ao usuário; podem ser corrigidas)
- Uma vitrine por matriz (não por filial), com filtro e a filial exibida em cada veículo. Veículos da garagem aparecem na vitrine com o local "consulte disponibilidade".
- Login por índice `e-mail → matriz` no central, com credenciais no schema da matriz (ver Modelo de domínio).
- Revenda com domínio próprio: o subdomínio `<slug>.revendacarros.com.br` faz **301** para o domínio próprio (um endereço oficial, sem conteúdo duplicado).
- A vitrine SSR chama a API pela rede interna do Swarm, repassando o host original num cabeçalho (`X-Tenant-Host`). A API só aceita esse cabeçalho junto do segredo do SSR (`X-Ssr-Token`, revisto em 2026-12-10); de fora, os dois são descartados no Caddy.
- CORS e origens do Reverb: lista dinâmica com os domínios cadastrados da revenda e `painel.*`.

## Fica a critério de quem constrói
Nomes de pastas e classes, biblioteca de UI/CSS do Angular (seguindo os tokens da `frontend-ux`), formato de armazenamento das fotos (disco local por revenda vs S3 compatível), estrutura interna dos testes.
