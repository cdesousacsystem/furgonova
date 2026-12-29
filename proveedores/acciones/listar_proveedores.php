<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$sql = "SELECT * FROM proveedores";

$resultado = $conexion->query($sql);

$data = array();


if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = $row;
    }
}


$conexion->close();

echo json_encode(array("data" => $data));
?>