<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$detalle = json_decode($_POST['detalle'], true);
$tipo = $_POST['tipo'];
$id_detalle = $_POST['id_detalle'];

switch ($tipo) {
    case 'albaran':
        $bd = "albaranes";
        $bdet = "albaranes_det";
        $idbd = "id_albaran";
        $idbdet = "id_albaran_det";
        break;
    case 'aviso':
        $bd = "avisos";
        $bdet = "avisos_det";
        $idbd = "id_aviso";
        $idbdet = "id_aviso_det";
        break;
    case 'factura':
        $bd = "facturas";
        $bdet = "facturas_det";
        $idbd = "id_factura";
        $idbdet = "id_factura_det";
        break;
    case 'factura_b':
        $bd = "facturas_b";
        $bdet = "facturas_b_det";
        $idbd = "id_factura";
        $idbdet = "id_factura_det";
        break;
    case 'factura_r':
        $bd = "facturas_rect";
        $bdet = "facturas_rect_det";
        $idbd = "id_factura";
        $idbdet = "id_factura_det";
        break;
    case 'presupuesto':
        $bd = "presupuestos";
        $bdet = "presupuestos_det";
        $idbd = "id_presupuesto";
        $idbdet = "id_presupuesto_det";
        break;
    case 'planes_tratamiento':
        $bd = "planes_tratamiento";
        $bdet = "planes_tratamiento_det";
        $idbd = "id_plan_tratamiento";
        $idbdet = "id_plan_tratamiento_det";
        break;
    case 'propuestas_tratamiento':
        $bd = "propuestas_tratamiento";
        $bdet = "propuestas_tratamiento_det";
        $idbd = "id_plan_tratamiento";
        $idbdet = "id_plan_tratamiento_det";
        break;
    case 'cobro':
        $bd = "cobros";
        $bdet = "cobros_det";
        $idbd = "id_cobro";
        $idbdet = "id_cobro_det";
        break;
}

$sqlDet = "SELECT * FROM $bdet WHERE $idbdet = '$id_detalle'";
$resultDet = mysqli_query($conex, $sqlDet);
$rowDet = mysqli_fetch_array($resultDet);
$id_articulo = $rowDet['id_articulo'];
$cantidadOld = $rowDet['cantidad'];
$id = $rowDet[$idbd];
$id_origen = $rowDet['lorigen'];
$coste_old = $rowDet['coste'];
$importe_old = $rowDet['importe'];

// Preparar la consulta SQL para actualizar los datos
$sql = "UPDATE $bdet SET 
        codigo_articulo = '" . $detalle['cod_articulo'] . "',
        descripcion = '" . $detalle['descripcion'] . "',
        cantidad = '" . $detalle['cantidad'] . "',
        coste = '" . $detalle['coste'] . "',
        precio_uni = '" . $detalle['precio'] . "', 
        dto = '" . $detalle['descuento'] . "',
        importe = '" . $detalle['importe'] . "'
        WHERE $idbdet = '$id_detalle'";

$result = mysqli_query($conex, $sql);

if ($id_origen != '') {
    //ACTUALIZAMOS DETALLE PADRE
    $sqlPadre = "UPDATE $bdet SET 
                coste = coste - $coste_old + '" . $detalle['coste'] . "',
                precio_uni = precio_uni - $importe_old + '" . $detalle['importe'] . "',
                importe = importe - $importe_old + '" . $detalle['importe'] . "'
                WHERE linea = 0 AND idorigen = '$id_origen'";
    $resPadre = $conex->query($sqlPadre);
}

$cantidad = $detalle['cantidad'];

// Cerrar la conexión
$conex->close();


if ($result) {
    echo json_encode(['success' => true, "tabla" => $bdet, "columna" => $idbd, "columna2" => $idbdet, "id" => $id, "id_origen" => $id_origen]);
} else {
    echo json_encode(['success' => false, 'message' => $conex->error]);
}
?>
