<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

$idCliente = trim($_POST['id_cliente']);
$rutaActual = isset($_POST['url']) ? trim($_POST['url']) : '';
$rutaBase = '../documentacion/' . $idCliente . '/';
$rutaCompleta = $rutaBase . $rutaActual;

if (file_exists($rutaCompleta)) {
    if (is_dir($rutaCompleta)) {
        // Verificar si la carpeta está vacía
        $archivos = array_diff(scandir($rutaCompleta), array('.', '..'));
        if (count($archivos) == 0) {
            if (rmdir($rutaCompleta)) {
                // Si estamos en el raíz, dirname será '.'
                $rutaPadre = dirname($rutaActual);
                if ($rutaPadre == '.' || $rutaPadre == '' || $rutaPadre == '/') {
                    $rutaPadre = '';
                } else {
                    $rutaPadre .= '/';
                }
                echo json_encode(['success' => true, 'message' => 'Directorio eliminado correctamente.', 'url' => $rutaPadre]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error al eliminar el directorio.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'No se puede eliminar el directorio porque no está vacío.']);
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
            echo json_encode(['success' => false, 'message' => 'Error al eliminar el archivo.']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'El archivo o directorio no existe.', 'ruta' => $rutaCompleta]);
}
?>
