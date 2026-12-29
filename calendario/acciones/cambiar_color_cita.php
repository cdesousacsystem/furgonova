<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

mysqli_set_charset($conex, "utf8");
//obtenemos los datos del ajax
$id = $_POST['id'];
$color = $_POST['color'];
$sql = "UPDATE citas SET color = '$color' WHERE id = $id";
$resultado = $conex->query($sql);

$conex->close();
if ($resultado) {
    echo json_encode(["success" => true, "message" => "Cita actualizada correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Error al actualizar la cita."]);
}
?>
