<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_tarea');

header('Content-Type: application/json; charset=utf-8');

// Elimina una tarea desde el menú del clic derecho del calendario, con sus comentarios
// (tareas_det) y sus avisos de lectura (tareas_notificacion). POST id_tarea.
$idTarea = (int)($_POST['id_tarea'] ?? 0);
if ($idTarea <= 0) {
    echo json_encode(['success' => false, 'message' => 'Datos no válidos.']);
    exit;
}
$conex->begin_transaction();
try {
    foreach (['tareas_det', 'tareas_notificacion'] as $tabla) {
        $stmt = $conex->prepare("DELETE FROM $tabla WHERE id_tarea = ?");
        $stmt->bind_param('i', $idTarea);
        $stmt->execute();
    }
    $stmt = $conex->prepare("DELETE FROM tareas WHERE id_tarea = ? LIMIT 1");
    $stmt->bind_param('i', $idTarea);
    $stmt->execute();
    $borrada = $stmt->affected_rows > 0;
    $borrada ? $conex->commit() : $conex->rollback();
    echo json_encode($borrada
        ? ['success' => true, 'message' => 'Tarea eliminada.']
        : ['success' => false, 'message' => 'La tarea no existe.']);
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('borrar_tarea: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'No se pudo eliminar la tarea.']);
}
