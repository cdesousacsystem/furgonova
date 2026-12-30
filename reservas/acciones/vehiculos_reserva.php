<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// select2 de vehículos para las reservas (sin los de baja), con la tarifa aplicada: ?q=texto  |  ?id=N
$campos = "v.id_vehiculo AS id,
           CONCAT(v.matricula, ' · ', v.marca, ' ', v.modelo, IF(t.nombre IS NULL, '', CONCAT(' (', t.nombre, ')'))) AS text,
           v.estado, v.km_actuales, COALESCE(v.precio_dia, t.precio_dia_base, 0) AS precio_dia, COALESCE(v.fianza, t.fianza_base, 0) AS fianza";
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conex->prepare("SELECT $campos FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo WHERE v.id_vehiculo = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
    exit;
}
$patron = '%' . str_replace(' ', '%', trim((string)($_GET['q'] ?? ''))) . '%';
$stmt = $conex->prepare("SELECT $campos FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
                          WHERE v.estado <> 'baja' AND CONCAT_WS(' ', v.matricula, v.marca, v.modelo, t.nombre) LIKE ?
                       ORDER BY t.nombre, v.matricula LIMIT 50");
$stmt->bind_param('s', $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
