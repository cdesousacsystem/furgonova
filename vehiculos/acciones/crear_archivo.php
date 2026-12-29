<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('crear_archivo');

documentacionResponderSubirArchivo('vehiculos', $_POST['id_vehiculo'] ?? 0, $_POST['url'] ?? '', $_FILES['nuevo_archivo'] ?? null);
