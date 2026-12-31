<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/presupuestos_alquiler.php";
requerirPermiso('crear_presupuesto');

// Formulario de alta. Valores iniciales opcionales: codigo_cliente, id_tipo_vehiculo, id_vehiculo,
// fecha_recogida, fecha_devolucion. La tarifa del tipo (o del vehículo) la pone presupuestos.js.
$recogida = fechaHoraONull($_POST['fecha_recogida'] ?? '') ?? date('Y-m-d 09:00:00', strtotime('+1 day'));
$devolucion = fechaHoraONull($_POST['fecha_devolucion'] ?? '');
if ($devolucion === null || $devolucion <= $recogida) {
    $devolucion = date('Y-m-d H:i:00', strtotime("$recogida +1 day"));
}
$p = [
    'id_presupuesto' => 0, 'estado' => 'pendiente', 'fecha' => date('Y-m-d'),
    'fecha_validez' => date('Y-m-d', strtotime('+' . DIAS_VALIDEZ_PRESUPUESTO . ' days')),
    'codigo_cliente' => (int)($_POST['codigo_cliente'] ?? 0), 'id_tipo_vehiculo' => (int)($_POST['id_tipo_vehiculo'] ?? 0) ?: null,
    'id_vehiculo' => (int)($_POST['id_vehiculo'] ?? 0) ?: null, 'id_reserva' => null,
    'fecha_recogida' => $recogida, 'fecha_devolucion' => $devolucion, 'dias' => diasAlquiler($recogida, $devolucion),
    'lugar_recogida' => '', 'lugar_devolucion' => '', 'fianza' => null,
    'km_dia_incluidos' => null, 'precio_km_extra' => null, 'precio_litro_combustible' => null, 'deposito_litros' => null,
    'observaciones' => '', 'observaciones_internas' => '',
];
// Siempre hay una línea de alquiler (precio por día × días).
$lineas = [[
    'tipo' => 'alquiler', 'id_extra' => null, 'descripcion' => 'Alquiler de vehículo', 'comentario' => '',
    'por_dia' => 1, 'unidades' => 1, 'precio' => 0, 'descuento' => 0, 'tipo_iva' => IVA_PRESUPUESTO_DEFECTO,
]];
$esAlta = true;
$idFormulario = 'form_crear_presupuesto';
$editable = true;
include __DIR__ . '/form_presupuesto.php';
