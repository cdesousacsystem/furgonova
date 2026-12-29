-- =====================================================================
-- FURGONOVA · 05_clientes.sql
-- Fase 1: clientes de alquiler y sus conductores autorizados.
--   - `clientes` pasa a InnoDB/utf8 (la tabla de conductores le pone una FK).
--   - Nuevos campos del cliente: tipo de documento y nacionalidad.
--   - Nueva tabla `clientes_conductores`: cada cliente tiene uno o varios
--     conductores, cada uno con su carné. En la Fase 4 la reserva elegirá
--     qué conductor lleva la furgoneta.
--   - Permisos de conductores; se retiran los de contactos y descuentos
--     de cliente, que ya no tienen interfaz.
-- Se puede ejecutar más de una vez: las columnas se añaden solo si faltan.
-- =====================================================================

SET NAMES utf8;

-- ---------------------------------------------------------------------
-- clientes: motor, juego de caracteres y campos nuevos
-- ---------------------------------------------------------------------
ALTER TABLE `clientes` ENGINE=InnoDB;
ALTER TABLE `clientes` CONVERT TO CHARACTER SET utf8 COLLATE utf8_general_ci;

DROP PROCEDURE IF EXISTS `furgonova_add_columna`;
DELIMITER $$
CREATE PROCEDURE `furgonova_add_columna`(IN p_tabla VARCHAR(64), IN p_columna VARCHAR(64), IN p_definicion TEXT)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = p_tabla AND COLUMN_NAME = p_columna
    ) THEN
        SET @sql_add = CONCAT('ALTER TABLE `', p_tabla, '` ADD COLUMN `', p_columna, '` ', p_definicion);
        PREPARE stmt_add FROM @sql_add;
        EXECUTE stmt_add;
        DEALLOCATE PREPARE stmt_add;
    END IF;
END$$
DELIMITER ;

CALL furgonova_add_columna('clientes', 'tipo_documento', "VARCHAR(10) NOT NULL DEFAULT 'DNI' AFTER `apellidos`");
CALL furgonova_add_columna('clientes', 'nacionalidad', "VARCHAR(60) NOT NULL DEFAULT '' AFTER `cif`");

DROP PROCEDURE IF EXISTS `furgonova_add_columna`;

-- La fecha de nacimiento es opcional: NULL en lugar de 0000-00-00.
ALTER TABLE `clientes` MODIFY `fecha_nacimiento` date DEFAULT NULL;
UPDATE `clientes` SET `fecha_nacimiento` = NULL WHERE `fecha_nacimiento` = '0000-00-00';

-- ---------------------------------------------------------------------
-- clientes_conductores
-- tipo_documento: DNI | NIE | PASAPORTE | OTRO
-- carnet_tipo: permisos separados por comas, p. ej. "B" o "B,C1"
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clientes_conductores` (
  `id_conductor` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_cliente` int(10) NOT NULL,
  `nombre` varchar(100) NOT NULL DEFAULT '',
  `apellidos` varchar(100) NOT NULL DEFAULT '',
  `tipo_documento` varchar(10) NOT NULL DEFAULT 'DNI',
  `documento` varchar(20) NOT NULL DEFAULT '',
  `nacionalidad` varchar(60) NOT NULL DEFAULT '',
  `fecha_nacimiento` date DEFAULT NULL,
  `telefono` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL DEFAULT '',
  `carnet_numero` varchar(30) NOT NULL DEFAULT '',
  `carnet_tipo` varchar(60) NOT NULL DEFAULT 'B',
  `carnet_fecha_expedicion` date DEFAULT NULL,
  `carnet_fecha_caducidad` date DEFAULT NULL,
  `principal` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `obs` text,
  `fecha_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_conductor`),
  KEY `idx_conductores_cliente` (`codigo_cliente`),
  KEY `idx_conductores_documento` (`documento`),
  CONSTRAINT `fk_conductores_cliente` FOREIGN KEY (`codigo_cliente`)
    REFERENCES `clientes` (`codigo_cliente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---------------------------------------------------------------------
-- Permisos (convención: crear_x 3xx, editar_x 4xx, borrar_x 5xx)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(350, 'crear_conductor-cliente', 'Permiso para añadir conductores a un cliente'),
(450, 'editar_conductor-cliente', 'Permiso para editar los conductores de un cliente'),
(550, 'borrar_conductor-cliente', 'Permiso para borrar conductores de un cliente');

-- Contactos y descuentos por familia/artículo del cliente: sin interfaz en Furgonova.
DELETE FROM `roles_permisos` WHERE `permiso_id` IN (503, 504, 505);
DELETE FROM `permisos` WHERE `id` IN (503, 504, 505);
DROP TABLE IF EXISTS `contactos_cli`, `clientes_familias`, `clientes_articulos`;

-- Tablas transitorias de la clínica (04) que ya no consulta ningún código.
DROP TABLE IF EXISTS `clientes_bonos_detalles`, `sub_especialidades`, `companias`, `clientes_volantes_detalles`;
