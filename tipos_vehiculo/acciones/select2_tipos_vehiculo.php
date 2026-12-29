<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_flota');

header('Content-Type: application/json; charset=utf-8');

// select2 remoto: ?q=texto  |  ?id=N para recuperar una opción ya guardada
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conex->prepare("SELECT id_tipo_vehiculo AS id, nombre AS text FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
    exit;
}
$patron = '%' . trim((string)($_GET['q'] ?? '')) . '%';
$stmt = $conex->prepare("SELECT id_tipo_vehiculo AS id, nombre AS text FROM tipos_vehiculo WHERE nombre LIKE ? ORDER BY nombre LIMIT 50");
$stmt->bind_param('s', $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
