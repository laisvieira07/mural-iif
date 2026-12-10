-- ==================================================
-- BANCO DE DADOS MURALIF
-- Usuários possuem contas individuais e todas as tarefas ficam no mesmo quadro.
-- ==================================================
CREATE DATABASE IF NOT EXISTS muralif
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE muralif;

-- A matrícula única identifica cada conta; a senha contém somente o hash.
CREATE TABLE IF NOT EXISTS usuarios (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(120) NOT NULL,
  matricula CHAR(14) NOT NULL,
  senha VARCHAR(255) NOT NULL,
  data_cadastro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_matricula (matricula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cada tarefa referencia quem a criou; todas as contas consultam esta mesma tabela.
CREATE TABLE IF NOT EXISTS tarefas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo VARCHAR(70) NOT NULL,
  descricao VARCHAR(260) NOT NULL,
  responsavel VARCHAR(50) NOT NULL,
  status ENUM('pending', 'completed') NOT NULL DEFAULT 'pending',
  criado_por INT UNSIGNED NOT NULL,
  data_criacao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  data_atualizacao TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tarefas_status_data (status, data_criacao),
  KEY idx_tarefas_criado_por (criado_por),
  CONSTRAINT fk_tarefas_usuario
    FOREIGN KEY (criado_por) REFERENCES usuarios (id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
