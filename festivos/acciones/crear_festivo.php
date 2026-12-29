<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$nombre = $_REQUEST["nombre"];
$fecha = $_REQUEST["fecha"];
$tipo = $_REQUEST["tipo"];

$sqlInsertar = "INSERT INTO festivos (nombre, fecha, tipo) VALUES ('$nombre', '$fecha', '$tipo')";

$resultInsertar = mysqli_query($conexion, $sqlInsertar);

if ($resultInsertar) {
    // Obtener el ID del último registro insertado
    $ultimoId = mysqli_insert_id($conexion);
}


echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);