<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('ver_submenu_reservas_presupuestos');

header('Content-Type: application/json; charset=utf-8');

// Listado. Filtros: ?estado= (pendiente, aceptado, rechazado o caducado), ?desde= y ?hasta= (fecha del presupuesto),
// ?codigo_cliente=N, ?sin_cliente=1 (los que aún no están vinculados a un cliente).
$estado = (string)($_GET['estado'] ?? '');
$desde = fechaYmdONull($_GET['desde'] ?? '') ?? '0000-01-01';
$hasta = fechaYmdONull($_GET['hasta'] ?? '') ?? '9999-12-31';
$cliente = (int)($_GET['codigo_cliente'] ?? 0);
$filtroSinCliente = !empty($_GET['sin_cliente']) ? 'AND p.codigo_cliente IS NULL' : '';
$filtroEstado = [
    'pendiente' => "p.estado = 'pendiente' AND (p.fecha_validez IS NULL OR p.fecha_validez >= CURDATE())",
    'caducado' => "p.estado = 'pendiente' AND p.fecha_validez < CURDATE()",
    'aceptado' => "p.estado = 'aceptado'",
    'rechazado' => "p.estado = 'rechazado'",
][$estado] ?? '1 = 1';

$stmt = $conex->prepare(
    "SELECT p.id_presupuesto, p.ejercicio, p.numero, p.fecha, p.fecha_validez, p.estado, p.codigo_cliente,
            p.fecha_recogida, p.fecha_devolucion, p.dias, p.base, p.cuota_iva, p.total, p.id_reserva,
            COALESCE(TRIM(CONCAT(c.nombre, ' ', c.apellidos)), p.contacto_nombre) AS cliente, p.contacto_telefono, p.contacto_email,
            t.nombre AS tipo_vehiculo,
            v.matricula, CONCAT(v.marca, ' ', v.modelo) AS vehiculo
       FROM presupuestos_alquiler p
  LEFT JOIN clientes c ON c.codigo_cliente = p.codigo_cliente
  LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = p.id_tipo_vehiculo
  LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo
      WHERE $filtroEstado AND p.fecha BETWEEN ? AND ? AND (? = 0 OR p.codigo_cliente = ?) $filtroSinCliente
   ORDER BY p.fecha DESC, p.ejercicio DESC, p.numero DESC"
);
$stmt->bind_param('ssii', $desde, $hasta, $cliente, $cliente);
$stmt->execute();
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($filas as &$f) {
    $f['numero_completo'] = numeroPresupuestoAlquiler((int)$f['ejercicio'], (int)$f['numero']);
    $f['estado_visible'] = estadoVisiblePresupuesto($f['estado'], $f['fecha_validez']);
}
unset($f);
echo json_encode(['data' => $filas]);
