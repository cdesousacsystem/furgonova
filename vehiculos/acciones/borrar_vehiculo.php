<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_vehiculo');

header('Content-Type: application/json; charset=utf-8');

$idVehiculo = (int)($_POST['id_vehiculo'] ?? 0);

// TODO Fases 3 y 4: si tiene mantenimientos o reservas no se borra; se da de baja (estado = 'baja').
$stmt = $conex->prepare("DELETE FROM vehiculos WHERE id_vehiculo = ?");
$stmt->bind_param('i', $idVehiculo);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    documentacionBorrarCarpetaFicha('vehiculos', $idVehiculo);
    echo json_encode(['success' => true, 'message' => 'Vehículo borrado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'El vehículo no existe.']);
}
