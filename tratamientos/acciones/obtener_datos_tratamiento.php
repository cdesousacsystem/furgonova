<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

mysqli_set_charset($conex, "utf8");

$id = $_REQUEST["id"];

$tratamiento = array();
$sql = "SELECT * FROM articulos WHERE id_articulo = '$id'";
$resultado = mysqli_query($conex, $sql);
if (mysqli_num_rows($resultado) > 0) {
    $fila = mysqli_fetch_assoc($resultado);
    $tratamiento = $fila;
}
//añadimos cantidad por defecto 1 si viene la descripcion
if (!empty($tratamiento['descripcion1'])) {
$tratamiento['cantidad'] = 1;
}
$tratamiento['coste'] = '0';
header('Content-Type: application/json');
echo json_encode($tratamiento);

// Cerrar la conexión con la base de datos
$conex->close();
?>