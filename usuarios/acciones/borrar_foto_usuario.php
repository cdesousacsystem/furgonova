<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$idUsuario = isset($_POST['id_usuario']) ? (int) $_POST['id_usuario'] : 0;

if ($idUsuario <= 0) {
    echo json_encode(['success' => false, 'message' => 'Usuario no valido.']);
    exit;
}

$rutaImagen = __DIR__ . '/../img_usu/' . $idUsuario . '.jpg';

if (!file_exists($rutaImagen)) {
    echo json_encode(['success' => true, 'message' => 'El usuario no tiene foto.']);
    exit;
}

if (!unlink($rutaImagen)) {
    echo json_encode(['success' => false, 'message' => 'No se ha podido borrar la foto.']);
    exit;
}

echo json_encode(['success' => true]);
?>
