-- =====================================================================
-- FURGONOVA · 07_mantenimiento.sql
-- Fase 3: mantenimiento de la flota.
--   - `tipos_mantenimiento`: cambio de aceite, neumáticos, ITV... con
--     cada cuántos km y/o meses se repiten.
--   - `mantenimientos`: cada intervención en un vehículo (programada,
--     en curso o realizada), con su coste, el taller (proveedor) y cuándo
--     toca la siguiente.
--   - Permisos del grupo Mantenimiento del menú Flota.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

-- intervalo_km / intervalo_meses: NULL = no se repite por km / por tiempo
-- es_itv = 1: al realizarlo, su "próxima fecha" pasa a ser la ITV del vehículo
CREATE TABLE IF NOT EXISTS `tipos_mantenimiento` (
  `id_tipo_mantenimiento` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) NOT NULL DEFAULT '',
  `intervalo_km` int(10) unsigned DEFAULT NULL,
  `intervalo_meses` tinyint(3) unsigned DEFAULT NULL,
  `es_itv` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_tipo_mantenimiento`),
  UNIQUE KEY `uk_tipos_mantenimiento_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- estado: programado | en_curso | realizado
--   en_curso pone el vehículo "En taller"; al terminar vuelve a "Disponible".
-- fecha_inicio: fecha prevista (programado) o de entrada en el taller
-- fecha_fin: fecha en que se terminó (realizado) o prevista de salida
-- km: kilómetros del vehículo en la intervención
-- proxima_fecha / proximo_km: cuándo toca el siguiente del mismo tipo
-- id_proveedor: taller (tabla proveedores, MyISAM: sin clave foránea)
CREATE TABLE IF NOT EXISTS `mantenimientos` (
  `id_mantenimiento` int(11) NOT NULL AUTO_INCREMENT,
  `id_vehiculo` int(11) NOT NULL,
  `id_tipo_mantenimiento` int(11) DEFAULT NULL,
  `estado` varchar(12) NOT NULL DEFAULT 'programado',
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `km` int(10) unsigned DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL DEFAULT '',
  `coste` decimal(10,2) DEFAULT NULL,
  `id_proveedor` int(11) DEFAULT NULL,
  `proxima_fecha` date DEFAULT NULL,
  `proximo_km` int(10) unsigned DEFAULT NULL,
  `obs` text,
  `id_usuario_creador` int(11) DEFAULT NULL,
  `fecha_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_mantenimiento`),
  KEY `idx_mantenimientos_vehiculo` (`id_vehiculo`, `estado`),
  KEY `idx_mantenimientos_tipo` (`id_tipo_mantenimiento`),
  KEY `idx_mantenimientos_fecha` (`fecha_inicio`),
  CONSTRAINT `fk_mantenimientos_vehiculo` FOREIGN KEY (`id_vehiculo`)
    REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_mantenimientos_tipo` FOREIGN KEY (`id_tipo_mantenimiento`)
    REFERENCES `tipos_mantenimiento` (`id_tipo_mantenimiento`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tipos de partida (los intervalos se ajustan en Flota > Tipos de mantenimiento).
INSERT IGNORE INTO `tipos_mantenimiento` (`id_tipo_mantenimiento`, `nombre`, `descripcion`, `intervalo_km`, `intervalo_meses`, `es_itv`) VALUES
(1, 'Cambio de aceite y filtros', 'Aceite de motor, filtro de aceite, de aire y de habitáculo.', 15000, 12, 0),
(2, 'Revisión general', 'Revisión del fabricante: niveles, correas, luces, suspensión.', 30000, 24, 0),
(3, 'Neumáticos', 'Cambio o rotación de neumáticos.', 40000, NULL, 0),
(4, 'Frenos', 'Pastillas, discos y líquido de frenos.', 30000, NULL, 0),
(5, 'ITV', 'Inspección técnica. Indique como próxima fecha la que figura en la tarjeta.', NULL, 12, 1),
(6, 'Reparación / avería', 'Intervenciones no periódicas.', NULL, NULL, 0);

-- ---------------------------------------------------------------------
-- Permisos. Submenús de Flota (14x); crear 36x, editar 46x, borrar 56x.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(142, 'ver_submenu_flota_mantenimientos', 'Permiso para ver el submenu Mantenimientos en Flota'),
(143, 'ver_submenu_flota_tipos-de-mantenimiento', 'Permiso para ver el submenu Tipos de mantenimiento en Flota'),
(362, 'crear_mantenimiento', 'Permiso para crear mantenimientos'),
(363, 'crear_tipo-mantenimiento', 'Permiso para crear tipos de mantenimiento'),
(462, 'editar_mantenimiento', 'Permiso para editar mantenimientos'),
(463, 'editar_tipo-mantenimiento', 'Permiso para editar tipos de mantenimiento'),
(563, 'borrar_mantenimiento', 'Permiso para borrar mantenimientos'),
(564, 'borrar_tipo-mantenimiento', 'Permiso para borrar tipos de mantenimiento');
