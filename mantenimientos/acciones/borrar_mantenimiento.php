<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirPermiso('borrar_mantenimiento');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_mantenimiento'] ?? 0);
$stmt = $conex->prepare("SELECT id_vehiculo, estado FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
if (!$m) {
    echo json_encode(['success' => false, 'message' => 'El mantenimiento no existe.']);
    exit;
}

$conex->begin_transaction();
$stmt = $conex->prepare("DELETE FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
// Si estaba en curso y era el último, el vehículo sale del taller. Los km y la ITV ya aplicados se mantienen.
$vehiculo = vehiculoSincronizarMantenimientos($conex, (int)$m['id_vehiculo'], $m['estado'] === 'en_curso');
$conex->commit();

echo json_encode(['success' => true, 'message' => 'Mantenimiento borrado correctamente.',
                  'vehiculo' => $vehiculo + ['id_vehiculo' => (int)$m['id_vehiculo']]]);
