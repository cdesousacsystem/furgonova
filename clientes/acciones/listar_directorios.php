<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

// Carpetas del cliente (DNI, CARNET, CONTRATOS, ALBARANES): CARPETAS_DOCUMENTACION_CLIENTE.
// A los clientes que ya tenían documentación se les añade la de ALBARANES.
clienteDocumentacionPreparar($_POST['id_cliente'] ?? 0);
documentacionResponderListado('clientes', $_POST['id_cliente'] ?? 0, $_POST['url'] ?? '',
    comprobarPermiso('borrar_archivo-cliente'), CARPETAS_DOCUMENTACION_CLIENTE);
