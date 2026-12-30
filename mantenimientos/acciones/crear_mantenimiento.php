<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirPermiso('crear_mantenimiento');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = mantenimientoPrepararGuardado($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$columnas = COLUMNAS_FORMULARIO_MANTENIMIENTO;
$valores = array_map(fn($col) => $c[$col], $columnas);
$columnas[] = 'id_usuario_creador';
$valores[] = (int)$_SESSION['login_id'];

$conex->begin_transaction();
try {
    $stmt = $conex->prepare("INSERT INTO mantenimientos (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
    bindTodoTexto($stmt, $valores);
    $stmt->execute();
    $id = (int)$conex->insert_id;
    $estadoVehiculo = vehiculoSincronizarMantenimientos($conex, $c['id_vehiculo']);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('crear_mantenimiento: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar el mantenimiento.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Mantenimiento creado correctamente.',
    'id_mantenimiento' => $id,
    'proxima_fecha' => $c['proxima_fecha'],
    'proximo_km' => $c['proximo_km'],
    'vehiculo' => $estadoVehiculo + ['id_vehiculo' => $c['id_vehiculo']],
]);
