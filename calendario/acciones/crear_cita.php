<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/horarios_citas.php";

mysqli_set_charset($conex, "utf8");
//obtenemos los datos del ajax
$fecha = $_POST['fecha'];
$hora_inicio = date('H:i:s', strtotime($_POST['hora_inicio']));
$idUsuario = $_POST['id_usuario'];
//obtenemos la duración de la cita
$duracion = $_POST['duracion'];
$hora_fin = date('H:i:s', strtotime($hora_inicio . "+ $duracion minutes"));
if (!citaDentroHorarioUsuario($conex, $idUsuario, $fecha, $hora_inicio, $duracion)) {
    echo json_encode(["success" => false, "message" => mensajeFueraHorarioUsuario($conex, $idUsuario, $fecha)]);
    $conex->close();
    exit;
}
//comprobamos si ese usuario ese día y esa hora ya tiene alguna cita que sea bloqueo
$sqlCheck = "SELECT *
    FROM citas
    WHERE id_usuario = '$idUsuario'
    AND date = '$fecha'
    AND hora_inicio < '$hora_fin'
    AND (hora_inicio + INTERVAL duracion MINUTE) > '$hora_inicio'
    AND bloqueo = 1";
$resultCheck = $conex->query($sqlCheck);
if ($resultCheck->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "El especialista ya tiene bloqueado en ese horario."]);
    $conex->close();
    exit;
}
$sql = "INSERT INTO citas SET date = '$fecha', hora_inicio = '$hora_inicio', id_usuario = '$idUsuario', duracion = '$duracion', id_especialidad = (SELECT id_especialidad FROM usuarios WHERE id_usuario = '$idUsuario'), estado = 'Agendada'";

$resultado = $conex->query($sql);
//obtenemos el id de la cita recién creada
$insertedId = $conex->insert_id;

$conex->close();
if ($resultado) {
    echo json_encode(["success" => true, "message" => "Cita actualizada correctamente.", "id" => $insertedId]);
} else {
    echo json_encode(["success" => false, "message" => "Error al actualizar la cita."]);
}
?>
