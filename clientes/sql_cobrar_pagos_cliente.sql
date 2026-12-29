-- Los documentos y su importe pagado se guardan en la misma transacción.
ALTER TABLE cobros ENGINE = InnoDB;
ALTER TABLE cobros_det ENGINE = InnoDB;
ALTER TABLE facturas ENGINE = InnoDB;
ALTER TABLE facturas_det ENGINE = InnoDB;
