<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('editar_tarea');

header('Content-Type: application/json; charset=utf-8');

// Cambia el estado de una tarea desde el menú del clic derecho del calendario. POST id_tarea, estado.
const ESTADOS_TAREA = ['abierto' => 'Abierta', 'cerrado' => 'Cerrada', 'cancelada' => 'Cancelada'];

$idTarea = (int)($_POST['id_tarea'] ?? 0);
$estado = (string)($_POST['estado'] ?? '');
if ($idTarea <= 0 || !isset(ESTADOS_TAREA[$estado])) {
    echo json_encode(['success' => false, 'message' => 'Datos no válidos.']);
    exit;
}
$stmt = $conex->prepare("SELECT 1 FROM tareas WHERE id_tarea = ?");
$stmt->bind_param('i', $idTarea);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'La tarea no existe.']);
    exit;
}
$stmt = $conex->prepare("UPDATE tareas SET estado = ? WHERE id_tarea = ?");
$stmt->bind_param('si', $estado, $idTarea);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tarea marcada como ' . mb_strtolower(ESTADOS_TAREA[$estado]) . '.']);
