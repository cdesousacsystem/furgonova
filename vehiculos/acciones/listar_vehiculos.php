<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('ver_submenu_flota_vehiculos');

header('Content-Type: application/json; charset=utf-8');

// La flota es pequeña: se devuelve entera y DataTables filtra y ordena en el navegador.
$sql = "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.color, v.plazas, v.volumen_m3, v.combustible,
               v.km_actuales, v.estado, v.fecha_itv, v.fecha_vto_seguro, v.id_tipo_vehiculo,
               t.nombre AS tipo,
               COALESCE(v.precio_dia, t.precio_dia_base) AS precio_dia_aplicado,
               v.precio_dia IS NOT NULL AS precio_propio,
               COALESCE(v.fianza, t.fianza_base) AS fianza_aplicada
          FROM vehiculos v
     LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      ORDER BY v.matricula";
$vehiculos = $conex->query($sql)->fetch_all(MYSQLI_ASSOC);

foreach ($vehiculos as &$v) {
    $v['id_vehiculo'] = (int)$v['id_vehiculo'];
    $v['precio_propio'] = (int)$v['precio_propio'];
    $v['estado_texto'] = ESTADOS_VEHICULO[$v['estado']][0] ?? $v['estado'];
    $v['itv'] = estadoVencimiento($v['fecha_itv']);
    $v['seguro'] = estadoVencimiento($v['fecha_vto_seguro']);
}
unset($v);

echo json_encode(['data' => $vehiculos, 'dias_aviso' => DIAS_AVISO_VENCIMIENTO]);
