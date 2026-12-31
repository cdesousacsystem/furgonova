<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['ver_submenu_inicio_calendario-de-tareas', 'ver_submenu_inicio_tareas']);

header('Content-Type: application/json; charset=utf-8');

// Al arrastrar o alargar una tarea en el calendario. POST id_tarea, start, end (ISO; en las de
// todo el día, end es el día siguiente al último), todo_el_dia=1|0.
$idTarea = (int)($_POST['id_tarea'] ?? 0);
$todoElDia = !empty($_POST['todo_el_dia']);
$inicio = strtotime((string)($_POST['start'] ?? ''));
$fin = strtotime((string)($_POST['end'] ?? ''));
if ($idTarea <= 0 || $inicio === false) {
    echo json_encode(['success' => false, 'message' => 'Datos no válidos.']);
    exit;
}
if ($fin === false || $fin <= $inicio) {
    $fin = $todoElDia ? strtotime('+1 day', $inicio) : strtotime('+1 hour', $inicio);
}
if ($todoElDia) {
    $fin = strtotime('-1 day', $fin); // último día ocupado
}
$fechaIni = date('Y-m-d', $inicio);
$fechaFin = date('Y-m-d', $fin);
$horaIni = $todoElDia ? '00:00:00' : date('H:i:00', $inicio);
$horaFin = $todoElDia ? '00:00:00' : date('H:i:00', $fin);

$stmt = $conex->prepare("SELECT 1 FROM tareas WHERE id_tarea = ?");
$stmt->bind_param('i', $idTarea);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'La tarea no existe.']);
    exit;
}

$stmt = $conex->prepare("UPDATE tareas SET fecha_ini = ?, hora_ini = ?, fecha_fin = ?, hora_fin = ? WHERE id_tarea = ?");
$stmt->bind_param('ssssi', $fechaIni, $horaIni, $fechaFin, $horaFin, $idTarea);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tarea movida.']);
