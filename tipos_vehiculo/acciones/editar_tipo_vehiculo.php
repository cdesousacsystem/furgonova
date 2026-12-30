<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('editar_tipo-vehiculo');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_vehiculo'] ?? 0);
$stmt = $conex->prepare("SELECT 1 FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'El tipo de vehículo no existe.']);
    exit;
}
[$c, $error] = tipoVehiculoLeerFormulario($conex, $_POST, $id);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$stmt = $conex->prepare("UPDATE tipos_vehiculo SET nombre = ?, descripcion = ?, precio_dia_base = ?, fianza_base = ? WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('ssddi', $c['nombre'], $c['descripcion'], $c['precio_dia_base'], $c['fianza_base'], $id);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de vehículo editado correctamente.']);
