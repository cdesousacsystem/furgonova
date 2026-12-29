<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

// clientes/documentacion no es accesible directamente (.htaccess): los documentos
// (DNI, carnés, contratos) solo se descargan por aquí, con sesión.
documentacionResponderDescarga('clientes', $_GET['id_cliente'] ?? 0, $_GET['url'] ?? '');
