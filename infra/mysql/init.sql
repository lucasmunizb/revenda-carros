-- Só dev/CI: banco separado para a suíte de testes.
CREATE DATABASE IF NOT EXISTS testing;
GRANT ALL PRIVILEGES ON testing.* TO 'app'@'%';
