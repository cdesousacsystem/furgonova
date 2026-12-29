<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
mysqli_set_charset($conex, "utf8");

$idArticulo = $_POST['id_tratamiento'];

$sql=mysqli_query($conex,"DELETE FROM articulos where id_articulo='$idArticulo' limit 1");

if ($sql) {
    echo json_encode(array('success' => true, 'message' => '¡Registro eliminado correctamente!'));
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

?>