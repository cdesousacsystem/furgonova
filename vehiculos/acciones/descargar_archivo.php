<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_flota_vehiculos');

// vehiculos/documentacion no es accesible directamente (.htaccess): se descarga por aquí, con sesión.
documentacionResponderDescarga('vehiculos', $_GET['id_vehiculo'] ?? 0, $_GET['url'] ?? '');
