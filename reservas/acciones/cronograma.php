<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirPermiso('ver_submenu_reservas_cronograma');

header('Content-Type: application/json; charset=utf-8');

// Datos del cronograma entre dos fechas (Y-m-d, ambas incluidas):
// vehículos (los de baja solo si tienen reservas en el rango), reservas, mantenimientos pendientes y festivos.
$desde = fechaYmdONull($_GET['desde'] ?? '') ?? date('Y-m-d');
$hasta = fechaYmdONull($_GET['hasta'] ?? '') ?? date('Y-m-d', strtotime('+13 days'));
if ($hasta < $desde || (strtotime($hasta) - strtotime($desde)) > 93 * 86400) {
    echo json_encode(['success' => false, 'message' => 'Rango de fechas no válido (máximo tres meses).']);
    exit;
}
$inicio = "$desde 00:00:00";
$fin = date('Y-m-d 00:00:00', strtotime("$hasta +1 day"));
$canceladas = !empty($_GET['canceladas']);

$stmt = $conex->prepare(
    "SELECT r.id_reserva, r.id_vehiculo, r.codigo_cliente, r.estado, r.fecha_recogida, r.fecha_devolucion,
            r.fecha_entrega_real, r.fecha_devolucion_real, r.total, r.total + r.total_extras + r.total_cargos AS total_reserva, r.dias, r.lugar_recogida, r.lugar_devolucion, r.km_salida, r.id_conductor,
            TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS cliente, TRIM(CONCAT(cd.nombre, ' ', cd.apellidos)) AS conductor
       FROM reservas r
       JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
  LEFT JOIN clientes_conductores cd ON cd.id_conductor = r.id_conductor
      WHERE COALESCE(IF(r.estado IN ('entregada', 'devuelta'), r.fecha_entrega_real, NULL), r.fecha_recogida) < ?
        AND IF(r.estado = 'entregada', GREATEST(r.fecha_devolucion, NOW()), COALESCE(IF(r.estado = 'devuelta', r.fecha_devolucion_real, NULL), r.fecha_devolucion)) > ?
        AND (? = 1 OR r.estado <> 'cancelada')
   ORDER BY r.fecha_recogida"
);
$incluirCanceladas = $canceladas ? 1 : 0;
$stmt->bind_param('ssi', $fin, $inicio, $incluirCanceladas);
$stmt->execute();
$reservas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$ahora = date('Y-m-d H:i:s');
foreach ($reservas as &$r) {
    $r['movible'] = in_array($r['estado'], ESTADOS_RESERVA_MOVIBLES, true);
    $r['transiciones'] = TRANSICIONES_RESERVA[$r['estado']];
    $r['retraso'] = ($r['estado'] === 'entregada' && $r['fecha_devolucion'] < $ahora) ? 'devolucion'
        : (in_array($r['estado'], ['pendiente', 'confirmada'], true) && $r['fecha_recogida'] < $ahora ? 'recogida' : null);
}
unset($r);

$conReservas = array_unique(array_map(fn($r) => (int)$r['id_vehiculo'], $reservas));
$extra = $conReservas ? ' OR v.id_vehiculo IN (' . implode(',', $conReservas) . ')' : '';
$vehiculos = $conex->query(
    "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.estado, v.plazas, v.id_tipo_vehiculo, v.km_actuales,
            COALESCE(t.nombre, 'Sin tipo') AS tipo, COALESCE(v.precio_dia, t.precio_dia_base, 0) AS precio_dia
       FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      WHERE v.estado <> 'baja' $extra
   ORDER BY t.nombre IS NULL, t.nombre, v.matricula"
)->fetch_all(MYSQLI_ASSOC);

$stmt = $conex->prepare(
    "SELECT m.id_mantenimiento, m.id_vehiculo, m.estado, m.fecha_inicio, m.fecha_fin, CONCAT_WS(': ', t.nombre, NULLIF(m.descripcion, '')) AS concepto
       FROM mantenimientos m LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
      WHERE m.estado IN ('programado', 'en_curso') AND m.fecha_inicio <= ?
        AND COALESCE(m.fecha_fin, IF(m.estado = 'en_curso', '9999-12-31', m.fecha_inicio)) >= ?"
);
$stmt->bind_param('ss', $hasta, $desde);
$stmt->execute();
$mantenimientos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$stmt = $conex->prepare("SELECT fecha, nombre FROM festivos WHERE fecha BETWEEN ? AND ?");
$stmt->bind_param('ss', $desde, $hasta);
$stmt->execute();
$festivos = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $f) {
    $festivos[$f['fecha']] = mb_convert_encoding($f['nombre'], 'UTF-8', 'UTF-8');
}

echo json_encode([
    'success' => true, 'desde' => $desde, 'hasta' => $hasta, 'ahora' => $ahora,
    'vehiculos' => $vehiculos, 'reservas' => $reservas, 'mantenimientos' => $mantenimientos, 'festivos' => $festivos,
], JSON_INVALID_UTF8_SUBSTITUTE);
