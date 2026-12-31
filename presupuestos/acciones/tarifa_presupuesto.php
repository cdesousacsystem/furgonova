<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirAlgunPermiso(['crear_presupuesto', 'editar_presupuesto']);

header('Content-Type: application/json; charset=utf-8');

// Tarifa de partida al elegir el tipo o el vehículo: ?id_tipo_vehiculo=N y/o ?id_vehiculo=N (manda el vehículo).
//   → {precio_dia, fianza, km_dia_incluidos, precio_km_extra, precio_litro_combustible, deposito_litros, id_tipo_vehiculo, tipo}
$idTipo = (int)($_GET['id_tipo_vehiculo'] ?? 0) ?: null;
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0) ?: null;
$tarifa = tarifaPresupuesto($conex, $idTipo, $idVehiculo);
if ($tarifa && $idVehiculo) {
    // El tipo del vehículo, para ponerlo en el formulario.
    $stmt = $conex->prepare("SELECT t.id_tipo_vehiculo, t.nombre FROM vehiculos v JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo WHERE v.id_vehiculo = ?");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $t = $stmt->get_result()->fetch_assoc();
    $tarifa['id_tipo_vehiculo'] = $t['id_tipo_vehiculo'] ?? null;
    $tarifa['tipo'] = $t['nombre'] ?? null;
}
echo json_encode($tarifa ?: new stdClass());
