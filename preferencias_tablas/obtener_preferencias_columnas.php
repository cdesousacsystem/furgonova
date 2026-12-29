<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');

// Orden y visibilidad de las columnas de un listado que guardó el usuario.
$idUsuario = (int)$_SESSION['login_id'];
$tabla = mb_substr((string)($_GET['tabla'] ?? ''), 0, 50, 'UTF-8');

$stmt = $conex->prepare("SELECT orden_columnas, visibilidad_columnas FROM preferencias_datatable WHERE id_usuario = ? AND tabla = ?");
$stmt->bind_param('is', $idUsuario, $tabla);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();

if ($fila && $fila['orden_columnas'] !== 'null' && $fila['visibilidad_columnas'] !== 'null') {
    echo json_encode(['success' => true, 'orden' => $fila['orden_columnas'], 'visibilidad' => $fila['visibilidad_columnas']]);
} else {
    echo json_encode(['success' => false, 'message' => 'No se encontraron preferencias para el usuario.']);
}
