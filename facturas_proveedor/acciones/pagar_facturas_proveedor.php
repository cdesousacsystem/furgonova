<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . '/../../includes/conex.php';
if (!isset($_POST['ids'])) {
    echo json_encode(['success' => false, 'error' => 'No se han proporcionado facturas para pagar.']);
    exit;
}
$idsFacturas = $_POST['ids'];
$idsFacturas = array_map('intval', $idsFacturas);
$idsFacturasString = implode(',', $idsFacturas);
$fechaPago = date('Y-m-d');
$sql = "UPDATE facturas_proveedor SET estado = 'pagada', fecha_pago = '$fechaPago' WHERE id IN ($idsFacturasString)";
if ($conex->query($sql) === TRUE) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conex->error]);
}