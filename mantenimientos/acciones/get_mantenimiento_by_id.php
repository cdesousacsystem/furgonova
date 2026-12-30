<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Un mantenimiento concreto: ?id=N  →  {id, text, id_vehiculo, estado, fecha_inicio, fecha_fin}
$id = (int)($_GET['id'] ?? 0);
$stmt = $conex->prepare(
    "SELECT m.id_mantenimiento AS id,
            CONCAT(v.matricula, ' · ', COALESCE(t.nombre, NULLIF(m.descripcion, ''), 'Mantenimiento'), ' · ', DATE_FORMAT(m.fecha_inicio, '%d/%m/%Y')) AS text,
            m.id_vehiculo, m.estado, m.fecha_inicio, m.fecha_fin
       FROM mantenimientos m
       JOIN vehiculos v ON v.id_vehiculo = m.id_vehiculo
  LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
      WHERE m.id_mantenimiento = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
