<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$id_presupuesto = $_REQUEST['idPresupuesto'];

$sql = mysqli_query($conex, "delete from presupuestos where id_presupuesto='$id_presupuesto' limit 1");
if ($sql) {
    echo json_encode(array('success' => true, 'message' => '¡Orden eliminada correctamente!'));
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

?>