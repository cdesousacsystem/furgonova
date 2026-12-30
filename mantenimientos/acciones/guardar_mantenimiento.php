<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_mantenimiento'] ?? 0);
requerirPermiso($id > 0 ? 'editar_mantenimiento' : 'crear_mantenimiento');

function responder(bool $ok, string $mensaje, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $ok, 'message' => $mensaje], $extra));
    exit;
}

[$c, $error] = mantenimientoLeerFormulario($_POST);
if ($error !== null) {
    responder(false, $error);
}

// Estado anterior (para saber si deja de estar en curso o cambia de vehículo)
$anterior = null;
if ($id > 0) {
    $stmt = $conex->prepare("SELECT id_vehiculo, estado FROM mantenimientos WHERE id_mantenimiento = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $anterior = $stmt->get_result()->fetch_assoc();
    if (!$anterior) {
        responder(false, 'El mantenimiento no existe.');
    }
}

$stmt = $conex->prepare("SELECT estado FROM vehiculos WHERE id_vehiculo = ?");
$stmt->bind_param('i', $c['id_vehiculo']);
$stmt->execute();
$vehiculo = $stmt->get_result()->fetch_assoc();
if (!$vehiculo) {
    responder(false, 'El vehículo no existe.');
}
if ($vehiculo['estado'] === 'baja' && $c['estado'] !== 'realizado') {
    responder(false, 'El vehículo está dado de baja: solo se pueden registrar mantenimientos ya realizados.');
}

$tipo = tipoMantenimiento($conex, $c['id_tipo_mantenimiento']);
if ($c['id_tipo_mantenimiento'] !== null && $tipo === null) {
    responder(false, 'El tipo de mantenimiento no existe.');
}
if ($c['id_proveedor'] !== null) {
    $stmt = $conex->prepare("SELECT 1 FROM proveedores WHERE id = ?");
    $stmt->bind_param('i', $c['id_proveedor']);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        responder(false, 'El taller elegido no existe.');
    }
}
$c = mantenimientoCompletarProximo($c, $tipo);

$columnas = ['id_vehiculo', 'id_tipo_mantenimiento', 'estado', 'fecha_inicio', 'fecha_fin', 'km', 'descripcion',
             'coste', 'id_proveedor', 'proxima_fecha', 'proximo_km', 'obs'];
$valores = array_map(fn($col) => $c[$col], $columnas);

$conex->begin_transaction();
try {
    if ($id > 0) {
        $stmt = $conex->prepare("UPDATE mantenimientos SET " . implode(', ', array_map(fn($col) => "`$col` = ?", $columnas)) . " WHERE id_mantenimiento = ?");
        bindTodoTexto($stmt, array_merge($valores, [$id]));
    } else {
        $columnas[] = 'id_usuario_creador';
        $valores[] = (int)$_SESSION['login_id'];
        $stmt = $conex->prepare("INSERT INTO mantenimientos (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
        bindTodoTexto($stmt, $valores);
    }
    $stmt->execute();
    $id = $id ?: (int)$conex->insert_id;

    // Efecto en el vehículo (y en el anterior, si se cambió de vehículo)
    $terminoEnCurso = $anterior !== null && $anterior['estado'] === 'en_curso';
    if ($anterior !== null && (int)$anterior['id_vehiculo'] !== $c['id_vehiculo']) {
        vehiculoSincronizarMantenimientos($conex, (int)$anterior['id_vehiculo'], $terminoEnCurso);
    }
    $estadoVehiculo = vehiculoSincronizarMantenimientos($conex, $c['id_vehiculo'], $terminoEnCurso && $c['estado'] !== 'en_curso');
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('guardar_mantenimiento: ' . $e->getMessage());
    responder(false, 'Error al guardar el mantenimiento.');
}

responder(true, $anterior ? 'Mantenimiento guardado correctamente.' : 'Mantenimiento creado correctamente.', [
    'id_mantenimiento' => $id,
    'proxima_fecha' => $c['proxima_fecha'],
    'proximo_km' => $c['proximo_km'],
    'vehiculo' => $estadoVehiculo + ['id_vehiculo' => $c['id_vehiculo']],
]);
