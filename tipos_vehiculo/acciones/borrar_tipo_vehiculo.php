<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_tipo-vehiculo');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_vehiculo'] ?? 0);

$stmt = $conex->prepare("SELECT COUNT(*) FROM vehiculos WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$enUso = (int)$stmt->get_result()->fetch_row()[0];
if ($enUso > 0) {
    echo json_encode(['success' => false, 'message' => "No se puede borrar: lo usan $enUso vehículo(s), también los dados de baja. Cámbieles antes el tipo."]);
    exit;
}

$stmt = $conex->prepare("DELETE FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->affected_rows === 1
    ? ['success' => true, 'message' => 'Tipo de vehículo borrado correctamente.']
    : ['success' => false, 'message' => 'El tipo de vehículo no existe.']);
