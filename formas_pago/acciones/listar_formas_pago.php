<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "asegurar_campos_formas_pago.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
asegurarCamposFormasPago($conexion);

$sql = "SELECT forma_pago, nombre, orden, activo FROM formas_pago ORDER BY orden ASC, forma_pago ASC";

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
