-- Marca las líneas de pago anticipado para poder anularlas desde la ficha del paciente.
ALTER TABLE pagos_clientes
    ADD COLUMN anticipo TINYINT(1) NOT NULL DEFAULT 0;

-- Anticipos registrados antes de esta migración.
UPDATE pagos_clientes
SET anticipo = 1
WHERE debe = 0
  AND paga > 0
  AND codigo_articulo = ''
  AND descripcion LIKE 'Pago anticipado mediante %';
