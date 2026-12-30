<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirAlgunPermiso(['ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Historial de mantenimientos. ?id_vehiculo=N: solo los de ese vehículo (pestaña de la ficha).
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
$sql = "SELECT m.id_mantenimiento, m.id_vehiculo, m.id_tipo_mantenimiento, m.estado, m.fecha_inicio, m.fecha_fin,
               m.km, m.descripcion, m.coste, m.id_proveedor, m.proxima_fecha, m.proximo_km, m.obs,
               v.matricula, CONCAT(v.marca, ' ', v.modelo) AS vehiculo, v.estado AS estado_vehiculo,
               t.nombre AS tipo, t.es_itv,
               IF(p.nombre_comercial <> '', p.nombre_comercial, p.nombre_fiscal) AS taller
          FROM mantenimientos m
          JOIN vehiculos v ON v.id_vehiculo = m.id_vehiculo
     LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
     LEFT JOIN proveedores p ON p.id = m.id_proveedor
         WHERE (? = 0 OR m.id_vehiculo = ?)
      ORDER BY m.fecha_inicio DESC, m.id_mantenimiento DESC";
$stmt = $conex->prepare($sql);
$stmt->bind_param('ii', $idVehiculo, $idVehiculo);
$stmt->execute();
$filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($filas as &$f) {
    $f['estado_texto'] = ESTADOS_MANTENIMIENTO[$f['estado']][0] ?? $f['estado'];
}
unset($f);
echo json_encode(['data' => $filas]);
