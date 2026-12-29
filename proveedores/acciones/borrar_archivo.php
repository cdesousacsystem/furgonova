<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
$idProveedor = trim($_POST['id_proveedor']);
$rutaActual = isset($_POST['url']) ? trim($_POST['url']) : '';
$rutaBase = '../documentacion/' . $idProveedor . '/';
$rutaCompleta = $rutaBase . $rutaActual;

if (file_exists($rutaCompleta)) {
    if (is_dir($rutaCompleta)) {
        $archivos = array_diff(scandir($rutaCompleta), array('.', '..'));
        if (count($archivos) == 0) {
            if (rmdir($rutaCompleta)) {
                $rutaPadre = dirname($rutaActual);
                if ($rutaPadre == '.' || $rutaPadre == '' || $rutaPadre == '/') {
                    $rutaPadre = '';
                } else {
                    $rutaPadre .= '/';
                }
                echo json_encode(['success' => true, 'message' => 'Directorio eliminado correctamente.', 'url' => $rutaPadre]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al eliminar el directorio.', 'url' => $rutaActual]);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No se puede eliminar el directorio porque no esta vacio.', 'url' => $rutaActual]);
        }
    } else {
        if (unlink($rutaCompleta)) {
            $rutaPadre = dirname($rutaActual);
            if ($rutaPadre == '.' || $rutaPadre == '' || $rutaPadre == '/') {
                $rutaPadre = '';
            } else {
                $rutaPadre .= '/';
            }
            echo json_encode(['success' => true, 'message' => 'Archivo eliminado correctamente.', 'url' => $rutaPadre]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el archivo.', 'url' => $rutaActual]);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'El archivo o directorio no existe.', 'ruta' => $rutaCompleta, 'url' => $rutaActual]);
}
?>
