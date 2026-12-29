<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('crear_vehiculo');

header('Content-Type: application/json; charset=utf-8');

[$campos, $error] = vehiculoLeerFormulario($_POST);
if ($error === null && (($campos['matricula'] ?? '') === '' || ($campos['marca'] ?? '') === '' || ($campos['modelo'] ?? '') === '')) {
    $error = 'La matrícula, la marca y el modelo son obligatorios.';
}
if ($error === null && !tipoVehiculoExiste($conex, $campos['id_tipo_vehiculo'] ?? null)) {
    $error = 'El tipo de vehículo no existe.';
}
$error = $error ?? vehiculoDuplicado($conex, $campos);
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}

$columnas = '`' . implode('`, `', array_keys($campos)) . '`';
$marcas = implode(', ', array_fill(0, count($campos), '?'));
try {
    $stmt = $conex->prepare("INSERT INTO vehiculos ($columnas) VALUES ($marcas)");
    bindTodoTexto($stmt, $campos);
    $stmt->execute();
    echo json_encode(['success' => true, 'id_vehiculo' => (int)$conex->insert_id]);
} catch (mysqli_sql_exception $e) {
    error_log('crear_vehiculo: ' . $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al dar de alta el vehículo.']);
}
