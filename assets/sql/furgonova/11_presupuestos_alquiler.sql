-- =====================================================================
-- FURGONOVA · 11_presupuestos_alquiler.sql
-- Fase 5d: presupuestos de alquiler.
--   - `presupuestos_alquiler`: cliente, tipo de vehículo (y vehículo, si
--     ya se sabe), fechas, lugares, fianza y condiciones de km y
--     combustible. Al aceptarlo se crea la reserva (id_reserva).
--   - `presupuestos_alquiler_lineas`: alquiler, extras y líneas libres,
--     con unidades, precio, descuento e IVA.
--   - `reservas_cargos`: otros cargos de una reserva que no son el
--     alquiler ni los extras (las líneas libres del presupuesto; en la
--     Fase 5b, también los cargos de la devolución), y su total en
--     `reservas.total_cargos`.
--   - Permisos del submenú Presupuestos de Reservas.
-- Las tablas `presupuestos` y `presupuestos_det` de la clínica no se tocan:
-- aún las consulta código heredado y se quitarán en la Fase 5e.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

-- numero: correlativo por ejercicio (año de la fecha). Se muestra como P2027-0001.
-- estado: pendiente | aceptado | rechazado. Uno pendiente con fecha_validez pasada se muestra caducado.
-- id_tipo_vehiculo / id_vehiculo: al menos uno. Con solo el tipo, el vehículo se elige al aceptar.
-- dias: los de las fechas (24 h o fracción, con los minutos de cortesía de las reservas).
-- km_dia_incluidos ... deposito_litros: como en `reservas` (se copian a la reserva al aceptar).
-- base / cuota_iva / total: suma de las líneas (se recalculan al guardar).
-- id_reserva: la reserva que se creó al aceptarlo.
CREATE TABLE IF NOT EXISTS `presupuestos_alquiler` (
  `id_presupuesto` int(11) NOT NULL AUTO_INCREMENT,
  `ejercicio` smallint(5) unsigned NOT NULL,
  `numero` int(10) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `fecha_validez` date DEFAULT NULL,
  `estado` varchar(12) NOT NULL DEFAULT 'pendiente',
  `codigo_cliente` int(10) NOT NULL,
  `id_tipo_vehiculo` int(11) DEFAULT NULL,
  `id_vehiculo` int(11) DEFAULT NULL,
  `fecha_recogida` datetime NOT NULL,
  `fecha_devolucion` datetime NOT NULL,
  `dias` smallint(5) unsigned NOT NULL DEFAULT 1,
  `lugar_recogida` varchar(150) NOT NULL DEFAULT '',
  `lugar_devolucion` varchar(150) NOT NULL DEFAULT '',
  `fianza` decimal(10,2) NOT NULL DEFAULT 0.00,
  `km_dia_incluidos` int(10) unsigned DEFAULT NULL,
  `precio_km_extra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_litro_combustible` decimal(10,3) NOT NULL DEFAULT 0.000,
  `deposito_litros` smallint(5) unsigned DEFAULT NULL,
  `observaciones` text,
  `observaciones_internas` text,
  `base` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cuota_iva` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `id_reserva` int(11) DEFAULT NULL,
  `fecha_aceptacion` datetime DEFAULT NULL,
  `id_usuario_creador` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_presupuesto`),
  UNIQUE KEY `uk_presupuestos_alquiler_numero` (`ejercicio`, `numero`),
  KEY `idx_presupuestos_alquiler_cliente` (`codigo_cliente`),
  KEY `idx_presupuestos_alquiler_estado` (`estado`, `fecha`),
  KEY `idx_presupuestos_alquiler_tipo` (`id_tipo_vehiculo`),
  KEY `idx_presupuestos_alquiler_vehiculo` (`id_vehiculo`),
  KEY `idx_presupuestos_alquiler_reserva` (`id_reserva`),
  CONSTRAINT `fk_presupuestos_alquiler_cliente` FOREIGN KEY (`codigo_cliente`)
    REFERENCES `clientes` (`codigo_cliente`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_presupuestos_alquiler_tipo` FOREIGN KEY (`id_tipo_vehiculo`)
    REFERENCES `tipos_vehiculo` (`id_tipo_vehiculo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_presupuestos_alquiler_vehiculo` FOREIGN KEY (`id_vehiculo`)
    REFERENCES `vehiculos` (`id_vehiculo`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_presupuestos_alquiler_reserva` FOREIGN KEY (`id_reserva`)
    REFERENCES `reservas` (`id_reserva`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- tipo: alquiler (una por presupuesto: precio por día) | extra (del catálogo) | libre
-- por_dia = 1: base = precio × unidades × días del presupuesto; si no, precio × unidades.
-- base = lo anterior con el descuento (%) aplicado; cuota = base × tipo_iva / 100.
CREATE TABLE IF NOT EXISTS `presupuestos_alquiler_lineas` (
  `id_linea` int(11) NOT NULL AUTO_INCREMENT,
  `id_presupuesto` int(11) NOT NULL,
  `orden` smallint(5) unsigned NOT NULL DEFAULT 1,
  `tipo` varchar(10) NOT NULL DEFAULT 'libre',
  `id_extra` int(11) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL DEFAULT '',
  `comentario` varchar(255) NOT NULL DEFAULT '',
  `por_dia` tinyint(1) NOT NULL DEFAULT 0,
  `unidades` decimal(10,2) NOT NULL DEFAULT 1.00,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuento` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tipo_iva` decimal(5,2) NOT NULL DEFAULT 21.00,
  `base` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cuota` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_linea`),
  KEY `idx_presupuestos_alquiler_lineas` (`id_presupuesto`, `orden`),
  KEY `idx_presupuestos_alquiler_lineas_extra` (`id_extra`),
  CONSTRAINT `fk_presupuestos_alquiler_lineas_presupuesto` FOREIGN KEY (`id_presupuesto`)
    REFERENCES `presupuestos_alquiler` (`id_presupuesto`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_presupuestos_alquiler_lineas_extra` FOREIGN KEY (`id_extra`)
    REFERENCES `extras_alquiler` (`id_extra`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- origen: presupuesto (líneas libres del presupuesto aceptado) | devolucion (Fase 5b)
-- importe = precio × cantidad (ya con el descuento del presupuesto, si lo había)
CREATE TABLE IF NOT EXISTS `reservas_cargos` (
  `id_cargo` int(11) NOT NULL AUTO_INCREMENT,
  `id_reserva` int(11) NOT NULL,
  `concepto` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `importe` decimal(10,2) NOT NULL DEFAULT 0.00,
  `origen` varchar(12) NOT NULL DEFAULT 'devolucion',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_cargo`),
  KEY `idx_reservas_cargos_reserva` (`id_reserva`),
  CONSTRAINT `fk_reservas_cargos_reserva` FOREIGN KEY (`id_reserva`)
    REFERENCES `reservas` (`id_reserva`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

SET @sql = IF((SELECT COUNT(*) FROM information_schema.columns
               WHERE table_schema = DATABASE() AND table_name = 'reservas' AND column_name = 'total_cargos') = 0,
              'ALTER TABLE `reservas` ADD COLUMN `total_cargos` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `total_extras`', 'DO 0');
PREPARE consulta FROM @sql; EXECUTE consulta; DEALLOCATE PREPARE consulta;

-- ---------------------------------------------------------------------
-- Permisos. Submenú de Reservas (17x). crear_presupuesto (305), editar_presupuesto (405)
-- y borrar_presupuesto (514) ya existen (03_permisos.sql) y se usan para estos presupuestos.
-- Aceptar un presupuesto pide además crear_reserva.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(173, 'ver_submenu_reservas_presupuestos', 'Permiso para ver el submenu Presupuestos en Reservas');
