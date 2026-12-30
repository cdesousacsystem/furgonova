<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_flota');

header('Content-Type: application/json; charset=utf-8');

// Una opción concreta para preseleccionarla en un select2: ?id=N  →  {id, text, intervalo_km, intervalo_meses, es_itv}
$id = (int)($_GET['id'] ?? 0);
$stmt = $conex->prepare("SELECT id_tipo_mantenimiento AS id, nombre AS text, intervalo_km, intervalo_meses, es_itv FROM tipos_mantenimiento WHERE id_tipo_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
