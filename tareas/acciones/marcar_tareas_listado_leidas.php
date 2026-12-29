<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

mysqli_set_charset($conex, "utf8");

$login_id = isset($_SESSION['login_id']) ? (int) $_SESSION['login_id'] : 0;
$filtroTareasUsuario = ($login_id == 1) ? "1=1" : "(t.responsable = $login_id OR t.responsable = 0)";

$sqlActualizar = "
    UPDATE tareas_notificacion tn
    INNER JOIN tareas t ON t.id_tarea = tn.id_tarea
    LEFT JOIN (
        SELECT id_tarea, MAX(id_det) AS ultimo_id_det
        FROM tareas_det
        GROUP BY id_tarea
    ) td ON td.id_tarea = t.id_tarea
    SET tn.ultimo_id_det_visto = COALESCE(td.ultimo_id_det, 0)
    WHERE tn.id_usuario = $login_id
      AND t.estado = 'abierto'
      AND $filtroTareasUsuario
";
$resultadoActualizar = mysqli_query($conex, $sqlActualizar);

$sqlInsertar = "
    INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
    SELECT $login_id, t.id_tarea, COALESCE(td.ultimo_id_det, 0)
    FROM tareas t
    LEFT JOIN (
        SELECT id_tarea, MAX(id_det) AS ultimo_id_det
        FROM tareas_det
        GROUP BY id_tarea
    ) td ON td.id_tarea = t.id_tarea
    LEFT JOIN tareas_notificacion tn
        ON tn.id_tarea = t.id_tarea
       AND tn.id_usuario = $login_id
    WHERE t.estado = 'abierto'
      AND $filtroTareasUsuario
      AND tn.id_tarea IS NULL
";
$resultadoInsertar = mysqli_query($conex, $sqlInsertar);

echo json_encode([
    'success' => (bool) ($resultadoActualizar && $resultadoInsertar)
]);
?>
