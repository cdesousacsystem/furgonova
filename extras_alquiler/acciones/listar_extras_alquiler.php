<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/extras_alquiler.php";
requerirPermiso('ver_submenu_reservas_extras-de-alquiler');

header('Content-Type: application/json; charset=utf-8');

// num_reservas: reservas (no canceladas) que llevan el extra
$sql = "SELECT e.id_extra, e.nombre, e.descripcion, e.precio, e.modo, e.activo,
               COUNT(r.id_reserva) AS num_reservas
          FROM extras_alquiler e
     LEFT JOIN reservas_extras re ON re.id_extra = e.id_extra
     LEFT JOIN reservas r ON r.id_reserva = re.id_reserva AND r.estado <> 'cancelada'
      GROUP BY e.id_extra
      ORDER BY e.nombre";
$filas = $conex->query($sql)->fetch_all(MYSQLI_ASSOC);
foreach ($filas as &$f) {
    $f['modo_texto'] = MODOS_EXTRA_ALQUILER[$f['modo']] ?? $f['modo'];
}
unset($f);
echo json_encode(['data' => $filas]);
