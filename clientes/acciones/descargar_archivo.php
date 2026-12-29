<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

// La carpeta clientes/documentacion no es accesible directamente (.htaccess):
// los documentos (DNI, carnés, contratos) solo se descargan por aquí, con sesión.
$carpetaFicha = documentacionCarpetaFicha('clientes', $_GET['id_cliente'] ?? 0);
$ruta = documentacionNormalizarRuta($_GET['url'] ?? '', true);

if ($carpetaFicha === null || $ruta === null || !is_file($carpetaFicha . $ruta)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Documento no encontrado.';
    exit;
}

documentacionEnviarArchivo($carpetaFicha . $ruta);
