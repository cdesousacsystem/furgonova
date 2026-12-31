<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/reservas.php";
requerirPermiso('crear_reserva');

// Formulario de alta de una reserva. Valores iniciales opcionales:
//   codigo_cliente, id_vehiculo, fecha_recogida, fecha_devolucion
//   fijar_cliente=1 / fijar_vehiculo=1   desde la ficha del cliente o del vehículo
$recogida = fechaHoraONull($_POST['fecha_recogida'] ?? '') ?? date('Y-m-d 09:00:00', strtotime('+1 day'));
$devolucion = fechaHoraONull($_POST['fecha_devolucion'] ?? '');
if ($devolucion === null || $devolucion <= $recogida) {
    $devolucion = date('Y-m-d H:i:00', strtotime("$recogida +1 day"));
}
$r = [
    'id_reserva' => 0, 'estado' => 'pendiente', 'codigo_cliente' => (int)($_POST['codigo_cliente'] ?? 0), 'id_conductor' => null,
    'id_vehiculo' => (int)($_POST['id_vehiculo'] ?? 0), 'fecha_recogida' => $recogida, 'fecha_devolucion' => $devolucion,
    'lugar_recogida' => '', 'lugar_devolucion' => '', 'precio_dia' => null, 'dias' => diasAlquiler($recogida, $devolucion),
    'total' => null, 'fianza' => null, 'obs' => '', 'km_salida' => null, 'km_entrada' => null,
    'combustible_salida' => null, 'combustible_entrada' => null, 'fecha_entrega_real' => null, 'fecha_devolucion_real' => null,
    // Las condiciones de km y combustible las rellena reservas.js con las del vehículo elegido.
    'km_dia_incluidos' => null, 'precio_km_extra' => null, 'precio_litro_combustible' => null, 'deposito_litros' => null,
];
$esAlta = true;
$idFormulario = 'form_crear_reserva';
$fijarCliente = !empty($_POST['fijar_cliente']) && $r['codigo_cliente'];
$fijarVehiculo = !empty($_POST['fijar_vehiculo']) && $r['id_vehiculo'];
include __DIR__ . '/form_reserva.php';
