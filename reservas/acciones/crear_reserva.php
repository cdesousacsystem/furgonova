<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirPermiso('crear_reserva');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = reservaLeerFormulario($_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}
// Una reserva nueva empieza pendiente o, si ya está hablada con el cliente, confirmada.
$estado = ($_POST['estado'] ?? '') === 'confirmada' ? 'confirmada' : 'pendiente';
[$c, $error, $conflictos] = reservaComprobarGuardado($conex, $c, $estado, true, true);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error] + ($conflictos ? ['conflictos' => $conflictos] : []));
    exit;
}
[$pedidos, $error] = reservaLeerExtrasFormulario($_POST);
[$extras, $error] = $error === null ? reservaPrepararExtras($conex, 0, $pedidos ?? []) : [[], $error];
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$columnas = COLUMNAS_FORMULARIO_RESERVA;
$valores = array_map(fn($col) => $c[$col], $columnas);
array_push($columnas, 'estado', 'id_usuario_creador');
array_push($valores, $estado, (int)$_SESSION['login_id']);
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("INSERT INTO reservas (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
    bindTodoTexto($stmt, $valores);
    $stmt->execute();
    $id = (int)$conex->insert_id;
    $totalExtras = reservaGuardarExtras($conex, $id, $extras, $c['dias']);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('crear_reserva: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar la reserva.']);
    exit;
}

echo json_encode([
    'success' => true, 'message' => 'Reserva creada correctamente.',
    'id_reserva' => $id, 'dias' => $c['dias'], 'total' => $c['total'], 'total_extras' => $totalExtras,
    'precio_dia' => $c['precio_dia'], 'fianza' => $c['fianza'],
]);
