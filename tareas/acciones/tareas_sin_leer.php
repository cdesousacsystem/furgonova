<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

mysqli_set_charset($conex, "utf8");

$login_id = isset($_SESSION['login_id']) ? (int) $_SESSION['login_id'] : 0;
$filtroTareasUsuario = ($login_id == 1) ? "1=1" : "(t.responsable = $login_id OR t.responsable = 0)";

$sql = "
    SELECT COUNT(DISTINCT t.id_tarea) AS total
    FROM tareas t
    LEFT JOIN (
        SELECT id_tarea, MAX(id_det) AS ultimo_id_det
        FROM tareas_det
        GROUP BY id_tarea
    ) td ON td.id_tarea = t.id_tarea
    LEFT JOIN (
        SELECT id_tarea, id_usuario, MAX(ultimo_id_det_visto) AS ultimo_id_det_visto
        FROM tareas_notificacion
        WHERE id_usuario = $login_id
        GROUP BY id_tarea, id_usuario
    ) tn ON tn.id_tarea = t.id_tarea
    WHERE t.estado = 'abierto'
      AND $filtroTareasUsuario
      AND (
            tn.id_tarea IS NULL
         OR COALESCE(td.ultimo_id_det, 0) > COALESCE(tn.ultimo_id_det_visto, -1)
      )
";

$resultado = mysqli_query($conex, $sql);
$fila = $resultado ? mysqli_fetch_assoc($resultado) : ['total' => 0];

echo json_encode([
    'success' => true,
    'total' => (int) $fila['total']
]);
?>
