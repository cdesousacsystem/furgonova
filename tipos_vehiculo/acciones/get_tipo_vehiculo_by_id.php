<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_flota');

header('Content-Type: application/json; charset=utf-8');

// Una opción concreta para preseleccionarla en un select2: ?id=N  →  {id, text, precio_dia_base, fianza_base}
$id = (int)($_GET['id'] ?? 0);
$stmt = $conex->prepare("SELECT id_tipo_vehiculo AS id, nombre AS text, precio_dia_base, fianza_base FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
