ALTER TABLE pagos_clientes
    ADD COLUMN importe_tratamiento DECIMAL(10,2) NULL,
    ADD COLUMN descuento DECIMAL(5,2) NOT NULL DEFAULT 0,
    ADD COLUMN codigo_facturacion INT NULL,
    ADD COLUMN forma_pago INT NULL,
    ALGORITHM=INPLACE,
    LOCK=NONE;
