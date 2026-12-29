-- =====================================================================
-- FURGONOVA · 06_flota.sql
-- Fase 2: flota de vehículos.
--   - `tipos_vehiculo`: categorías con tarifa y fianza base.
--   - `vehiculos`: cada furgoneta, con su tarifa propia (si no, la del
--     tipo), sus datos técnicos y los vencimientos de ITV y seguro.
--   - Permisos del menú Flota.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

CREATE TABLE IF NOT EXISTS `tipos_vehiculo` (
  `id_tipo_vehiculo` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(255) NOT NULL DEFAULT '',
  `precio_dia_base` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fianza_base` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_tipo_vehiculo`),
  UNIQUE KEY `uk_tipos_vehiculo_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- estado: disponible | alquilada | taller | baja
--   (en las Fases 3 y 4 lo cambiarán los mantenimientos y las reservas)
-- precio_dia / fianza: NULL = se aplica la del tipo de vehículo
-- fecha_itv / fecha_vto_seguro: fecha en que vencen (próxima ITV, fin de la póliza)
CREATE TABLE IF NOT EXISTS `vehiculos` (
  `id_vehiculo` int(11) NOT NULL AUTO_INCREMENT,
  `matricula` varchar(15) NOT NULL,
  `bastidor` varchar(17) NOT NULL DEFAULT '',
  `marca` varchar(60) NOT NULL DEFAULT '',
  `modelo` varchar(80) NOT NULL DEFAULT '',
  `id_tipo_vehiculo` int(11) DEFAULT NULL,
  `color` varchar(40) NOT NULL DEFAULT '',
  `fecha_matriculacion` date DEFAULT NULL,
  `plazas` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `carga_kg` int(10) unsigned DEFAULT NULL,
  `volumen_m3` decimal(5,2) DEFAULT NULL,
  `combustible` varchar(20) NOT NULL DEFAULT 'Diésel',
  `cambio` varchar(15) NOT NULL DEFAULT 'Manual',
  `km_actuales` int(10) unsigned NOT NULL DEFAULT 0,
  `precio_dia` decimal(10,2) DEFAULT NULL,
  `fianza` decimal(10,2) DEFAULT NULL,
  `fecha_itv` date DEFAULT NULL,
  `fecha_vto_seguro` date DEFAULT NULL,
  `aseguradora` varchar(100) NOT NULL DEFAULT '',
  `poliza` varchar(50) NOT NULL DEFAULT '',
  `estado` varchar(15) NOT NULL DEFAULT 'disponible',
  `obs` text,
  `fecha_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_vehiculo`),
  UNIQUE KEY `uk_vehiculos_matricula` (`matricula`),
  KEY `idx_vehiculos_tipo` (`id_tipo_vehiculo`),
  KEY `idx_vehiculos_estado` (`estado`),
  CONSTRAINT `fk_vehiculos_tipo` FOREIGN KEY (`id_tipo_vehiculo`)
    REFERENCES `tipos_vehiculo` (`id_tipo_vehiculo`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Tipos de partida (las tarifas se ajustan en Flota > Tipos de vehículo).
INSERT IGNORE INTO `tipos_vehiculo` (`id_tipo_vehiculo`, `nombre`, `descripcion`) VALUES
(1, 'Furgoneta pequeña', 'Hasta 5 m³ de carga. Tipo Kangoo, Berlingo, Partner.'),
(2, 'Furgoneta mediana', 'De 6 a 10 m³. Tipo Vito, Trafic, Transit Custom.'),
(3, 'Furgoneta grande', 'Más de 10 m³. Tipo Sprinter, Master, Ducato, Crafter.'),
(4, 'Furgoneta de pasajeros', 'Hasta 9 plazas.');

-- ---------------------------------------------------------------------
-- Permisos. Menú: ver_flota (11) y sus submenús (14x).
-- crear_x 36x, editar_x 46x, borrar_x 56x. La documentación usa los
-- genéricos crear_directorio y crear_archivo, más borrar_archivo-vehiculo.
-- (El id 10 se evita: el calendario heredado lo trata como permiso especial.)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(11, 'ver_flota', 'Permiso para visualizar el menu de Flota'),
(140, 'ver_submenu_flota_vehiculos', 'Permiso para ver el submenu Vehículos en Flota'),
(141, 'ver_submenu_flota_tipos-de-vehiculo', 'Permiso para ver el submenu Tipos de vehículo en Flota'),
(360, 'crear_vehiculo', 'Permiso para dar de alta vehículos'),
(361, 'crear_tipo-vehiculo', 'Permiso para crear tipos de vehículo'),
(460, 'editar_vehiculo', 'Permiso para editar vehículos'),
(461, 'editar_tipo-vehiculo', 'Permiso para editar tipos de vehículo'),
(560, 'borrar_vehiculo', 'Permiso para borrar vehículos'),
(561, 'borrar_tipo-vehiculo', 'Permiso para borrar tipos de vehículo'),
(562, 'borrar_archivo-vehiculo', 'Permiso para borrar archivos de vehículo');
