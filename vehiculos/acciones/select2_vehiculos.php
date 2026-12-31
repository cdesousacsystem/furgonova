<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['ver_flota', 'crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// select2 remoto para mantenimientos y reservas:
//   ?q=texto           busca por matrícula, marca, modelo o tipo (sin los dados de baja)
//   &incluir_bajas=1   incluye también los dados de baja
// Cada opción lleva el estado, los km y la tarifa y fianza aplicadas (las del tipo si no tiene propias),
// y las condiciones de km y combustible de su tipo.
// Para preseleccionar una opción, get_vehiculo_by_id.php.
$patron = '%' . str_replace(' ', '%', trim((string)($_GET['q'] ?? ''))) . '%';
$sinBajas = empty($_GET['incluir_bajas']) ? "AND v.estado <> 'baja'" : '';
$stmt = $conex->prepare(
    "SELECT v.id_vehiculo AS id,
            CONCAT(v.matricula, ' · ', v.marca, ' ', v.modelo, IF(t.nombre IS NULL, '', CONCAT(' (', t.nombre, ')'))) AS text,
            v.estado, v.km_actuales, COALESCE(v.precio_dia, t.precio_dia_base, 0) AS precio_dia, COALESCE(v.fianza, t.fianza_base, 0) AS fianza,
            t.km_dia_incluidos, COALESCE(t.precio_km_extra, 0) AS precio_km_extra,
            COALESCE(t.precio_litro_combustible, 0) AS precio_litro_combustible, t.deposito_litros
       FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      WHERE CONCAT_WS(' ', v.matricula, v.marca, v.modelo, t.nombre) LIKE ? $sinBajas
   ORDER BY t.nombre, v.matricula LIMIT 50"
);
$stmt->bind_param('s', $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
