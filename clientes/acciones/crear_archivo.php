<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('crear_archivo');

header('Content-Type: application/json; charset=utf-8');

$carpetaFicha = documentacionCarpetaFicha('clientes', $_POST['id_cliente'] ?? 0);
$url = documentacionNormalizarRuta($_POST['url'] ?? '');

if ($carpetaFicha === null || $url === null) {
    echo json_encode(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    exit;
}
if (!isset($_FILES['nuevo_archivo']) || $_FILES['nuevo_archivo']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No se recibió ningún archivo o hubo un error en la subida.', 'url' => $url]);
    exit;
}

$nombre = documentacionNombreValido($_FILES['nuevo_archivo']['name']);
if ($nombre === null || !documentacionExtensionPermitida($nombre)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tipo de archivo no permitido. Formatos admitidos: ' . implode(', ', DOCUMENTACION_EXTENSIONES) . '.',
        'url' => $url,
    ]);
    exit;
}

$carpetaDestino = $carpetaFicha . $url;
if (!is_dir($carpetaDestino)) {
    mkdir($carpetaDestino, 0775, true);
}
$rutaArchivo = $carpetaDestino . $nombre;

if (file_exists($rutaArchivo)) {
    echo json_encode(['success' => false, 'message' => 'Ya existe un archivo con el mismo nombre.', 'url' => $url]);
} elseif (move_uploaded_file($_FILES['nuevo_archivo']['tmp_name'], $rutaArchivo)) {
    echo json_encode(['success' => true, 'message' => 'Archivo subido correctamente.', 'url' => $url]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al guardar el archivo.', 'url' => $url]);
}
