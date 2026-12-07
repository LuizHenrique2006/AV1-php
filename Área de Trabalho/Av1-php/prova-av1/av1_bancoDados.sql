CREATE DATABASE IF NOT EXISTS sr_waterfalls
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sr_waterfalls;

CREATE TABLE IF NOT EXISTS perguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo CHAR(1) NOT NULL COMMENT 'M = múltipla escolha; T = texto',
    pergunta TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS respostas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pergunta_id INT NOT NULL,
    alternativa CHAR(1) NOT NULL COMMENT 'A-D ou T',
    resposta TEXT NOT NULL,
    correta TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_respostas_perguntas
      FOREIGN KEY (pergunta_id) REFERENCES perguntas(id)
      ON DELETE CASCADE,
    UNIQUE KEY uq_pergunta_alternativa (pergunta_id, alternativa)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL
) ENGINE=InnoDB;