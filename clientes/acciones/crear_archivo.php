<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('crear_archivo');

documentacionResponderSubirArchivo('clientes', $_POST['id_cliente'] ?? 0, $_POST['url'] ?? '', $_FILES['nuevo_archivo'] ?? null);
