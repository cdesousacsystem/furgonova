<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=facturas_proveedor_exportadas.csv');
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$numero_documento = isset($_REQUEST['numero_documento']) ? $_REQUEST['numero_documento'] : '';
$proveedor = isset($_REQUEST['proveedor']) ? $_REQUEST['proveedor'] : '';
$especialidad = isset($_REQUEST['especialidad']) ? $_REQUEST['especialidad'] : '';
$metodo_pago = isset($_REQUEST['metodo_pago']) ? $_REQUEST['metodo_pago'] : '';
$estado = isset($_REQUEST['estado']) ? $_REQUEST['estado'] : '';
$gasto_inversion = isset($_REQUEST['gasto_inversion']) ? $_REQUEST['gasto_inversion'] : '';
$fijo_variable = isset($_REQUEST['fijo_variable']) ? $_REQUEST['fijo_variable'] : '';
$fecha_inicio = isset($_REQUEST['fecha_inicio']) ? $_REQUEST['fecha_inicio'] : '';
$fecha_fin = isset($_REQUEST['fecha_fin']) ? $_REQUEST['fecha_fin'] : '';

$where = [];

if (!empty($numero_documento)) {
    $where[] = "numero_documento LIKE '%" . $conexion->real_escape_string($numero_documento) . "%'";
}

if (!empty($proveedor)) {
    $where[] = "proveedor = '" . $conexion->real_escape_string($proveedor) . "'";
}

if (!empty($especialidad)) {
    $where[] = "especialidad = '" . $conexion->real_escape_string($especialidad) . "'";
}

if (!empty($metodo_pago)) {
    $where[] = "metodo_pago = '" . $conexion->real_escape_string($metodo_pago) . "'";
}

if (!empty($estado)) {
    $where[] = "estado = '" . $conexion->real_escape_string($estado) . "'";
}

if (!empty($gasto_inversion)) {
    $where[] = "gasto_inversion = '" . $conexion->real_escape_string($gasto_inversion) . "'";
}

if (!empty($fijo_variable)) {
    $where[] = "fijo_variable = '" . $conexion->real_escape_string($fijo_variable) . "'";
}

if (!empty($fecha_inicio) && !empty($fecha_fin)) {
    $where[] = "fecha BETWEEN '" . $conexion->real_escape_string($fecha_inicio) . " 00:00:00' AND '" . $conexion->real_escape_string($fecha_fin) . " 23:59:59'";
}

$sql = "SELECT 
    id, fecha, gasto_inversion, numero_documento, nif_cif, proveedor, concepto, fijo_variable,
    base_imponible, iva_porcentaje, iva_valor, ret_irpf_porcentaje, ret_irpf_valor,
    total_factura, total_irpf, fecha_pago, metodo_pago, pagado_por, especialidad, estado
    FROM facturas_proveedor";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$resultado = $conexion->query($sql);

$output = fopen('php://output', 'w');

echo "\xEF\xBB\xBF";

fputcsv($output, [
    'id', 'fecha', 'gasto_inversion', 'numero_documento', 'nif_cif', 'proveedor', 'concepto',
    'fijo_variable', 'base_imponible', 'iva_porcentaje', 'iva_valor', 'ret_irpf_porcentaje',
    'ret_irpf_valor', 'total_factura', 'total_irpf', 'fecha_pago', 'metodo_pago', 'pagado_por',
    'especialidad', 'estado'
], ';');

while ($fila = $resultado->fetch_assoc()) {
    $fila['base_imponible'] = number_format((float)$fila['base_imponible'], 2, ',', '');
    $fila['iva_valor'] = number_format((float)$fila['iva_valor'], 2, ',', '');
    $fila['ret_irpf_porcentaje'] = number_format((float)$fila['ret_irpf_porcentaje'], 2, ',', '');
    $fila['ret_irpf_valor'] = number_format((float)$fila['ret_irpf_valor'], 2, ',', '');
    $fila['total_factura'] = number_format((float)$fila['total_factura'], 2, ',', '');
    $fila['total_irpf'] = number_format((float)$fila['total_irpf'], 2, ',', '');

    fputcsv($output, $fila, ';');
}

fclose($output);
exit;
