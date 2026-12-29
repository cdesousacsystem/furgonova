<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_flota_vehiculos');

// Carpetas que tiene cada vehículo la primera vez que se abre su documentación.
documentacionResponderListado('vehiculos', $_POST['id_vehiculo'] ?? 0, $_POST['url'] ?? '',
    comprobarPermiso('borrar_archivo-vehiculo'), ['FICHA TECNICA', 'PERMISO CIRCULACION', 'SEGURO', 'ITV', 'FOTOS']);
