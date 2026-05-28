-- =============================================================================
-- Sistema de Login - PostgreSQL Schema
-- =============================================================================

CREATE DATABASE metropolitano;

\c metropolitano;

CREATE TABLE usuarios (
    id            SERIAL        PRIMARY KEY,
    rut           VARCHAR(12)   NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    nombres       VARCHAR(150)  NOT NULL,
    activo        BOOLEAN       NOT NULL DEFAULT TRUE,
    ultimo_login  TIMESTAMP,
    created_at    TIMESTAMP     NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_usuarios_rut ON usuarios(rut);
CREATE INDEX idx_usuarios_activo ON usuarios(activo);

-- =============================================================================
-- USUARIO POR DEFECTO
-- RUT: 11.111.111-1
-- Pass: Admin123!
-- =============================================================================
INSERT INTO usuarios (rut, password_hash, nombres, activo)
VALUES (
    '11.111.111-1',
    '$2y$12$xOSXdQoEp5Ikt0wzIVpWKOdIspWVrLwoHsa86c.4F6ZqCsH0ktBTq',
    'Admin Sistema',
    TRUE
);
