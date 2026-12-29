<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
$estado = $_POST['estado'] ?? 'abierto';
$id_responsable = $_POST['IdResponsable'] ?? '';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$login_id = $_SESSION['login_id'] ?? 0;

//CREAMOS EL FILTRO DE RESPONSABLE SI VIENE ENVIADO
$filtro_responsable = "";
if (!empty($id_responsable)) {
    $filtro_responsable = " AND tareas.responsable = $id_responsable ";
}


if ($login_id == 1) {
    // Administrador ve todas las tareas
    $sql = "SELECT id_tarea, tareas.nombre AS tarea, fecha_ini AS fecha_hora_ini, fecha_fin AS fecha_hora_fin, usuarios.nombre AS responsable, tareas.obs, tareas.estado, tareas.telefono AS telefono, fecha_creacion, creada_por FROM tareas LEFT JOIN usuarios on tareas.responsable=usuarios.id_usuario WHERE estado = '$estado' $filtro_responsable ORDER BY id_tarea";
} else {
    // Usuario normal ve solo sus tareas y las que no tienen responsable
    $sql = "SELECT id_tarea, tareas.nombre AS tarea, fecha_ini AS fecha_hora_ini, fecha_fin AS fecha_hora_fin, usuarios.nombre AS responsable, tareas.obs, tareas.estado, tareas.telefono AS telefono, fecha_creacion, creada_por FROM tareas LEFT JOIN usuarios on tareas.responsable=usuarios.id_usuario WHERE estado = '$estado' AND (tareas.responsable = $login_id OR tareas.responsable = 0 OR tareas.creada_por = $login_id) ORDER BY id_tarea";
}
$resultado = $conexion->query($sql);
$data = array();
if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        //creada por es el id del usuario, buscamos el nombre de la tabla usuarios
        $id_creada_por = $row['creada_por'];
        $sql_creada_por = "SELECT nombre FROM usuarios WHERE id_usuario = $id_creada_por";
        $resultado_creada_por = $conexion->query($sql_creada_por);
        if ($resultado_creada_por->num_rows > 0) {
            $fila_creada_por = $resultado_creada_por->fetch_assoc();
            $row['creada_por_nombre'] = $fila_creada_por['nombre'];
        } else {
            $row['creada_por_nombre'] = '';
        }
        $data[] = $row;
    }
}

$conexion->close();

echo json_encode(array("data" => $data));
?>