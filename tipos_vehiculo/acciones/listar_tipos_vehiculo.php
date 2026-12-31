<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_submenu_flota_tipos-de-vehiculo');

header('Content-Type: application/json; charset=utf-8');

$sql = "SELECT t.id_tipo_vehiculo, t.nombre, t.descripcion, t.precio_dia_base, t.fianza_base,
               t.km_dia_incluidos, t.precio_km_extra, t.precio_litro_combustible, t.deposito_litros,
               COUNT(v.id_vehiculo) AS num_vehiculos
          FROM tipos_vehiculo t
     LEFT JOIN vehiculos v ON v.id_tipo_vehiculo = t.id_tipo_vehiculo AND v.estado <> 'baja'
      GROUP BY t.id_tipo_vehiculo
      ORDER BY t.nombre";
echo json_encode(['data' => $conex->query($sql)->fetch_all(MYSQLI_ASSOC)]);
