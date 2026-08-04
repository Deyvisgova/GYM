CREATE TABLE IF NOT EXISTS auditoria (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    usuario_nombre VARCHAR(150) NOT NULL,
    accion VARCHAR(80) NOT NULL,
    modulo VARCHAR(80) NOT NULL,
    entidad_tipo VARCHAR(80) NULL,
    entidad_id VARCHAR(80) NULL,
    descripcion VARCHAR(500) NOT NULL,
    datos_json JSON NULL,
    ip VARCHAR(45) NOT NULL,
    user_agent VARCHAR(255) NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_fecha (creado_en),
    INDEX idx_auditoria_usuario (usuario_id, creado_en),
    INDEX idx_auditoria_modulo (modulo, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
