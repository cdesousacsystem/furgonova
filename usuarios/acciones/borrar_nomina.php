<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "nominas_tabla.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

if (!asegurarTablaNominasUsuarios($conex)) {
    echo json_encode(['success' => false, 'message' => $conex->error]);
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
if (!$id || !$idUsuario) {
    echo json_encode(['success' => false, 'message' => 'Datos no validos.']);
    exit;
}

$stmt = mysqli_prepare($conex, "DELETE FROM nominas_usuarios WHERE id = ? AND id_usuario = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $id, $idUsuario);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo json_encode(['success' => $ok, 'message' => $ok ? 'Liquidacion borrada correctamente.' : $conex->error]);
