-- =====================================================================
-- FURGONOVA · 14_calendarios.sql
-- Calendario de tareas (Inicio) y calendario de la flota (Flota):
-- permisos de sus submenús.
-- Se puede ejecutar más de una vez.
-- =====================================================================

SET NAMES utf8;

INSERT IGNORE INTO `permisos` (`id`, `nombre`, `descripcion`) VALUES
(101, 'ver_submenu_inicio_calendario-de-tareas', 'Permiso para ver el submenu Calendario de tareas en Inicio'),
(144, 'ver_submenu_flota_calendario-de-flota', 'Permiso para ver el submenu Calendario de la flota en Flota');
