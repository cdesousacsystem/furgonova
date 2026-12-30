<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_flota');

header('Content-Type: application/json; charset=utf-8');

// select2 remoto para mantenimientos y reservas:
//   ?q=texto             busca por matrícula, marca o modelo (sin los dados de baja)
//   &incluir_bajas=1     incluye también los dados de baja
//   ?id=N                devuelve una opción concreta (para preseleccionarla)
$texto = "CONCAT(v.matricula, ' · ', v.marca, ' ', v.modelo, IF(t.nombre IS NULL, '', CONCAT(' (', t.nombre, ')')))";
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conex->prepare("SELECT v.id_vehiculo AS id, $texto AS text, v.estado, v.km_actuales FROM vehiculos v
                               LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo WHERE v.id_vehiculo = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
    exit;
}

$patron = '%' . str_replace(' ', '%', trim((string)($_GET['q'] ?? ''))) . '%';
$sinBajas = empty($_GET['incluir_bajas']) ? "AND v.estado <> 'baja'" : '';
$stmt = $conex->prepare("SELECT v.id_vehiculo AS id, $texto AS text, v.estado, v.km_actuales
                           FROM vehiculos v
                      LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
                          WHERE CONCAT_WS(' ', v.matricula, v.marca, v.modelo, t.nombre) LIKE ? $sinBajas
                       ORDER BY v.matricula LIMIT 50");
$stmt->bind_param('s', $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
