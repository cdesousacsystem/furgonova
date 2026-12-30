<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('crear_tipo-vehiculo');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = tipoVehiculoLeerFormulario($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$stmt = $conex->prepare("INSERT INTO tipos_vehiculo (nombre, descripcion, precio_dia_base, fianza_base) VALUES (?, ?, ?, ?)");
$stmt->bind_param('ssdd', $c['nombre'], $c['descripcion'], $c['precio_dia_base'], $c['fianza_base']);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de vehículo creado correctamente.', 'ultimoId' => (int)$conex->insert_id]);
