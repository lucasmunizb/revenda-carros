#!/bin/sh
# Staging/prod: roda uma vez, na criação do volume do MySQL (docker-entrypoint-initdb.d).
# Senhas vêm de Docker secrets e precisam ser só letras e números (entram no SQL entre aspas).
# Tudo num subshell: sem bit de execução o entrypoint faz `source`, e um `set -u` solto o derruba.
(
set -eu
app=$(cat /run/secrets/db_password)
migrator=$(cat /run/secrets/db_migrator_password)
for p in "$app" "$migrator"; do
  case "$p" in ''|*[!A-Za-z0-9]*) echo "senha do banco vazia ou com caractere especial" >&2; exit 1 ;; esac
done
MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot <<SQL
CREATE USER IF NOT EXISTS 'app'@'%' IDENTIFIED BY '$app';
REVOKE IF EXISTS ALL PRIVILEGES ON app.* FROM 'app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON app.* TO 'app'@'%';
CREATE USER IF NOT EXISTS 'migrator'@'%' IDENTIFIED BY '$migrator';
GRANT CREATE USER ON *.* TO 'migrator'@'%';
GRANT SELECT (\`User\`) ON mysql.user TO 'migrator'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON app.* TO 'migrator'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON \`tenant\\_%\`.* TO 'migrator'@'%' WITH GRANT OPTION;
SQL
)
