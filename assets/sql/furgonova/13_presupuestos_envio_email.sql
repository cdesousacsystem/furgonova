-- =====================================================================
-- FURGONOVA · 13_presupuestos_envio_email.sql
-- Envío del presupuesto en PDF por email (al del cliente o, si no tiene,
-- al de contacto). Se guarda el último envío:
--   - `fecha_envio`: cuándo se envió por última vez.
--   - `email_envio`: a qué dirección.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'presupuestos_alquiler' AND column_name = 'fecha_envio') = 0,
              'ALTER TABLE `presupuestos_alquiler`
                 ADD COLUMN `fecha_envio` datetime NULL DEFAULT NULL AFTER `fecha_aceptacion`,
                 ADD COLUMN `email_envio` varchar(150) NOT NULL DEFAULT '''' AFTER `fecha_envio`',
              'DO 0');
PREPARE consulta FROM @sql; EXECUTE consulta; DEALLOCATE PREPARE consulta;
