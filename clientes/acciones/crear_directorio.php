<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('crear_directorio');

header('Content-Type: application/json; charset=utf-8');

$carpetaFicha = documentacionCarpetaFicha('clientes', $_POST['id_cliente'] ?? 0);
$url = documentacionNormalizarRuta($_POST['url'] ?? '');
$nombre = documentacionNombreValido($_POST['nuevo_directorio'] ?? '');

if ($carpetaFicha === null || $url === null) {
    echo json_encode(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    exit;
}
if ($nombre === null) {
    echo json_encode(['success' => false, 'message' => 'Indique un nombre de carpeta válido.', 'url' => $url]);
    exit;
}

$rutaNueva = $carpetaFicha . $url . $nombre;
if (file_exists($rutaNueva)) {
    echo json_encode(['success' => false, 'message' => 'Ya existe una carpeta o archivo con ese nombre.', 'url' => $url]);
} elseif (mkdir($rutaNueva, 0775, true)) {
    echo json_encode(['success' => true, 'message' => 'Carpeta creada correctamente.', 'url' => $url]);
} else {
    echo json_encode(['success' => false, 'message' => 'No se pudo crear la carpeta.', 'url' => $url]);
}
