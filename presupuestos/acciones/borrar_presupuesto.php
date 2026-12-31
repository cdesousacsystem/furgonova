<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_presupuesto');

header('Content-Type: application/json; charset=utf-8');

// Un aceptado no se borra: es el origen de una reserva. Las líneas se borran en cascada.
$id = (int)($_POST['id_presupuesto'] ?? 0);
$stmt = $conex->prepare("DELETE FROM presupuestos_alquiler WHERE id_presupuesto = ? AND estado IN ('pendiente', 'rechazado')");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->affected_rows === 1
    ? ['success' => true, 'message' => 'Presupuesto borrado.']
    : ['success' => false, 'message' => 'Solo se pueden borrar presupuestos pendientes o rechazados.']);
