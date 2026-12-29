<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_archivo-vehiculo');

documentacionResponderBorrar('vehiculos', $_POST['id_vehiculo'] ?? 0, $_POST['url'] ?? '');
