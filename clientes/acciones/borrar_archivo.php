<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_archivo-cliente');

header('Content-Type: application/json; charset=utf-8');

$carpetaFicha = documentacionCarpetaFicha('clientes', $_POST['id_cliente'] ?? 0);
// La ruta puede ser de carpeta ("DNI/") o de archivo ("DNI/dni.pdf").
$ruta = documentacionNormalizarRuta($_POST['url'] ?? '', true);

if ($carpetaFicha === null || $ruta === null) {
    echo json_encode(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    exit;
}

$rutaCompleta = $carpetaFicha . $ruta;
$rutaPadre = documentacionNormalizarRuta(dirname($ruta) === '.' ? '' : dirname($ruta));

if (!file_exists($rutaCompleta)) {
    echo json_encode(['success' => false, 'message' => 'El archivo o la carpeta no existe.', 'url' => $rutaPadre]);
} elseif (is_dir($rutaCompleta)) {
    if (count(array_diff(scandir($rutaCompleta), ['.', '..'])) > 0) {
        echo json_encode(['success' => false, 'message' => 'No se puede eliminar la carpeta porque no está vacía.', 'url' => $rutaPadre]);
    } elseif (rmdir($rutaCompleta)) {
        echo json_encode(['success' => true, 'message' => 'Carpeta eliminada correctamente.', 'url' => $rutaPadre]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al eliminar la carpeta.', 'url' => $rutaPadre]);
    }
} elseif (unlink($rutaCompleta)) {
    echo json_encode(['success' => true, 'message' => 'Archivo eliminado correctamente.', 'url' => $rutaPadre]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el archivo.', 'url' => $rutaPadre]);
}
