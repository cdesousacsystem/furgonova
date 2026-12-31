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

// Desde el alta de una reserva (botón "Hacer presupuesto"): llega su formulario y se copian
// el precio por día, la fianza, las condiciones, los lugares, los extras y las observaciones.
if (!empty($_POST['desde_reserva'])) {
    $p['lugar_recogida'] = mb_substr(trim((string)($_POST['lugar_recogida'] ?? '')), 0, 150, 'UTF-8');
    $p['lugar_devolucion'] = mb_substr(trim((string)($_POST['lugar_devolucion'] ?? '')), 0, 150, 'UTF-8');
    $p['fianza'] = max(0.0, numeroDecimalONull($_POST['fianza'] ?? '') ?? 0.0);
    $p['observaciones'] = trim((string)($_POST['obs'] ?? ''));
    [$condiciones, $errorCondiciones] = condicionesAlquilerLeer($_POST);
    if ($errorCondiciones === null) {
        $p = array_merge($p, $condiciones);
    }
    $vehiculoReserva = $p['id_vehiculo'] ? vehiculoParaReserva($conex, (int)$p['id_vehiculo']) : null;
    if ($vehiculoReserva) {
        $stmt = $conex->prepare("SELECT id_tipo_vehiculo FROM vehiculos WHERE id_vehiculo = ?");
        $stmt->bind_param('i', $p['id_vehiculo']);
        $stmt->execute();
        $p['id_tipo_vehiculo'] = ((int)($stmt->get_result()->fetch_row()[0] ?? 0)) ?: $p['id_tipo_vehiculo'];
        $lineas[0]['descripcion'] = "Alquiler · {$vehiculoReserva['matricula']} · {$vehiculoReserva['marca']} {$vehiculoReserva['modelo']}";
    }
    $lineas[0]['precio'] = max(0.0, numeroDecimalONull($_POST['precio_dia'] ?? '') ?? 0.0);

    $catalogo = array_column(extrasAlquilerActivos($conex), null, 'id_extra');
    foreach ((array)($_POST['extras'] ?? []) as $extra) {
        $id = (int)($extra['id_extra'] ?? 0);
        $cantidad = (int)($extra['cantidad'] ?? 0);
        if (!isset($catalogo[$id]) || $cantidad < 1) {
            continue;
        }
        $lineas[] = [
            'tipo' => 'extra', 'id_extra' => $id, 'descripcion' => $catalogo[$id]['nombre'], 'comentario' => '',
            'por_dia' => $catalogo[$id]['modo'] === 'dia' ? 1 : 0, 'unidades' => min($cantidad, CANTIDAD_MAXIMA_EXTRA),
            'precio' => (float)$catalogo[$id]['precio'], 'descuento' => 0, 'tipo_iva' => IVA_PRESUPUESTO_DEFECTO,
        ];
        unset($catalogo[$id]); // un extra, una línea
    }
}
$esAlta = true;
$idFormulario = 'form_crear_presupuesto';
$editable = true;
include __DIR__ . '/form_presupuesto.php';
