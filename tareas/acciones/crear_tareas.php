<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
//activar los errores
// error_reporting(E_ALL);
// ini_set('display_errors', 1);
require_once "../../includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$nombre = $_REQUEST["nombre"];
$fecha_ini = $_REQUEST["fecha_ini"];
$hora_ini = $_REQUEST["hora_ini"];
$fecha_fin = $_REQUEST["fecha_fin"];
$hora_fin = $_REQUEST["hora_fin"];
$responsable = $_REQUEST["responsable"];
$estado = $_REQUEST["estado"];
$obs = $_REQUEST["obs"];
$telefono = $_REQUEST["telefono"];
$creada_por = $_SESSION['login_id'];
$fecha_creacion = date('Y-m-d');

$sqlInsertar = "INSERT INTO tareas (nombre, fecha_ini, hora_ini, fecha_fin, hora_fin, responsable, estado, obs, telefono, creada_por, fecha_creacion) 
VALUES ('$nombre', '$fecha_ini', '$hora_ini', '$fecha_fin', '$hora_fin', '$responsable', '$estado', '$obs', '$telefono', '$creada_por', '$fecha_creacion')";

$resultInsertar = mysqli_query($conex, $sqlInsertar);

if ($resultInsertar) {
    // Obtener el ID del último registro insertado
    $ultimoId = strval(mysqli_insert_id($conex));

// Insertamos en la tabla para la notificación
if (!empty($responsable)) {
    // Si hay responsable, solo para ese usuario
    $sqlInsertarNotificacion = "INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
    VALUES ($responsable, $ultimoId, -1)";
    mysqli_query($conex, $sqlInsertarNotificacion);
} else {
    // Si no hay responsable, insertar para cada usuario
    $usuarios = mysqli_query($conex, "SELECT id_usuario FROM usuarios");
    while ($usuario = mysqli_fetch_assoc($usuarios)) {
        $id_usuario = $usuario['id_usuario'];
        $sqlInsertarNotificacion = "INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
        VALUES ($id_usuario, $ultimoId, -1)";
        mysqli_query($conex, $sqlInsertarNotificacion);
    }
}
// Enviar la respuesta como JSON
echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al insertar tarea.']);
}
