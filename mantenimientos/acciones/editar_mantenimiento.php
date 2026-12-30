<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirPermiso('editar_mantenimiento');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_mantenimiento'] ?? 0);
[$c, $error] = mantenimientoPrepararGuardado($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

// Estado anterior: para saber si deja de estar en curso o cambia de vehículo
$stmt = $conex->prepare("SELECT id_vehiculo, estado FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$anterior = $stmt->get_result()->fetch_assoc();
if (!$anterior) {
    echo json_encode(['success' => false, 'message' => 'El mantenimiento no existe.']);
    exit;
}

$columnas = COLUMNAS_FORMULARIO_MANTENIMIENTO;
$valores = array_map(fn($col) => $c[$col], $columnas);

$conex->begin_transaction();
try {
    $stmt = $conex->prepare("UPDATE mantenimientos SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_mantenimiento = ?");
    bindTodoTexto($stmt, array_merge($valores, [$id]));
    $stmt->execute();

    // Efecto en el vehículo (y en el anterior, si se cambió de vehículo)
    $terminoEnCurso = $anterior['estado'] === 'en_curso';
    if ((int)$anterior['id_vehiculo'] !== $c['id_vehiculo']) {
        vehiculoSincronizarMantenimientos($conex, (int)$anterior['id_vehiculo'], $terminoEnCurso);
    }
    $estadoVehiculo = vehiculoSincronizarMantenimientos($conex, $c['id_vehiculo'], $terminoEnCurso && $c['estado'] !== 'en_curso');
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('editar_mantenimiento: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar el mantenimiento.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Mantenimiento guardado correctamente.',
    'id_mantenimiento' => $id,
    'proxima_fecha' => $c['proxima_fecha'],
    'proximo_km' => $c['proximo_km'],
    'vehiculo' => $estadoVehiculo + ['id_vehiculo' => $c['id_vehiculo']],
]);
