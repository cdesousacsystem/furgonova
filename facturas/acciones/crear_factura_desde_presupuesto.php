<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
//control errores
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include(__DIR__ . "/../../includes/conex.php");
$id_presupuesto = $_REQUEST['id_presupuesto'];
$sqlc = "select * from presupuestos where id_presupuesto='$id_presupuesto'";
$resc = mysqli_query($conex, $sqlc);
$filac = mysqli_fetch_array($resc);
$cliente = $filac['codigo_cliente'];

$sqln = mysqli_query($conex, "select numero_borrador from facturas  where id_general='" . $_SESSION['id_general'] . "' order by numero_borrador desc limit 1");
$filan = mysqli_fetch_array($sqln);
if (!isset($filan['numero_borrador'])) {
    $filan['numero_borrador'] = 0;
}
$numero_borrador = $filan['numero_borrador'];
$numero_borrador++;
$sqlnd = "insert into facturas (codigo_cliente,id_general,iva,numero_borrador,fecha,estado, total, id_vendedor)values('$cliente','1','" . $filac['iva'] . "','" . $numero_borrador . "','" . date('Y-m-d') . "', 'abierto', '" . $filac['total'] ."', '" . $filac['id_vendedor'] . "')";
$resnd = mysqli_query($conex, $sqlnd);
//idfactura
$id_factura = mysqli_insert_id($conex);

//obtengo los detalles del presupuesto
$sqld = "select * from presupuestos_det where id_presupuesto='$id_presupuesto'";
$resd = mysqli_query($conex, $sqld);
while ($filad = mysqli_fetch_array($resd)) {
    $sqlndd = "insert into facturas_det (
            id_factura,
            id_articulo,
            codigo_articulo,
            lote,
            descripcion,
            coste,
            univen,
            cantidad,
            precio_uni,
            dto,
            importe,
            iva,
            fabricante,
            codigo_fabricante,
            tipoa,
            quitar,
            linea,
            lorigen,
            idorigen
        ) values (
            '" . $id_factura . "',
            '" . $filad['id_articulo'] . "',
            '" . $filad['codigo_articulo'] . "',
            '" . $filad['lote'] . "',
            '" . $filad['descripcion'] . "',
            '" . $filad['coste'] . "',
            '" . $filad['univen'] . "',
            '" . $filad['cantidad'] . "',
            '" . $filad['precio_uni'] . "',
            '" . $filad['dto'] . "',
            '" . $filad['importe'] . "',
            '" . $filad['iva'] . "',
            '" . $filad['fabricante'] . "',
            '" . $filad['codigo_fabricante'] . "',
            '" . $filad['tipoa'] . "',
            '" . $filad['quitar'] . "',
            '" . $filad['linea'] . "',
            '" . $filad['lorigen'] . "',
            '" . $filad['idorigen'] . "'
        )";
    $resndd = mysqli_query($conex, $sqlndd);

}
//INSERTAR EN CONVERTIDOS
$sqlc = "insert into convertidos (id_factura,id_presupuesto) values ('$id_factura','$id_presupuesto')";
$resc = mysqli_query($conex, $sqlc);

$response = array();
if ($resnd) {
    $response['success'] = true;
} else {
    $response['success'] = false;
    $response['message'] = 'Error al insertar en la base de datos';
}
//devulelve la id del aviso creado
$response['id_factura'] = $id_factura;

echo json_encode($response);
?>