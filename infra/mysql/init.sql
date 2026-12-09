-- Só dev/CI. Idempotente: `make migrate` reaplica em volume antigo. Produção: infra/mysql/prod-users.sh.
CREATE DATABASE IF NOT EXISTS testing;
GRANT ALL PRIVILEGES ON testing.* TO 'app'@'%';

-- Aplicação (site e painel): só dados do central.
REVOKE IF EXISTS ALL PRIVILEGES ON app.* FROM 'app'@'%';
REVOKE IF EXISTS CREATE USER ON *.* FROM 'app'@'%';
REVOKE IF EXISTS SELECT ON mysql.user FROM 'app'@'%';
REVOKE IF EXISTS GRANT OPTION ON `tenant\_%`.* FROM 'app'@'%';
REVOKE IF EXISTS ALL PRIVILEGES ON `tenant\_%`.* FROM 'app'@'%';
REVOKE IF EXISTS GRANT OPTION ON `testing\_tenant\_%`.* FROM 'app'@'%';
REVOKE IF EXISTS ALL PRIVILEGES ON `testing\_tenant\_%`.* FROM 'app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON app.* TO 'app'@'%';

-- Manutenção (migrations e criação de matriz): estrutura no central e em todas as matrizes.
CREATE USER IF NOT EXISTS 'migrator'@'%' IDENTIFIED BY 'migrator';
GRANT CREATE USER ON *.* TO 'migrator'@'%';
GRANT SELECT (`User`) ON mysql.user TO 'migrator'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON app.* TO 'migrator'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON testing.* TO 'migrator'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON `tenant\_%`.* TO 'migrator'@'%' WITH GRANT OPTION;
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES ON `testing\_tenant\_%`.* TO 'migrator'@'%' WITH GRANT OPTION;
