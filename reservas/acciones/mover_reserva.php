<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirPermiso('editar_reserva');

header('Content-Type: application/json; charset=utf-8');

// Arrastrar o estirar una reserva en el cronograma: otro vehículo y/o otras fechas.
// Si el total era el calculado (precio × días), se recalcula con los días nuevos.
$id = (int)($_POST['id_reserva'] ?? 0);
$idVehiculo = (int)($_POST['id_vehiculo'] ?? 0);
$recogida = fechaHoraONull($_POST['fecha_recogida'] ?? '');
$devolucion = fechaHoraONull($_POST['fecha_devolucion'] ?? '');

$r = reservaLeer($conex, $id);
if (!$r) {
    echo json_encode(['success' => false, 'message' => 'La reserva no existe.']);
    exit;
}
$error = null;
if (!in_array($r['estado'], ESTADOS_RESERVA_MOVIBLES, true)) {
    $error = 'Solo se pueden mover las reservas pendientes o confirmadas.';
} elseif ($recogida === null || $devolucion === null) {
    $error = 'Fechas no válidas.';
} else {
    $error = reservaValidarFechas($recogida, $devolucion);
}
$vehiculo = $error === null ? vehiculoParaReserva($conex, $idVehiculo) : null;
if ($error === null && (!$vehiculo || $vehiculo['estado'] === 'baja')) {
    $error = 'El vehículo no existe o está dado de baja.';
}
$error = $error ?? reservaValidarConductor($conex, $r['id_conductor'] !== null ? (int)$r['id_conductor'] : null, (int)$r['codigo_cliente'], $devolucion);
if ($error === null) {
    $conflictos = reservaConflictos($conex, $idVehiculo, $recogida, $devolucion, $id);
    if ($conflictos) {
        $error = 'El vehículo no está libre: ' . implode('; ', $conflictos);
    }
}
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$dias = diasAlquiler($recogida, $devolucion);
$totalCalculado = abs((float)$r['total'] - round((float)$r['precio_dia'] * (int)$r['dias'], 2)) < 0.005;
$total = $totalCalculado ? round((float)$r['precio_dia'] * $dias, 2) : (float)$r['total'];
// Las condiciones de km y combustible acordadas se conservan aunque cambie el vehículo (como el precio).
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("UPDATE reservas SET id_vehiculo = ?, fecha_recogida = ?, fecha_devolucion = ?, dias = ?, total = ? WHERE id_reserva = ?");
    $stmt->bind_param('issidi', $idVehiculo, $recogida, $devolucion, $dias, $total, $id);
    $stmt->execute();
    $totalExtras = reservaRecalcularExtras($conex, $id, $dias);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('mover_reserva: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al mover la reserva.']);
    exit;
}
echo json_encode(['success' => true, 'message' => 'Reserva movida.', 'dias' => $dias, 'total' => $total,
                  'total_extras' => $totalExtras, 'total_cargos' => (float)$r['total_cargos'], 'total_recalculado' => $totalCalculado]);
