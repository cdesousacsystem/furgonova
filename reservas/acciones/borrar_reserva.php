<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_reserva');

header('Content-Type: application/json; charset=utf-8');

// Solo se borran las pendientes y las canceladas: las demás son historial del vehículo y del cliente.
$id = (int)($_POST['id_reserva'] ?? 0);
$stmt = $conex->prepare("DELETE FROM reservas WHERE id_reserva = ? AND estado IN ('pendiente', 'cancelada')");
$stmt->bind_param('i', $id);
$stmt->execute();
if ($stmt->affected_rows === 1) {
    echo json_encode(['success' => true, 'message' => 'Reserva borrada.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Solo se pueden borrar reservas pendientes o canceladas. Las demás se cancelan.']);
}
