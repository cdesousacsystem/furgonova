-- Furgonova: tablas de la clinica que el codigo heredado aun consulta.
-- Se crean VACIAS para que no fallen las consultas (PHP 8.2 lanza excepcion si falta una tabla).
-- Se eliminan cuando se limpia ese codigo: Fase 1 (clientes) y Fase 5 (facturacion).
SET NAMES utf8;

CREATE TABLE IF NOT EXISTS `citas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(2) NOT NULL,
  `cliente` varchar(50) DEFAULT NULL,
  `id_especialidad` int(11) NOT NULL,
  `id_sub_especialidad` int(11) NOT NULL,
  `id_servicio` int(11) NOT NULL,
  `date` date DEFAULT NULL,
  `hora_inicio` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL,
  `duracion` int(11) NOT NULL,
  `entra_sala_espera` time NOT NULL,
  `entra_consulta` time NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'sin confirmar',
  `motivo_cancelacion` text NOT NULL,
  `id_motivo_cancelacion` int(11) NOT NULL,
  `fecha_cancelacion` datetime NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `fecha_creacion_cita` date NOT NULL,
  `bloqueo` int(1) NOT NULL,
  `color` varchar(255) NOT NULL,
  `cobrar` int(1) NOT NULL DEFAULT '1',
  `observaciones` text NOT NULL,
  `turno` varchar(3) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_citas_turno` (`turno`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `citas_det` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_cita` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `duracion` int(11) NOT NULL,
  `precio` float(12,4) NOT NULL,
  `duracion_total` int(11) NOT NULL,
  `precio_total` float(12,4) NOT NULL,
  `bono` varchar(1) NOT NULL DEFAULT 'n',
  `id_bono` int(11) NOT NULL,
  `volante` varchar(1) NOT NULL DEFAULT 'n',
  `id_volante` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `bonos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `descripcion` text NOT NULL,
  `pvp` float(12,4) NOT NULL,
  `tiempo_caducidad_dias` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `bonos_det` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_bono` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL,
  `sesiones` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `clientes_bonos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_cliente` int(10) NOT NULL,
  `id_bono` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL,
  `sesiones_totales` int(11) NOT NULL,
  `sesiones_gastadas` int(11) NOT NULL,
  `sesiones_restantes` int(11) NOT NULL,
  `compartido_con` varchar(255) NOT NULL,
  `cobrado` varchar(1) NOT NULL DEFAULT 'n',
  `id_cobro` int(11) NOT NULL DEFAULT '0',
  `fecha_asignacion` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `clientes_bonos_detalles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_bono` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `id_cita` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `planes_tratamiento` (
  `id_plan_tratamiento` int(15) NOT NULL AUTO_INCREMENT,
  `origen` varchar(20) NOT NULL,
  `numero_plan_tratamiento` int(20) NOT NULL,
  `fecha` date NOT NULL,
  `codigo_cliente` varchar(10) NOT NULL,
  `nombre_cliente` varchar(225) NOT NULL,
  `cif_cliente` varchar(225) NOT NULL,
  `tel_cliente` varchar(225) NOT NULL,
  `id_centro` int(11) NOT NULL,
  `num_agente` varchar(3) NOT NULL,
  `id_vendedor` int(10) NOT NULL,
  `ejercicio_contable` int(4) NOT NULL,
  `estado` varchar(20) NOT NULL,
  `notas` longtext NOT NULL,
  `id_general` int(5) NOT NULL,
  `iva` float(5,2) NOT NULL,
  `forma_pago` int(11) NOT NULL,
  `total` float(10,2) NOT NULL,
  `vmat` float(12,4) NOT NULL,
  `vmano` float(12,4) NOT NULL,
  `vdto` float(12,4) NOT NULL,
  `viva` float(12,4) NOT NULL,
  `vbase` float(12,4) NOT NULL,
  PRIMARY KEY (`id_plan_tratamiento`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE IF NOT EXISTS `planes_tratamiento_det` (
  `id_plan_tratamiento_det` int(15) NOT NULL AUTO_INCREMENT,
  `id_plan_tratamiento` varchar(15) NOT NULL,
  `id_articulo` int(10) NOT NULL,
  `codigo_articulo` varchar(20) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `coste` float(10,4) NOT NULL,
  `precio_uni` float(10,4) NOT NULL,
  `dto` float(5,2) NOT NULL,
  `importe` float(10,4) NOT NULL,
  `iva` float(8,2) NOT NULL,
  `11` int(11) NOT NULL,
  `12` int(11) NOT NULL,
  `13` int(11) NOT NULL,
  `14` int(11) NOT NULL,
  `15` int(11) NOT NULL,
  `16` int(11) NOT NULL,
  `17` int(11) NOT NULL,
  `18` int(11) NOT NULL,
  `21` int(11) NOT NULL,
  `22` int(11) NOT NULL,
  `23` int(11) NOT NULL,
  `24` int(11) NOT NULL,
  `25` int(11) NOT NULL,
  `26` int(11) NOT NULL,
  `27` int(11) NOT NULL,
  `28` int(11) NOT NULL,
  `31` int(11) NOT NULL,
  `32` int(11) NOT NULL,
  `33` int(11) NOT NULL,
  `34` int(11) NOT NULL,
  `35` int(11) NOT NULL,
  `36` int(11) NOT NULL,
  `37` int(11) NOT NULL,
  `38` int(11) NOT NULL,
  `41` int(11) NOT NULL,
  `42` int(11) NOT NULL,
  `43` int(11) NOT NULL,
  `44` int(11) NOT NULL,
  `45` int(11) NOT NULL,
  `46` int(11) NOT NULL,
  `47` int(11) NOT NULL,
  `48` int(11) NOT NULL,
  `cobrado` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_plan_tratamiento_det`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE IF NOT EXISTS `propuestas_tratamiento` (
  `id_propuesta_tratamiento` int(15) NOT NULL AUTO_INCREMENT,
  `origen` varchar(20) NOT NULL,
  `numero_propuesta_tratamiento` int(20) NOT NULL,
  `fecha` date NOT NULL,
  `codigo_cliente` varchar(10) NOT NULL,
  `nombre_cliente` varchar(225) NOT NULL,
  `cif_cliente` varchar(225) NOT NULL,
  `tel_cliente` varchar(225) NOT NULL,
  `id_centro` int(11) NOT NULL,
  `num_agente` varchar(3) NOT NULL,
  `id_vendedor` int(10) NOT NULL,
  `ejercicio_contable` int(4) NOT NULL,
  `estado` varchar(20) NOT NULL,
  `notas` longtext NOT NULL,
  `id_general` int(5) NOT NULL,
  PRIMARY KEY (`id_propuesta_tratamiento`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE IF NOT EXISTS `propuestas_tratamiento_det` (
  `id_propuesta_tratamiento_det` int(15) NOT NULL AUTO_INCREMENT,
  `id_propuesta_tratamiento` varchar(15) NOT NULL,
  `id_articulo` int(10) NOT NULL,
  `codigo_articulo` varchar(20) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `11` int(11) NOT NULL,
  `12` int(11) NOT NULL,
  `13` int(11) NOT NULL,
  `14` int(11) NOT NULL,
  `15` int(11) NOT NULL,
  `16` int(11) NOT NULL,
  `17` int(11) NOT NULL,
  `18` int(11) NOT NULL,
  `21` int(11) NOT NULL,
  `22` int(11) NOT NULL,
  `23` int(11) NOT NULL,
  `24` int(11) NOT NULL,
  `25` int(11) NOT NULL,
  `26` int(11) NOT NULL,
  `27` int(11) NOT NULL,
  `28` int(11) NOT NULL,
  `31` int(11) NOT NULL,
  `32` int(11) NOT NULL,
  `33` int(11) NOT NULL,
  `34` int(11) NOT NULL,
  `35` int(11) NOT NULL,
  `36` int(11) NOT NULL,
  `37` int(11) NOT NULL,
  `38` int(11) NOT NULL,
  `41` int(11) NOT NULL,
  `42` int(11) NOT NULL,
  `43` int(11) NOT NULL,
  `44` int(11) NOT NULL,
  `45` int(11) NOT NULL,
  `46` int(11) NOT NULL,
  `47` int(11) NOT NULL,
  `48` int(11) NOT NULL,
  PRIMARY KEY (`id_propuesta_tratamiento_det`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;
CREATE TABLE IF NOT EXISTS `cobros_planes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_plan_tratamiento` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `valor` float(10,2) NOT NULL,
  `fecha_prevista` date NOT NULL,
  `fecha_pago` date NOT NULL,
  `documento_generado` int(11) NOT NULL DEFAULT '0',
  `id_cita` int(11) NOT NULL DEFAULT '0',
  `lineas_incluidas` varchar(255) NOT NULL,
  `total_original` float(10,2) NOT NULL,
  `bloquear` int(1) NOT NULL DEFAULT '0',
  `id_especialidad` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `especialidades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `web` tinyint(1) NOT NULL DEFAULT '0',
  `color` varchar(255) NOT NULL,
  `duracion` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `sub_especialidades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_especialidad` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `volantes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero_volante` varchar(255) NOT NULL,
  `id_compania` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `id_especialidad` int(11) NOT NULL,
  `id_tratamiento` int(11) NOT NULL,
  `numero_sesiones` int(11) NOT NULL,
  `sesiones_gastadas` int(11) NOT NULL,
  `sesiones_enviadas` int(11) NOT NULL,
  `facturado` varchar(1) NOT NULL,
  `fecha_caducidad` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `companias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `clientes_volantes_detalles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_volante` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `id_cita` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;


