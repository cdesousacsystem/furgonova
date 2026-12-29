<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);
//control errores
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include("../../includes/conex.php");
//obtenemos la propuesta de tratamiento
$id_propuesta_tratamiento = $_REQUEST['id_propuesta_tratamiento'];
$sqlpro = "select * from propuestas_tratamiento where id_propuesta_tratamiento='$id_propuesta_tratamiento'";
$respro = mysqli_query($conex, $sqlpro);
$filapropuesta = mysqli_fetch_array($respro);
$cliente = $filapropuesta['codigo_cliente'];
//obtenemos la forma pago del cliente
$sqlcli = "select * from clientes where codigo_cliente='$cliente'";
$rescli = mysqli_query($conex, $sqlcli);
$filacli = mysqli_fetch_array($rescli);
$filapropuesta['forma_pago'] = $filacli['forma_pago'];
$total_iva = 0;
$total_base = 0;
//obtenemos los detalles de la propuesta de tratamiento
$sqldet = "select * from propuestas_tratamiento_det where id_propuesta_tratamiento ='$id_propuesta_tratamiento'";
$resdet = mysqli_query($conex, $sqldet);
//obtenemos valor el iva y vbase de los detalles de la propuesta de tratamiento, pero tenemos que buscar en la tabla articulos porque en la propuesta no vienen valores
while ($filadet = mysqli_fetch_array($resdet)) {
    $sqlart = "select * from articulos where id_articulo='" . $filadet['id_articulo'] . "'";
    $resart = mysqli_query($conex, $sqlart);
    $filaart = mysqli_fetch_array($resart);
    $iva = 0;
    $vbase = $filadet['cantidad'] * $filaart['pvp1'];
    $total_iva += ($vbase * $iva) / 100;
    $total_base += $vbase;
}
//obtenemos el ultimo numero de presupuesto para asignar el siguiente
$sqln = mysqli_query($conex, "select numero_presupuesto from presupuestos  where id_general='" . $_SESSION['id_general'] . "' order by numero_presupuesto desc limit 1");
$filan = mysqli_fetch_array($sqln);
if (!isset($filan['numero_presupuesto'])) {
    $filan['numero_presupuesto'] = 0;
}
$numero_presupuesto = $filan['numero_presupuesto'];
$numero_presupuesto++;
$sqlnd = "insert into presupuestos (origen,numero_presupuesto,fecha,codigo_cliente,nombre_cliente,cif_cliente,tel_cliente,dto,id_vendedor,iva,ejercicio_contable,estado,notas,total,id_general,vmat,vdto,viva,vbase)values('propuesta','$numero_presupuesto','" . date('Y-m-d') . "','$cliente','" . $filapropuesta['nombre_cliente'] . "','" . $filapropuesta['cif_cliente'] . "','" . $filapropuesta['tel_cliente'] . "','0','" . $filapropuesta['id_vendedor'] . "','0','" . $filapropuesta['ejercicio_contable'] . "','abierto','" . $filapropuesta['notas'] . "','" . ($total_base + $total_iva) . "','" . $_SESSION['id_general'] . "','$total_base','0','$total_iva','$total_base')";
$resnd = mysqli_query($conex, $sqlnd);
//idpresupuesto
$id_presupuesto = mysqli_insert_id($conex);

//insertamos los detalles del presupuesto iguales que los de la propuesta de tratamiento pero con los valores correspondientes con sus iva y vbase porque el presupuesto si los necesita
$sqldet = "select * from propuestas_tratamiento_det where id_propuesta_tratamiento ='$id_propuesta_tratamiento'";
$resdet = mysqli_query($conex, $sqldet);
while ($filadet = mysqli_fetch_array($resdet)) {
    $sqlart = "select * from articulos where id_articulo='" . $filadet['id_articulo'] . "'";
    $resart = mysqli_query($conex, $sqlart);
    $filaart = mysqli_fetch_array($resart);
    $vbase = $filadet['cantidad'] * $filaart['pvp1'];
    $sqlndet = "insert into presupuestos_det (
        id_presupuesto,id_articulo,codigo_articulo,descripcion,coste,cantidad,precio_uni,dto,importe,iva,
        `11`,`12`,`13`,`14`,`15`,`16`,`17`,`18`,
        `21`,`22`,`23`,`24`,`25`,`26`,`27`,`28`,
        `31`,`32`,`33`,`34`,`35`,`36`,`37`,`38`,
        `41`,`42`,`43`,`44`,`45`,`46`,`47`,`48`
    ) values (
        '$id_presupuesto','" . $filadet['id_articulo'] . "','" . $filadet['codigo_articulo'] . "','" . $filadet['descripcion'] . "',
        '0','" . $filadet['cantidad'] . "','" . $filaart['pvp1'] . "','0','$vbase','0',
        " . (int)$filadet['11'] . "," . (int)$filadet['12'] . "," . (int)$filadet['13'] . "," . (int)$filadet['14'] . ",
        " . (int)$filadet['15'] . "," . (int)$filadet['16'] . "," . (int)$filadet['17'] . "," . (int)$filadet['18'] . ",
        " . (int)$filadet['21'] . "," . (int)$filadet['22'] . "," . (int)$filadet['23'] . "," . (int)$filadet['24'] . ",
        " . (int)$filadet['25'] . "," . (int)$filadet['26'] . "," . (int)$filadet['27'] . "," . (int)$filadet['28'] . ",
        " . (int)$filadet['31'] . "," . (int)$filadet['32'] . "," . (int)$filadet['33'] . "," . (int)$filadet['34'] . ",
        " . (int)$filadet['35'] . "," . (int)$filadet['36'] . "," . (int)$filadet['37'] . "," . (int)$filadet['38'] . ",
        " . (int)$filadet['41'] . "," . (int)$filadet['42'] . "," . (int)$filadet['43'] . "," . (int)$filadet['44'] . ",
        " . (int)$filadet['45'] . "," . (int)$filadet['46'] . "," . (int)$filadet['47'] . "," . (int)$filadet['48'] . "
)";
    $resndet = mysqli_query($conex, $sqlndet);
}
//si se inserta bien el presupuesto y sus detalles, devolvemos json con el id del presupuesto para mostrarlo en pantalla
if ($resnd && $resndet) {
    echo json_encode(['success' => true, 'id_presupuesto' => $id_presupuesto]);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al crear el presupuesto.']);
}
?>