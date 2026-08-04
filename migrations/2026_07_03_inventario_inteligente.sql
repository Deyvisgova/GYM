ALTER TABLE productos
    ADD COLUMN stock_minimo INT NOT NULL DEFAULT 5 AFTER stock;

CREATE TABLE IF NOT EXISTS inventario_lotes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    codigo_lote VARCHAR(80) NOT NULL,
    fecha_vencimiento DATE NULL,
    cantidad_inicial INT NOT NULL,
    cantidad_actual INT NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_lotes_producto (producto_id),
    INDEX idx_lotes_vencimiento (fecha_vencimiento, cantidad_actual),
    CONSTRAINT fk_lotes_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos_inventario (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    usuario_id INT NULL,
    tipo VARCHAR(30) NOT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    referencia_tipo VARCHAR(50) NULL,
    referencia_id VARCHAR(80) NULL,
    lote_codigo VARCHAR(80) NULL,
    fecha_vencimiento DATE NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mov_producto_fecha (producto_id, creado_en),
    INDEX idx_mov_fecha (creado_en),
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id),
    CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO inventario_lotes (producto_id,codigo_lote,fecha_vencimiento,cantidad_inicial,cantidad_actual)
SELECT p.id, CONCAT('SALDO-INICIAL-',p.id), NULL, p.stock, p.stock
FROM productos p
WHERE p.controla_stock=1 AND p.stock>0
  AND NOT EXISTS (SELECT 1 FROM inventario_lotes l WHERE l.producto_id=p.id);

INSERT INTO movimientos_inventario (producto_id,usuario_id,tipo,cantidad,stock_anterior,stock_nuevo,motivo,referencia_tipo)
SELECT p.id,NULL,'saldo_inicial',p.stock,0,p.stock,'Saldo existente al activar inventario inteligente','migracion'
FROM productos p
WHERE p.controla_stock=1 AND p.stock>0
  AND NOT EXISTS (SELECT 1 FROM movimientos_inventario m WHERE m.producto_id=p.id);
