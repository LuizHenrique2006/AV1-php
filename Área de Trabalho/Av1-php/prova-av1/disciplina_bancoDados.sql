CREATE DATABASE faculdade;

USE faculdade;

CREATE TABLE disciplinas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    cargaHoraria INT NOT NULL
);