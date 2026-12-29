<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id_tarea = $_POST['id_tarea'] ?? 0;

// Obtener el último id_det de la tarea
$sql = "SELECT id_det FROM tareas_det WHERE id_tarea = $id_tarea ORDER BY id_det DESC LIMIT 1";
$resultado = $conexion->query($sql);
$ultimo_id_det = 0;
if ($resultado && $resultado->num_rows > 0) {
    $fila = $resultado->fetch_assoc();
    $ultimo_id_det = $fila['id_det'];
}

// Buscar la notificación para el usuario y la tarea
$sqlNotificacion = "SELECT ultimo_id_det_visto FROM tareas_notificacion WHERE id_tarea = $id_tarea AND id_usuario = " . $_SESSION['login_id'];
$resultadoNotificacion = $conexion->query($sqlNotificacion);

if ($resultadoNotificacion && $resultadoNotificacion->num_rows > 0) {
    $filaNotificacion = $resultadoNotificacion->fetch_assoc();
    $ultimo_id_det_visto = $filaNotificacion['ultimo_id_det_visto'];
    $hay_notificacion = $ultimo_id_det > $ultimo_id_det_visto;
} else {
    // Si no hay registro en tareas_notificacion, no hay notificación
    $hay_notificacion = true;
}

echo json_encode(array("success" => $hay_notificacion));
$conexion->close();
?>
