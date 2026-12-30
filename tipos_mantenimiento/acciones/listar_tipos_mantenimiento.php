<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_submenu_flota_tipos-de-mantenimiento');

header('Content-Type: application/json; charset=utf-8');

$sql = "SELECT t.id_tipo_mantenimiento, t.nombre, t.descripcion, t.intervalo_km, t.intervalo_meses, t.es_itv,
               COUNT(m.id_mantenimiento) AS num_mantenimientos
          FROM tipos_mantenimiento t
     LEFT JOIN mantenimientos m ON m.id_tipo_mantenimiento = t.id_tipo_mantenimiento
      GROUP BY t.id_tipo_mantenimiento
      ORDER BY t.nombre";
echo json_encode(['data' => $conex->query($sql)->fetch_all(MYSQLI_ASSOC)]);
