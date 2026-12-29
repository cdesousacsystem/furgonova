<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$idProveedor = $_REQUEST['id_proveedor'];

$sql=mysqli_query($conexion,"delete from proveedores where id='$idProveedor' limit 1");
$sqlContactos=mysqli_query($conexion,"delete from contactos_prov where codigo_proveedor='$idProveedor'");

if ($sql) {
    echo json_encode(array('success' => true, 'message' => '¡Proveedor eliminado correctamente!'));
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

?>