-- =====================================================================
-- FURGONOVA · 12_presupuestos_sin_cliente.sql
-- Presupuestos sin cliente: se pueden hacer a alguien que todavía no es
-- cliente (solo con su nombre y su teléfono o email) y vincularlo después
-- a un cliente. Para aceptarlo (crear la reserva) hace falta el cliente.
--   - `presupuestos_alquiler.codigo_cliente` pasa a admitir NULL.
--   - `contacto_nombre`, `contacto_telefono`, `contacto_email`: a quién se
--     hace el presupuesto mientras no tiene cliente.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

ALTER TABLE `presupuestos_alquiler` MODIFY `codigo_cliente` int(10) NULL DEFAULT NULL;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'presupuestos_alquiler' AND column_name = 'contacto_nombre') = 0,
              'ALTER TABLE `presupuestos_alquiler`
                 ADD COLUMN `contacto_nombre` varchar(150) NOT NULL DEFAULT '''' AFTER `codigo_cliente`,
                 ADD COLUMN `contacto_telefono` varchar(30) NOT NULL DEFAULT '''' AFTER `contacto_nombre`,
                 ADD COLUMN `contacto_email` varchar(150) NOT NULL DEFAULT '''' AFTER `contacto_telefono`',
              'DO 0');
PREPARE consulta FROM @sql; EXECUTE consulta; DEALLOCATE PREPARE consulta;
