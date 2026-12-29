<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$idTratamiento = isset($_POST['id_tratamiento']) ? (int) $_POST['id_tratamiento'] : 0;

if ($idTratamiento <= 0) {
    echo json_encode(['success' => false, 'message' => 'Tratamiento no valido.']);
    exit;
}

$rutaImagen = __DIR__ . '/../img_tratamientos/' . $idTratamiento . '.jpg';

if (!file_exists($rutaImagen)) {
    echo json_encode(['success' => true, 'message' => 'El tratamiento no tiene foto.']);
    exit;
}

if (!unlink($rutaImagen)) {
    echo json_encode(['success' => false, 'message' => 'No se ha podido borrar la foto.']);
    exit;
}

echo json_encode(['success' => true]);
?>
