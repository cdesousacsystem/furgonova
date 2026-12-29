<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// ini_set('error_reporting', E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$tipo = $_POST['tipo'];
$id = $_POST['id'];
$iva = $_POST['iva'];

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

$total_materiales = 0;
$total_descuentos = 0;
$base_imponible = 0;
$iva_importe = 0;
$total_con_iva = 0;

$sqlDetalles = "SELECT * FROM $bdet WHERE $idbd = '$id'";
$resultadoDetalles = $conex->query($sqlDetalles);

while ($filaDetalles = $resultadoDetalles->fetch_assoc()) {
    // Calcular descuento de la lÃ­nea
    $descuento_linea = ($filaDetalles['cantidad'] * $filaDetalles['precio_uni']) * ($filaDetalles['dto'] / 100);
    $total_descuentos += $descuento_linea;

        $total_materiales += $filaDetalles['precio_uni']*$filaDetalles['cantidad'];
}

$base_imponible = ($total_materiales)-$total_descuentos;

$iva_importe = $base_imponible * ($iva / 100);


$total_con_iva = $base_imponible + $iva_importe;

echo json_encode([
    "total_materiales" => $total_materiales,
    "total_descuentos" => $total_descuentos,
    "base_imponible" => $base_imponible,
    "iva" => $iva_importe,
    "total" => $total_con_iva
]);
