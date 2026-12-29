<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
require_once __DIR__ . '/../../includes/conex.php';
// Recoger datos del formulario
$numero_documento = $_POST['numero_documento'] ?? ''; // Valor por defecto si no se envía el número de documento
$fecha = $_POST['fecha'] ?? ""; // Valor por defecto si no se envía la fecha
$fecha_pago = $_POST['fecha_pago'] ?? ""; // Valor por defecto si no se envía la fecha de pago
$proveedor = $_POST['proveedor'] ?? ''; // Valor por defecto si no se envía el proveedor
$especialidad = $_POST['especialidad'] ?? ''; // Valor por defecto si no se envía la especialidad
$nif_cif = $_POST['nif_cif'] ?? ''; // Valor por defecto si no se envía el NIF/CIF
$concepto = $_POST['concepto'] ?? ''; // Valor por defecto si no se envía el concepto
$gasto_inversion = $_POST['gasto_inversion'] ?? 0; // Valor por defecto si no se envía el gasto de inversión
$fijo_variable = $_POST['fijo_variable'] ?? 0; // Valor por defecto si no se envía el tipo de gasto
$base_imponible = $_POST['base_imponible'] ?? 0; // Valor por defecto si no se envía la base imponible
$iva_porcentaje = $_POST['iva_porcentaje'];
$iva_valor = $_POST['iva_valor'] ?? 0; // Valor por defecto si no se envía el valor del IVA
$retencion_irpf_porcentaje = $_POST['ret_irpf_porcentaje'] ?? 0; // Valor por defecto si no se envía el porcentaje de retención de IRPF
$retencion_irpf_valor = $_POST['ret_irpf_valor'] ?? 0; // Valor por defecto si no se envía el valor de la retención de IRPF
$total_factura = $base_imponible + $iva_valor - $retencion_irpf_valor;
$total_irpf = $retencion_irpf_valor;
$metodo_pago = $_POST['metodo_pago'] ?? ''; // Valor por defecto si no se envía el método de pago
$pagado_por = $_POST['pagado_por'] ?? ''; // Valor por defecto si no se envía quién pagó
$estado = $_POST['estado'] ?? 'pendiente'; // Valor por defecto si no se envía el estado
// Insertar en la base de datos

$sql = "INSERT INTO facturas_proveedor (numero_documento, fecha, fecha_pago, proveedor, especialidad, nif_cif, concepto, gasto_inversion, fijo_variable, base_imponible, iva_porcentaje, iva_valor, ret_irpf_porcentaje, ret_irpf_valor, total_factura, total_irpf, metodo_pago, pagado_por, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conex->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'error' => $conex->error]);
    exit;
}

$stmt->bind_param(
    "sssiissssdddddddiss",
    $numero_documento,
    $fecha,
    $fecha_pago,
    $proveedor,
    $especialidad,
    $nif_cif,
    $concepto,
    $gasto_inversion,
    $fijo_variable,
    $base_imponible,
    $iva_porcentaje,
    $iva_valor,
    $retencion_irpf_porcentaje,
    $retencion_irpf_valor,
    $total_factura,
    $total_irpf,
    $metodo_pago,
    $pagado_por,
    $estado
);

if ($stmt->execute()) {
    $ultimoId = $stmt->insert_id;
    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
} else {
    echo json_encode(['success' => false, 'error' => $stmt->error]);
}