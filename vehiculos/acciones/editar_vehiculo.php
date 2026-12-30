<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('editar_vehiculo');

header('Content-Type: application/json; charset=utf-8');

$idVehiculo = (int)($_POST['id_vehiculo'] ?? 0);
[$campos, $error] = vehiculoLeerFormulario($_POST);
if ($error === null && ($idVehiculo <= 0 || !$campos)) {
    $error = 'No hay datos que guardar.';
}
if ($error === null && array_key_exists('id_tipo_vehiculo', $campos) && !tipoVehiculoExiste($conex, $campos['id_tipo_vehiculo'])) {
    $error = 'El tipo de vehículo no existe.';
}
$error = $error ?? vehiculoDuplicado($conex, $campos, $idVehiculo);
// No se da de baja un vehículo con reservas en vigor (pendientes, confirmadas o entregadas).
if ($error === null && ($campos['estado'] ?? null) === 'baja') {
    $stmt = $conex->prepare("SELECT COUNT(*) FROM reservas WHERE id_vehiculo = ? AND estado IN ('pendiente', 'confirmada', 'entregada')");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $enVigor = (int)$stmt->get_result()->fetch_row()[0];
    if ($enVigor > 0) {
        $error = "Tiene $enVigor reserva(s) en vigor: cancélelas o páselas a otro vehículo antes de darlo de baja.";
    }
}
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}

$asignaciones = implode(', ', array_map(fn($columna) => "`$columna` = ?", array_keys($campos)));
try {
    $stmt = $conex->prepare("UPDATE vehiculos SET $asignaciones WHERE id_vehiculo = ?");
    bindTodoTexto($stmt, array_merge(array_values($campos), [$idVehiculo]));
    $stmt->execute();
    echo json_encode(['success' => true]);
} catch (mysqli_sql_exception $e) {
    error_log('editar_vehiculo: ' . $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al guardar el vehículo.']);
}
