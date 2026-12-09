-- Só dev/CI. Idempotente: `make migrate` reaplica em volume antigo.
CREATE DATABASE IF NOT EXISTS testing;
GRANT ALL PRIVILEGES ON testing.* TO 'app'@'%';
-- Tenancy: o app cria um schema e um usuário MySQL por matriz (`testing_tenant_` é só da suíte).
GRANT CREATE USER ON *.* TO 'app'@'%';
GRANT SELECT ON mysql.user TO 'app'@'%';
GRANT ALL PRIVILEGES ON `tenant\_%`.* TO 'app'@'%' WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON `testing\_tenant\_%`.* TO 'app'@'%' WITH GRANT OPTION;
