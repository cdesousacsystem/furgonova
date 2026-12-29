<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");
$id = $_REQUEST['id_detalle'];

$tipo = $_REQUEST['tipo'];

switch ($tipo) {
    case 'presupuesto':
        $table = 'presupuestos_det';
        $id_table = 'id_presupuesto_det';
        break;
    case 'factura':
        $table = 'facturas_det';
        $id_table = 'id_factura_det';
        break;
    case 'factura_simplificada':
        $table = 'facturas_simplificadas_det';
        $id_table = 'id_factura_det';
        break;
    case 'factura_rect':
        $table = 'facturas_rect_det';
        $id_table = 'id_factura_det';
        break;
    case 'cobro':
        $table = "cobros_det";
        $id_table = "id_cobro_det";
        break;
}


        $sql = mysqli_query($conex, "delete from $table where $id_table='$id' limit 1");



if ($sql) {
    echo json_encode(array('success' => true, 'message' => '¡Registro eliminado correctamente!'));
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

?>
