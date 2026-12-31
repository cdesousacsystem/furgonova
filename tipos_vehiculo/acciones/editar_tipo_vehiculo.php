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

// Las reservas ya hechas conservan las condiciones que se copiaron al reservar.
$columnas = array_merge(['nombre', 'descripcion', 'precio_dia_base', 'fianza_base'], COLUMNAS_CONDICIONES_ALQUILER);
$stmt = $conex->prepare("UPDATE tipos_vehiculo SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_tipo_vehiculo = ?");
bindTodoTexto($stmt, array_merge(array_map(fn($col) => $c[$col], $columnas), [$id]));
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de vehículo editado correctamente.']);
