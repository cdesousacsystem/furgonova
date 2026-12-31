<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['ver_flota', 'crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// Una opción concreta para preseleccionarla en un select2 o refrescar la ficha: ?id=N
//   → {id, text, estado, km_actuales, precio_dia, fianza} (tarifa y fianza ya con las del tipo si no tiene propias)
//     y las condiciones de km y combustible de su tipo
$id = (int)($_GET['id'] ?? 0);
$stmt = $conex->prepare(
    "SELECT v.id_vehiculo AS id,
            CONCAT(v.matricula, ' · ', v.marca, ' ', v.modelo, IF(t.nombre IS NULL, '', CONCAT(' (', t.nombre, ')'))) AS text,
            v.estado, v.km_actuales, COALESCE(v.precio_dia, t.precio_dia_base, 0) AS precio_dia, COALESCE(v.fianza, t.fianza_base, 0) AS fianza,
            t.km_dia_incluidos, COALESCE(t.precio_km_extra, 0) AS precio_km_extra,
            COALESCE(t.precio_litro_combustible, 0) AS precio_litro_combustible, t.deposito_litros
       FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      WHERE v.id_vehiculo = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
