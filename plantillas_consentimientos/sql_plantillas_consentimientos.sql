CREATE TABLE IF NOT EXISTS `tipos_consentimiento` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_especialidad` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `nombre_html` varchar(255) NOT NULL DEFAULT '',
  `nombre_paciente` tinyint(1) NOT NULL DEFAULT 0,
  `cif` tinyint(1) NOT NULL DEFAULT 0,
  `firma` tinyint(1) NOT NULL DEFAULT 0,
  `fecha_actual` tinyint(1) NOT NULL DEFAULT 0,
  `nombre_tecnico` tinyint(1) NOT NULL DEFAULT 0,
  `lopd` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_tipos_consentimiento_especialidad` (`id_especialidad`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

ALTER TABLE `tipos_consentimiento`
  ADD COLUMN IF NOT EXISTS `id_especialidad` int(11) NOT NULL DEFAULT 0 AFTER `id`,
  ADD COLUMN IF NOT EXISTS `nombre` varchar(150) NOT NULL DEFAULT '' AFTER `id_especialidad`,
  ADD COLUMN IF NOT EXISTS `nombre_html` varchar(255) NOT NULL DEFAULT '' AFTER `nombre`,
  ADD COLUMN IF NOT EXISTS `nombre_paciente` tinyint(1) NOT NULL DEFAULT 0 AFTER `nombre_html`,
  ADD COLUMN IF NOT EXISTS `cif` tinyint(1) NOT NULL DEFAULT 0 AFTER `nombre_paciente`,
  ADD COLUMN IF NOT EXISTS `firma` tinyint(1) NOT NULL DEFAULT 0 AFTER `cif`,
  ADD COLUMN IF NOT EXISTS `fecha_actual` tinyint(1) NOT NULL DEFAULT 0 AFTER `firma`,
  ADD COLUMN IF NOT EXISTS `nombre_tecnico` tinyint(1) NOT NULL DEFAULT 0 AFTER `fecha_actual`,
  ADD COLUMN IF NOT EXISTS `lopd` tinyint(1) NOT NULL DEFAULT 0 AFTER `nombre_tecnico`;

ALTER TABLE `tipos_consentimiento`
  ADD INDEX IF NOT EXISTS `idx_tipos_consentimiento_especialidad` (`id_especialidad`);
