<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirAlgunPermiso(['ver_submenu_reservas_listado', 'ver_submenu_reservas_cronograma', 'ver_submenu_clientes_listado-de-clientes', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Listado de reservas. ?codigo_cliente=N o ?id_vehiculo=N para las pestañas de las fichas.
$cliente = (int)($_GET['codigo_cliente'] ?? 0);
$vehiculo = (int)($_GET['id_vehiculo'] ?? 0);
$stmt = $conex->prepare(
    "SELECT r.id_reserva, r.id_vehiculo, r.codigo_cliente, r.id_conductor, r.estado, r.fecha_recogida, r.fecha_devolucion,
            r.lugar_recogida, r.lugar_devolucion, r.fecha_entrega_real, r.fecha_devolucion_real, r.km_salida, r.km_entrada,
            r.combustible_salida, r.combustible_entrada, r.precio_dia, r.dias, r.total, r.total_extras, r.total_cargos,
            r.total + r.total_extras + r.total_cargos AS total_reserva, r.fianza, r.obs,
            v.matricula, CONCAT(v.marca, ' ', v.modelo) AS vehiculo, v.km_actuales,
            TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS cliente, c.movil, c.telefono,
            TRIM(CONCAT(cd.nombre, ' ', cd.apellidos)) AS conductor, mc.descripcion AS motivo_cancelacion
       FROM reservas r
       JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
       JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
  LEFT JOIN clientes_conductores cd ON cd.id_conductor = r.id_conductor
  LEFT JOIN motivos_cancelacion mc ON mc.id = r.id_motivo_cancelacion
      WHERE (? = 0 OR r.codigo_cliente = ?) AND (? = 0 OR r.id_vehiculo = ?)
   ORDER BY r.fecha_recogida DESC"
);
$stmt->bind_param('iiii', $cliente, $cliente, $vehiculo, $vehiculo);
$stmt->execute();
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$ahora = date('Y-m-d H:i:s');
foreach ($filas as &$f) {
    $f['estado_texto'] = ESTADOS_RESERVA[$f['estado']][0] ?? $f['estado'];
    // Avisos: recogida pasada sin entregar, devolución pasada sin devolver
    $f['retraso'] = ($f['estado'] === 'entregada' && $f['fecha_devolucion'] < $ahora) ? 'devolucion'
        : (in_array($f['estado'], ['pendiente', 'confirmada'], true) && $f['fecha_recogida'] < $ahora ? 'recogida' : null);
}
unset($f);
echo json_encode(['data' => $filas]);
