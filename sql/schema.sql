-- =====================================================================
--  Sistema de Cobrança de Estacionamento por Minutagem
--  Banco de dados MySQL / MariaDB (compatível com XAMPP)
--
--  Como usar no XAMPP:
--   1) Abra o phpMyAdmin (http://localhost/phpmyadmin)
--   2) Importe este arquivo (aba "Importar"); ele cria o banco e as tabelas
--   3) Copie a pasta do projeto para htdocs/estacionamento
--   4) Acesse http://localhost/estacionamento/
--
--  Login inicial:  admin@local  /  admin123
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `estacionamento`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `estacionamento`;

-- ---------------------------------------------------------------------
-- Usuários (papéis: admin, operador, cliente)
-- ---------------------------------------------------------------------
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `tariffs`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
    `id`            INT AUTO_INCREMENT PRIMARY KEY,
    `name`          VARCHAR(120) NOT NULL,
    `email`         VARCHAR(160) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('admin','operador','cliente') NOT NULL DEFAULT 'cliente',
    `phone`         VARCHAR(40) NULL,
    `active`        TINYINT(1) NOT NULL DEFAULT 1,
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Configurações gerais (chave/valor) — "configurável em tudo"
-- ---------------------------------------------------------------------
CREATE TABLE `settings` (
    `skey`   VARCHAR(80) PRIMARY KEY,
    `svalue` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tarifas (planos de cobrança configuráveis, ex.: por tipo de veículo)
-- ---------------------------------------------------------------------
CREATE TABLE `tariffs` (
    `id`                 INT AUTO_INCREMENT PRIMARY KEY,
    `name`               VARCHAR(80) NOT NULL,
    `price_per_minute`   DECIMAL(10,4) NOT NULL DEFAULT 0,
    `first_minutes_free` INT NOT NULL DEFAULT 0,
    `minimum_minutes`    INT NOT NULL DEFAULT 0,
    `minimum_charge`     DECIMAL(10,2) NOT NULL DEFAULT 0,
    `max_daily_charge`   DECIMAL(10,2) NOT NULL DEFAULT 0,
    `rounding`           ENUM('minute','hour') NOT NULL DEFAULT 'minute',
    `active`             TINYINT(1) NOT NULL DEFAULT 1,
    `is_default`         TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Tickets (entradas/saídas de veículos)
-- ---------------------------------------------------------------------
CREATE TABLE `tickets` (
    `id`                INT AUTO_INCREMENT PRIMARY KEY,
    `code`              VARCHAR(40) NOT NULL UNIQUE,
    `plate`             VARCHAR(20) NOT NULL,
    `model`             VARCHAR(60) NULL,
    `color`             VARCHAR(40) NULL,
    `tariff_id`         INT NOT NULL,
    `client_id`         INT NULL,
    `client_email`      VARCHAR(160) NULL,
    `entry_at`          DATETIME NOT NULL,
    `exit_at`           DATETIME NULL,
    `real_minutes`      INT NULL,
    `billed_minutes`    INT NULL,
    `amount`            DECIMAL(10,2) NULL,
    `status`            ENUM('aberto','fechado','pago','cancelado') NOT NULL DEFAULT 'aberto',
    `paid`              TINYINT(1) NOT NULL DEFAULT 0,
    `payment_method`    VARCHAR(40) NULL,
    `operator_entry_id` INT NULL,
    `operator_exit_id`  INT NULL,
    `email_sent_at`     DATETIME NULL,
    `notes`             TEXT NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_ticket_tariff` FOREIGN KEY (`tariff_id`) REFERENCES `tariffs`(`id`),
    CONSTRAINT `fk_ticket_client` FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_status` (`status`),
    INDEX `idx_plate` (`plate`),
    INDEX `idx_entry` (`entry_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  DADOS INICIAIS
-- =====================================================================

-- Usuários padrão (senhas: admin123 / operador123 / cliente123)
INSERT INTO `users` (`name`, `email`, `password_hash`, `role`) VALUES
('Administrador', 'admin@local',    '$2y$10$dXBXBp3SvYp2hrGOFujHR.ML9x.i8lZoCixBlEbzso2fQKxrFmbyW', 'admin'),
('Operador',      'operador@local', '$2y$10$fLBv9OCsBUD.qEYyo.G3O.U9ORwnuIvNaZe1l7xU3CArNQEQk.eQ2', 'operador'),
('Cliente Teste', 'cliente@local',  '$2y$10$7FGYvf1wev1.zP0RdxQKj.xywFOXFz8bPbFyFcWSfiBtuOBGBfOYq', 'cliente');

-- Tarifas padrão
INSERT INTO `tariffs`
    (`name`, `price_per_minute`, `first_minutes_free`, `minimum_minutes`, `minimum_charge`, `max_daily_charge`, `rounding`, `active`, `is_default`) VALUES
('Carro', 0.2000, 15, 30, 5.00, 40.00, 'minute', 1, 1),
('Moto',  0.1000, 15, 30, 3.00, 25.00, 'minute', 1, 0);

-- Configurações gerais
INSERT INTO `settings` (`skey`, `svalue`) VALUES
('company_name',    'Meu Estacionamento'),
('company_doc',     ''),
('company_address', ''),
('company_phone',   ''),
('currency',        'R$'),
('timezone',        'America/Sao_Paulo'),
-- SMTP / e-mail (configurável pelo admin)
('mail_enabled',    '0'),
('smtp_host',       ''),
('smtp_port',       '587'),
('smtp_secure',     'tls'),
('smtp_user',       ''),
('smtp_pass',       ''),
('smtp_from_email', ''),
('smtp_from_name',  'Meu Estacionamento');
