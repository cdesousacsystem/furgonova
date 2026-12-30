<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_flota');

header('Content-Type: application/json; charset=utf-8');

// select2 remoto: ?q=texto (para preseleccionar una opción, get_tipo_mantenimiento_by_id.php)
$patron = '%' . trim((string)($_GET['q'] ?? '')) . '%';
$stmt = $conex->prepare("SELECT id_tipo_mantenimiento AS id, nombre AS text FROM tipos_mantenimiento WHERE nombre LIKE ? ORDER BY nombre LIMIT 50");
$stmt->bind_param('s', $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
