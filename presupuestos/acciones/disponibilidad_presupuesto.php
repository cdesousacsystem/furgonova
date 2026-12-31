<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('ver_submenu_reservas_presupuestos');

header('Content-Type: application/json; charset=utf-8');

// ¿Hay vehículo para esas fechas? ?id_tipo_vehiculo=N, ?id_vehiculo=N, ?fecha_recogida=, ?fecha_devolucion=
//   → {dias, error, libres: [{id, text, km_actuales}] (del tipo), vehiculo: {disponible, conflictos} (si se indica)}
$idTipo = (int)($_GET['id_tipo_vehiculo'] ?? 0) ?: null;
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0) ?: null;
$recogida = fechaHoraONull($_GET['fecha_recogida'] ?? '');
$devolucion = fechaHoraONull($_GET['fecha_devolucion'] ?? '');
$respuesta = ['dias' => null, 'error' => null, 'libres' => [], 'vehiculo' => null];
if ($recogida === null || $devolucion === null) {
    $respuesta['error'] = 'Indique las fechas de recogida y de devolución.';
} else {
    $respuesta['error'] = reservaValidarFechas($recogida, $devolucion);
}
if ($respuesta['error'] === null) {
    $respuesta['dias'] = diasAlquiler($recogida, $devolucion);
    if ($idTipo) {
        $respuesta['libres'] = vehiculosLibresPresupuesto($conex, $idTipo, $recogida, $devolucion);
    }
    if ($idVehiculo) {
        $conflictos = reservaConflictos($conex, $idVehiculo, $recogida, $devolucion);
        $respuesta['vehiculo'] = ['disponible' => !$conflictos, 'conflictos' => $conflictos];
    }
}
echo json_encode($respuesta);
