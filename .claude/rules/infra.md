---
paths:
  - ".github/**"
  - "docker-compose*.yml"
  - "stack*.yml"
  - "infra/**"
  - "Makefile"
---
# Infra

- Antes de editar workflow, compose, stack ou Dockerfile: confira o formato na doc oficial e diga em uma linha o que conferiu.
- Imagem sempre com versão; em staging/prod e ferramentas de CI, pinada por digest (`@sha256:`). Nunca `latest`.
- Todo serviço de longa duração tem `healthcheck`.
- Segredo nunca em `environment:`: em prod é Docker secret + variável `X_FILE` (lida por `App\Support\DockerSecrets`). `config:cache` só no start do container, nunca no build.
- Porta de banco/Redis não publicada fora do dev (seguranca-site 5.4). Container roda como não-root (seguranca-site 1.9).
