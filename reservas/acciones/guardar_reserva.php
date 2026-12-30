<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_reserva'] ?? 0);
requerirPermiso($id > 0 ? 'editar_reserva' : 'crear_reserva');

function responder(bool $ok, string $mensaje, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $mensaje], $extra));
    exit;
}

[$c, $error] = reservaLeerFormulario($_POST);
if ($error !== null) {
    responder(false, $error);
}

// En una reserva ya entregada solo se puede alargar o acortar la devolución prevista;
// en una devuelta o cancelada no se tocan vehículo, cliente ni fechas.
$anterior = null;
if ($id > 0) {
    $anterior = reservaLeer($conex, $id);
    if (!$anterior) {
        responder(false, 'La reserva no existe.');
    }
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
} else {
    $estado = ($_POST['estado'] ?? '') === 'confirmada' ? 'confirmada' : 'pendiente';
}

$stmt = $conex->prepare("SELECT bloquear_ventas FROM clientes WHERE codigo_cliente = ?");
$stmt->bind_param('i', $c['codigo_cliente']);
$stmt->execute();
$clienteFila = $stmt->get_result()->fetch_assoc();
if (!$clienteFila) {
    responder(false, 'El cliente no existe.');
}
// Cliente con las reservas bloqueadas (ficha del cliente, datos financieros): no se le hacen reservas nuevas.
if ($clienteFila['bloquear_ventas'] === 's' && ($anterior === null || $cambiaCliente)) {
    responder(false, 'Este cliente tiene las reservas bloqueadas (ver su ficha).');
}
$vehiculo = vehiculoParaReserva($conex, $c['id_vehiculo']);
if (!$vehiculo) {
    responder(false, 'El vehículo no existe.');
}
if ($vehiculo['estado'] === 'baja' && ($anterior === null || $cambiaVehiculo)) {
    responder(false, 'El vehículo está dado de baja.');
}
if (in_array($estado, ESTADOS_RESERVA_OCUPAN, true)) {
    $error = reservaValidarConductor($conex, $c['id_conductor'], $c['codigo_cliente'], $c['fecha_devolucion']);
    if ($error !== null) {
        responder(false, $error);
    }
    $conflictos = reservaConflictos($conex, $c['id_vehiculo'], $c['fecha_recogida'], $c['fecha_devolucion'], $id);
    if ($conflictos) {
        responder(false, 'El vehículo no está libre en esas fechas: ' . implode('; ', $conflictos), ['conflictos' => $conflictos]);
    }
}
$c = reservaCompletarImportes($c, $vehiculo);

$columnas = ['id_vehiculo', 'codigo_cliente', 'id_conductor', 'fecha_recogida', 'fecha_devolucion', 'lugar_recogida',
             'lugar_devolucion', 'precio_dia', 'dias', 'total', 'fianza', 'obs'];
$valores = array_map(fn($col) => $c[$col], $columnas);

$conex->begin_transaction();
try {
    if ($id > 0) {
        $stmt = $conex->prepare("UPDATE reservas SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_reserva = ?");
        bindTodoTexto($stmt, array_merge($valores, [$id]));
    } else {
        array_push($columnas, 'estado', 'id_usuario_creador');
        array_push($valores, $estado, (int)$_SESSION['login_id']);
        $stmt = $conex->prepare("INSERT INTO reservas (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
        bindTodoTexto($stmt, $valores);
    }
    $stmt->execute();
    $id = $id ?: (int)$conex->insert_id;
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('guardar_reserva: ' . $e->getMessage());
    responder(false, 'Error al guardar la reserva.');
}

responder(true, $anterior ? 'Reserva guardada correctamente.' : 'Reserva creada correctamente.', [
    'id_reserva' => $id, 'dias' => $c['dias'], 'total' => $c['total'], 'precio_dia' => $c['precio_dia'], 'fianza' => $c['fianza'],
]);
