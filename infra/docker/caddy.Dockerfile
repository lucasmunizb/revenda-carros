# Caddy de borda (dev, staging e prod). Build: docker build -f infra/docker/caddy.Dockerfile infra/caddy
# Conferido 2026-12-08: caddy-docker/2.11/alpine/Dockerfile (setcap cap_net_bind_service, XDG em /data e /config).
# Binário recompilado: o oficial 2.11.9 traz golang.org/x/net 0.60.0 (CVE-2026-78661, HIGH).
# Quando uma release do Caddy já vier corrigida, apagar o estágio build.
FROM caddy:2.11.9-builder-alpine@sha256:eb9c50343f779a125fd9d5fc3fbafcde2bafb6d61454af0bdad174f3a4eb6ae6 AS build
RUN xcaddy build v2.11.9 --replace golang.org/x/net=golang.org/x/net@v0.62.0

FROM caddy:2.11.9-alpine@sha256:003a97808e781aa9f7e75cc2f43d34d461099031faf5e20faefb9f61126836f0
COPY --from=build /usr/bin/caddy /usr/bin/caddy
RUN apk upgrade --no-cache && setcap cap_net_bind_service=+p /usr/bin/caddy && chown -R 1000:1000 /data /config
COPY Caddyfile *.caddy /etc/caddy/
USER 1000:1000
HEALTHCHECK --interval=10s --timeout=3s --retries=3 CMD ["wget", "-q", "-O", "/dev/null", "http://127.0.0.1:2019/config/"]
