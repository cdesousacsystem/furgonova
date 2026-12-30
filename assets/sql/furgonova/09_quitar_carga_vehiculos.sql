-- =====================================================================
-- FURGONOVA · 09_quitar_carga_vehiculos.sql
-- Quita de la flota los datos de carga útil (kg) y volumen de carga (m³):
--   - borra las columnas `carga_kg` y `volumen_m3` de `vehiculos`, si
--     existen (06_flota.sql ya no las crea);
--   - quita los m³ de las descripciones de serie de los tipos de vehículo
--     (solo si no se han cambiado a mano).
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'vehiculos' AND column_name = 'carga_kg') > 0,
              'ALTER TABLE `vehiculos` DROP COLUMN `carga_kg`', 'DO 0');
PREPARE consulta FROM @sql; EXECUTE consulta; DEALLOCATE PREPARE consulta;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'vehiculos' AND column_name = 'volumen_m3') > 0,
              'ALTER TABLE `vehiculos` DROP COLUMN `volumen_m3`', 'DO 0');
PREPARE consulta FROM @sql; EXECUTE consulta; DEALLOCATE PREPARE consulta;

UPDATE `tipos_vehiculo` SET `descripcion` = 'Tipo Kangoo, Berlingo, Partner.'
 WHERE `id_tipo_vehiculo` = 1 AND `descripcion` = 'Hasta 5 m³ de carga. Tipo Kangoo, Berlingo, Partner.';
UPDATE `tipos_vehiculo` SET `descripcion` = 'Tipo Vito, Trafic, Transit Custom.'
 WHERE `id_tipo_vehiculo` = 2 AND `descripcion` = 'De 6 a 10 m³. Tipo Vito, Trafic, Transit Custom.';
UPDATE `tipos_vehiculo` SET `descripcion` = 'Tipo Sprinter, Master, Ducato, Crafter.'
 WHERE `id_tipo_vehiculo` = 3 AND `descripcion` = 'Más de 10 m³. Tipo Sprinter, Master, Ducato, Crafter.';
