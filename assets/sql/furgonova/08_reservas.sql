-- =====================================================================
-- FURGONOVA · 08_reservas.sql
-- Fase 4: reservas de vehículos.
--   - `reservas`: cada alquiler de un vehículo a un cliente (y su
--     conductor), con fechas y lugares de recogida y devolución, precio,
--     fianza y los km y el combustible a la salida y a la vuelta.
--   - Permisos del menú Reservas (cronograma y listado).
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

-- estado: pendiente | confirmada | entregada | devuelta | cancelada
--   entregada pone el vehículo "Alquilada"; devuelta lo deja "Disponible".
-- fecha_recogida / fecha_devolucion: lo reservado (el cronograma las pinta)
-- fecha_entrega_real / fecha_devolucion_real: cuándo se entregó y se devolvió de verdad
-- combustible_*: nivel del depósito en octavos (0 = vacío, 8 = lleno)
-- precio_dia: el del vehículo (o su tipo) al reservar; total = precio_dia × dias salvo ajuste a mano
-- id_motivo_cancelacion: tabla motivos_cancelacion (MyISAM: sin clave foránea)
CREATE TABLE IF NOT EXISTS `reservas` (
  `id_reserva` int(11) NOT NULL AUTO_INCREMENT,
  `id_vehiculo` int(11) NOT NULL,
  `codigo_cliente` int(10) NOT NULL,
  `id_conductor` int(11) DEFAULT NULL,
  `estado` varchar(12) NOT NULL DEFAULT 'pendiente',
  `fecha_recogida` datetime NOT NULL,
  `fecha_devolucion` datetime NOT NULL,
  `lugar_recogida` varchar(150) NOT NULL DEFAULT '',
  `lugar_devolucion` varchar(150) NOT NULL DEFAULT '',
  `fecha_entrega_real` datetime DEFAULT NULL,
  `fecha_devolucion_real` datetime DEFAULT NULL,
  `km_salida` int(10) unsigned DEFAULT NULL,
  `km_entrada` int(10) unsigned DEFAULT NULL,
  `combustible_salida` tinyint(3) unsigned DEFAULT NULL,
  `combustible_entrada` tinyint(3) unsigned DEFAULT NULL,
  `precio_dia` decimal(10,2) NOT NULL DEFAULT 0.00,
  `dias` smallint(5) unsigned NOT NULL DEFAULT 1,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `fianza` decimal(10,2) NOT NULL DEFAULT 0.00,
  `id_motivo_cancelacion` int(11) DEFAULT NULL,
  `obs` text,
  `id_usuario_creador` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reserva`),
  KEY `idx_reservas_vehiculo_fechas` (`id_vehiculo`, `fecha_recogida`, `fecha_devolucion`),
  KEY `idx_reservas_cliente` (`codigo_cliente`),
  KEY `idx_reservas_conductor` (`id_conductor`),
  KEY `idx_reservas_estado` (`estado`),
  CONSTRAINT `fk_reservas_vehiculo` FOREIGN KEY (`id_vehiculo`)
    REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservas_cliente` FOREIGN KEY (`codigo_cliente`)
    REFERENCES `clientes` (`codigo_cliente`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reservas_conductor` FOREIGN KEY (`id_conductor`)
    REFERENCES `clientes_conductores` (`id_conductor`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- ---------------------------------------------------------------------
-- Permisos. Menú: ver_reservas (12) y sus submenús (17x).
-- crear 370, editar 470 (también cambiar de estado), borrar 570.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(12, 'ver_reservas', 'Permiso para visualizar el menu de Reservas'),
(170, 'ver_submenu_reservas_cronograma', 'Permiso para ver el cronograma de reservas'),
(171, 'ver_submenu_reservas_listado', 'Permiso para ver el listado de reservas'),
(370, 'crear_reserva', 'Permiso para crear reservas'),
(470, 'editar_reserva', 'Permiso para editar reservas y cambiar su estado'),
(570, 'borrar_reserva', 'Permiso para borrar reservas pendientes o canceladas');
