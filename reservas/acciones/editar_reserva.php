<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirPermiso('editar_reserva');

header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensaje, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $mensaje], $extra));
    exit;
}

$id = (int)($_POST['id_reserva'] ?? 0);
[$c, $error] = reservaLeerFormulario($_POST);
if ($error !== null) {
    responder(false, $error);
}
$anterior = reservaLeer($conex, $id);
if (!$anterior) {
    responder(false, 'La reserva no existe.');
}

// En una reserva ya entregada solo se puede alargar o acortar la devolución prevista;
// en una devuelta o cancelada no se tocan vehículo, cliente ni fechas.
// El estado no se cambia aquí, sino con cambiar_estado_reserva.php.
$estado = $anterior['estado'];
$cambiaVehiculo = (int)$anterior['id_vehiculo'] !== $c['id_vehiculo'];
$cambiaCliente = (int)$anterior['codigo_cliente'] !== $c['codigo_cliente'];
$cambiaRecogida = $anterior['fecha_recogida'] !== $c['fecha_recogida'];
$cambiaDevolucion = $anterior['fecha_devolucion'] !== $c['fecha_devolucion'];
if ($estado === 'entregada' && ($cambiaVehiculo || $cambiaCliente || $cambiaRecogida)) {
    responder(false, 'La reserva ya está entregada: solo se puede cambiar la devolución prevista.');
}
if (in_array($estado, ['devuelta', 'cancelada'], true) && ($cambiaVehiculo || $cambiaCliente || $cambiaRecogida || $cambiaDevolucion)) {
    responder(false, 'La reserva está ' . mb_strtolower(ESTADOS_RESERVA[$estado][0]) . ': no se pueden cambiar el vehículo, el cliente ni las fechas.');
}
if ($estado === 'entregada' && $c['id_conductor'] === null) {
    responder(false, 'Una reserva entregada debe tener conductor.');
}

[$c, $error, $conflictos] = reservaComprobarGuardado($conex, $c, $estado, $cambiaCliente, $cambiaVehiculo, $id);
if ($error !== null) {
    responder(false, $error, $conflictos ? ['conflictos' => $conflictos] : []);
}

$columnas = COLUMNAS_FORMULARIO_RESERVA;
$valores = array_map(fn($col) => $c[$col], $columnas);
try {
    $stmt = $conex->prepare("UPDATE reservas SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_reserva = ?");
    bindTodoTexto($stmt, array_merge($valores, [$id]));
    $stmt->execute();
} catch (mysqli_sql_exception $e) {
    error_log('editar_reserva: ' . $e->getMessage());
    responder(false, 'Error al guardar la reserva.');
}

responder(true, 'Reserva guardada correctamente.', [
    'id_reserva' => $id, 'dias' => $c['dias'], 'total' => $c['total'], 'precio_dia' => $c['precio_dia'], 'fianza' => $c['fianza'],
]);
