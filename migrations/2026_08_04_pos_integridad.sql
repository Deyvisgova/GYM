ALTER TABLE ventas
    ADD COLUMN tipo_comprobante ENUM('nota','boleta','factura') NOT NULL DEFAULT 'boleta' AFTER metodo_pago,
    ADD COLUMN referencia_pago VARCHAR(100) NULL AFTER tipo_comprobante,
    ADD COLUMN efectivo_recibido DECIMAL(10,2) NULL AFTER referencia_pago,
    ADD COLUMN vuelto DECIMAL(10,2) NULL AFTER efectivo_recibido;
