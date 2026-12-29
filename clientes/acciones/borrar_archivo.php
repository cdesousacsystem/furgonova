<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_archivo-cliente');

documentacionResponderBorrar('clientes', $_POST['id_cliente'] ?? 0, $_POST['url'] ?? '');
