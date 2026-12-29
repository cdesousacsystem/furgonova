<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = $_REQUEST['id'];
$nombre = $_REQUEST["nombre"];
$fecha = $_REQUEST["fecha"];
$tipo = $_REQUEST["tipo"];

$sqlEditar = "UPDATE festivos SET nombre = '$nombre', fecha = '$fecha', tipo = '$tipo' WHERE id = '$id'";

$resultEditar = mysqli_query($conexion, $sqlEditar);