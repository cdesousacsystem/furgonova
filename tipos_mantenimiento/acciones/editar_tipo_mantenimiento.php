<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirPermiso('editar_tipo-mantenimiento');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_mantenimiento'] ?? 0);
$stmt = $conex->prepare("SELECT 1 FROM tipos_mantenimiento WHERE id_tipo_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'El tipo de mantenimiento no existe.']);
    exit;
}
[$c, $error] = tipoMantenimientoLeerFormulario($conex, $_POST, $id);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$stmt = $conex->prepare("UPDATE tipos_mantenimiento SET nombre = ?, descripcion = ?, intervalo_km = ?, intervalo_meses = ?, es_itv = ? WHERE id_tipo_mantenimiento = ?");
$stmt->bind_param('ssiiii', $c['nombre'], $c['descripcion'], $c['intervalo_km'], $c['intervalo_meses'], $c['es_itv'], $id);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de mantenimiento editado correctamente.']);
