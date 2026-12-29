<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

// Carpetas que tiene cada cliente la primera vez que se abre su documentación.
documentacionResponderListado('clientes', $_POST['id_cliente'] ?? 0, $_POST['url'] ?? '',
    comprobarPermiso('borrar_archivo-cliente'), ['DNI', 'CARNET', 'CONTRATOS']);
