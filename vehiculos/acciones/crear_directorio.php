<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('crear_directorio');

documentacionResponderCrearCarpeta('vehiculos', $_POST['id_vehiculo'] ?? 0, $_POST['url'] ?? '', $_POST['nuevo_directorio'] ?? '');
