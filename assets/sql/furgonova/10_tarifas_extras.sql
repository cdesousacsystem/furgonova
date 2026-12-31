-- =====================================================================
-- FURGONOVA · 10_tarifas_extras.sql
-- Fase 5a: tarifas de km y combustible, y extras de alquiler.
--   - `tipos_vehiculo`: km incluidos por día, precio del km de más,
--     precio del litro de combustible y capacidad del depósito.
--   - `reservas`: copia de esas condiciones al reservar (como precio_dia)
--     y total de los extras.
--   - `extras_alquiler`: catálogo de extras (segundo conductor, seguro,
--     accesorios...), por día o por reserva.
--   - `reservas_extras`: los extras de cada reserva, con su precio de
--     cuando se añadieron.
--   - Permisos del grupo Configuración del menú Reservas.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

-- ---------------------------------------------------------------------
-- Añade una columna si no existe: CALL furgonova_anadir_columna(tabla, columna, definición)
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS `furgonova_anadir_columna`;
DELIMITER $$
CREATE PROCEDURE `furgonova_anadir_columna`(IN tabla VARCHAR(64), IN columna VARCHAR(64), IN definicion VARCHAR(500))
BEGIN
  IF (SELECT COUNT(*) FROM information_schema.columns
       WHERE table_schema = DATABASE() AND table_name = tabla AND column_name = columna) = 0 THEN
    SET @sql = CONCAT('ALTER TABLE `', tabla, '` ADD COLUMN `', columna, '` ', definicion);
    PREPARE consulta FROM @sql;
    EXECUTE consulta;
    DEALLOCATE PREPARE consulta;
  END IF;
END$$
DELIMITER ;

-- km_dia_incluidos: km por día de alquiler que entran en el precio (NULL = sin límite)
-- precio_km_extra: lo que se cobra por cada km por encima de los incluidos
-- precio_litro_combustible / deposito_litros: para cobrar el combustible que falta
--   (el nivel se apunta en octavos del depósito)
CALL furgonova_anadir_columna('tipos_vehiculo', 'km_dia_incluidos', 'int(10) unsigned DEFAULT NULL AFTER `fianza_base`');
CALL furgonova_anadir_columna('tipos_vehiculo', 'precio_km_extra', 'decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `km_dia_incluidos`');
CALL furgonova_anadir_columna('tipos_vehiculo', 'precio_litro_combustible', 'decimal(10,3) NOT NULL DEFAULT 0.000 AFTER `precio_km_extra`');
CALL furgonova_anadir_columna('tipos_vehiculo', 'deposito_litros', 'smallint(5) unsigned DEFAULT NULL AFTER `precio_litro_combustible`');

-- Las mismas condiciones, copiadas a la reserva al crearla (se pueden cambiar a mano).
-- total: el alquiler (precio_dia × dias salvo ajuste); total_extras: la suma de reservas_extras.
CALL furgonova_anadir_columna('reservas', 'km_dia_incluidos', 'int(10) unsigned DEFAULT NULL AFTER `fianza`');
CALL furgonova_anadir_columna('reservas', 'precio_km_extra', 'decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `km_dia_incluidos`');
CALL furgonova_anadir_columna('reservas', 'precio_litro_combustible', 'decimal(10,3) NOT NULL DEFAULT 0.000 AFTER `precio_km_extra`');
CALL furgonova_anadir_columna('reservas', 'deposito_litros', 'smallint(5) unsigned DEFAULT NULL AFTER `precio_litro_combustible`');
CALL furgonova_anadir_columna('reservas', 'total_extras', 'decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `total`');

DROP PROCEDURE IF EXISTS `furgonova_anadir_columna`;

-- modo: dia (precio × cantidad × días de la reserva) | reserva (precio × cantidad, una vez)
-- activo = 0: ya no se ofrece en reservas nuevas, pero se conserva en las que lo tienen
CREATE TABLE IF NOT EXISTS `extras_alquiler` (
  `id_extra` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) NOT NULL DEFAULT '',
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `modo` varchar(10) NOT NULL DEFAULT 'dia',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_extra`),
  UNIQUE KEY `uk_extras_alquiler_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Una fila por extra y reserva. nombre, modo y precio son los del catálogo cuando se añadió:
-- si luego cambia el catálogo, la reserva conserva lo acordado.
-- importe = precio × cantidad (× dias de la reserva si modo = dia)
CREATE TABLE IF NOT EXISTS `reservas_extras` (
  `id_reserva_extra` int(11) NOT NULL AUTO_INCREMENT,
  `id_reserva` int(11) NOT NULL,
  `id_extra` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `modo` varchar(10) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `cantidad` smallint(5) unsigned NOT NULL DEFAULT 1,
  `importe` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_reserva_extra`),
  UNIQUE KEY `uk_reservas_extras` (`id_reserva`, `id_extra`),
  KEY `idx_reservas_extras_extra` (`id_extra`),
  CONSTRAINT `fk_reservas_extras_reserva` FOREIGN KEY (`id_reserva`)
    REFERENCES `reservas` (`id_reserva`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reservas_extras_extra` FOREIGN KEY (`id_extra`)
    REFERENCES `extras_alquiler` (`id_extra`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Extras de partida (los precios se ajustan en Reservas > Extras de alquiler).
INSERT IGNORE INTO `extras_alquiler` (`id_extra`, `nombre`, `descripcion`, `precio`, `modo`) VALUES
(1, 'Segundo conductor', 'Un conductor más autorizado a llevar el vehículo.', 0.00, 'reserva'),
(2, 'Seguro a todo riesgo', 'Sin franquicia en caso de daños.', 0.00, 'dia'),
(3, 'Carretilla de mano', 'Carretilla plegable para mudanzas.', 0.00, 'reserva'),
(4, 'Mantas de protección', 'Juego de mantas para proteger la carga.', 0.00, 'reserva'),
(5, 'Silla infantil', 'Silla homologada para niños.', 0.00, 'dia');

-- ---------------------------------------------------------------------
-- Permisos. Submenú de Reservas (17x); crear 37x, editar 47x, borrar 57x.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(172, 'ver_submenu_reservas_extras-de-alquiler', 'Permiso para ver el submenu Extras de alquiler en Reservas'),
(371, 'crear_extra-alquiler', 'Permiso para crear extras de alquiler'),
(471, 'editar_extra-alquiler', 'Permiso para editar extras de alquiler'),
(571, 'borrar_extra-alquiler', 'Permiso para borrar extras de alquiler');
