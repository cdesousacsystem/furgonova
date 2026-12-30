<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirAlgunPermiso(['crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// Comprobación en vivo del formulario: ¿está libre el vehículo?, días y tarifa.
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
$recogida = fechaHoraONull($_GET['fecha_recogida'] ?? '');
$devolucion = fechaHoraONull($_GET['fecha_devolucion'] ?? '');
$excluir = (int)($_GET['id_reserva'] ?? 0);

$vehiculo = $idVehiculo ? vehiculoParaReserva($conex, $idVehiculo) : null;
$respuesta = ['disponible' => null, 'conflictos' => [], 'dias' => null, 'error' => null,
              'precio_dia' => $vehiculo ? (float)$vehiculo['precio_dia'] : null, 'fianza' => $vehiculo ? (float)$vehiculo['fianza'] : null];
if ($recogida !== null && $devolucion !== null) {
    $respuesta['error'] = reservaValidarFechas($recogida, $devolucion);
    if ($respuesta['error'] === null) {
        $respuesta['dias'] = diasAlquiler($recogida, $devolucion);
        if ($vehiculo) {
            $respuesta['conflictos'] = reservaConflictos($conex, $idVehiculo, $recogida, $devolucion, $excluir);
            if ($vehiculo['estado'] === 'baja') {
                $respuesta['conflictos'][] = 'El vehículo está dado de baja.';
            }
            $respuesta['disponible'] = !$respuesta['conflictos'];
        }
    }
}
echo json_encode($respuesta);
