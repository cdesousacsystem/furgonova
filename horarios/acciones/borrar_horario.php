<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = $_REQUEST['id_horario'];

$sql=mysqli_query($conexion,"delete from horarios where id='$id' limit 1");

$sqlUsuarios=mysqli_query($conexion,"update usuarios set id_horario = '1' where id_horario='$id'");

if ($sql) {
    echo json_encode(array('success' => true, 'message' => '¡Horario eliminado correctamente!'));
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

?>