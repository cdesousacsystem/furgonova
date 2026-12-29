<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$detalle = json_decode($_POST['detalle'], true);
$tipo = $_POST['tipo'];
$id = $_POST['id'];
$iva = $_POST['iva'];

switch ($tipo) {
    case 'factura':
        $bd = "facturas";
        $bdet = "facturas_det";
        $idbd = "id_factura";
        $idbdet = "id_factura_det";
        break;
    case 'factura_r':
        $bd = "facturas_rect";
        $bdet = "facturas_rect_det";
        $idbd = "id_factura";
        $idbdet = "id_factura_det";
        break;
    case 'facturas_simplificada':
        $bd = "factura_simplificada";
        $bdet = "factura_simplificada_det";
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

$sqlInsertarDetalle = "INSERT INTO $bdet (
                                            $idbd,
                                            id_articulo,
                                            codigo_articulo,
                                            descripcion,
                                            coste,
                                            cantidad,
                                            precio_uni,
                                            dto,
                                            importe,
                                            iva
                                        ) VALUES (
                                            '$id',
                                            '" . $detalle['id_articulo'] . "',
                                            '" . $detalle['cod_articulo'] . "',
                                            '" . $detalle['descripcion'] . "',
                                            '" . $detalle['coste'] . "',
                                            '" . $detalle['cantidad'] . "',
                                            '" . $detalle['precio'] . "',
                                            '" . $detalle['dto'] . "',
                                            '" . $detalle['importe'] . "',
                                            '$iva'
                                        )";
$resultInsertarDetalle = $conex->query($sqlInsertarDetalle);

if ($resultInsertarDetalle) {
    echo json_encode(['success' => true, "tabla" => $bdet, "columna" => $idbd, "columna2" => $idbdet, "id" => $id]);
} else {
    echo json_encode(['success' => false, 'message' => $conex->error]);
}
