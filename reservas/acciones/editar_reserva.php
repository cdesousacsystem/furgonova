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

// En una reserva devuelta o cancelada tampoco cambian los extras ni las condiciones de km y
// combustible (con ellas se calcula lo que se cobra al devolver). Si el formulario no trae
// alguna condición, se conserva la de la reserva (no la del vehículo).
$cerrada = in_array($estado, ESTADOS_RESERVA_CERRADOS, true);
foreach (COLUMNAS_CONDICIONES_ALQUILER as $col) {
    if ($cerrada || !array_key_exists($col, $c)) {
        $c[$col] = $anterior[$col];
    }
}

[$c, $error, $conflictos] = reservaComprobarGuardado($conex, $c, $estado, $cambiaCliente, $cambiaVehiculo, $id);
if ($error !== null) {
    responder(false, $error, $conflictos ? ['conflictos' => $conflictos] : []);
}
$extras = null;
if (!$cerrada) {
    [$pedidos, $error] = reservaLeerExtrasFormulario($_POST);
    if ($error === null && $pedidos !== null) {
        [$extras, $error] = reservaPrepararExtras($conex, $id, $pedidos);
    }
    if ($error !== null) {
        responder(false, $error);
    }
}

$columnas = COLUMNAS_FORMULARIO_RESERVA;
$valores = array_map(fn($col) => $c[$col], $columnas);
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("UPDATE reservas SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_reserva = ?");
    bindTodoTexto($stmt, array_merge($valores, [$id]));
    $stmt->execute();
    // Sin extras en el formulario (null) se conservan, pero los que van por día siguen los días nuevos.
    $totalExtras = $extras !== null
        ? reservaGuardarExtras($conex, $id, $extras, $c['dias'])
        : reservaRecalcularExtras($conex, $id, $c['dias']);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('editar_reserva: ' . $e->getMessage());
    responder(false, 'Error al guardar la reserva.');
}

responder(true, 'Reserva guardada correctamente.', [
    'id_reserva' => $id, 'dias' => $c['dias'], 'total' => $c['total'], 'total_extras' => $totalExtras,
    'precio_dia' => $c['precio_dia'], 'fianza' => $c['fianza'],
]);
