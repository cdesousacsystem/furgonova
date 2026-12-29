<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
//obtenemos el filtro de estado si se envía
$filtro_estado = isset($_GET['filtro_estado']) ? trim((string)$_GET['filtro_estado']) : 'todos';
$filtro_proveedor = isset($_GET['filtro_proveedor']) ? intval($_GET['filtro_proveedor']) : 0;
$filtro_fecha_inicio = isset($_GET['filtro_fecha_inicio']) ? $_GET['filtro_fecha_inicio'] : '';
$filtro_fecha_fin = isset($_GET['filtro_fecha_fin']) ? $_GET['filtro_fecha_fin'] : '';
$filtro_especialidad = isset($_GET['filtro_especialidad']) ? intval($_GET['filtro_especialidad']) : 0;
$filtro_gasto_inversion = isset($_GET['filtro_gasto_inversion']) ? trim((string)$_GET['filtro_gasto_inversion']) : 'todos';
$filtro_fijo_variable = isset($_GET['filtro_fijo_variable']) ? trim((string)$_GET['filtro_fijo_variable']) : 'todos';
// DataTables parameters
$draw = isset($_GET['draw']) ? intval($_GET['draw']) : 0;
$start = isset($_GET['start']) ? max(0, intval($_GET['start'])) : 0;
$length = isset($_GET['length']) ? intval($_GET['length']) : 10;
$length = $length > 0 ? min($length, 500) : 10;
$searchValue = isset($_GET['search']['value']) && is_scalar($_GET['search']['value'])
    ? $conex->real_escape_string(trim((string)$_GET['search']['value']))
    : '';
$orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
$orderDir = isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc' ? 'ASC' : 'DESC';

$columnsByIndex = [
    0 => 'fp.numero_documento',
    1 => 'fp.fecha',
    2 => 'fp.gasto_inversion',
    3 => 'fp.nif_cif',
    4 => 'p.nombre_fiscal',
    5 => 'fp.concepto',
    6 => 'fp.fijo_variable',
    7 => 'fp.base_imponible',
    8 => 'fp.iva_porcentaje',
    9 => 'fp.iva_valor',
    10 => 'fp.ret_irpf_porcentaje',
    11 => 'fp.ret_irpf_valor',
    12 => 'fp.total_factura',
    13 => 'fp.metodo_pago',
    14 => 'fp.pagado_por',
    15 => 'fp.especialidad',
    16 => 'fp.estado',
    17 => 'fp.id'
];
$columnsByData = [
    'numero_documento' => 'fp.numero_documento',
    'fecha' => 'fp.fecha',
    'gasto_inversion' => 'fp.gasto_inversion',
    'nif_cif' => 'fp.nif_cif',
    'nombre_proveedor' => 'p.nombre_fiscal',
    'concepto' => 'fp.concepto',
    'fijo_variable' => 'fp.fijo_variable',
    'base_imponible' => 'fp.base_imponible',
    'iva_porcentaje' => 'fp.iva_porcentaje',
    'iva_valor' => 'fp.iva_valor',
    'ret_irpf_porcentaje' => 'fp.ret_irpf_porcentaje',
    'ret_irpf_valor' => 'fp.ret_irpf_valor',
    'total_factura' => 'fp.total_factura',
    'metodo_pago' => 'fp.metodo_pago',
    'pagado_por' => 'fp.pagado_por',
    'especialidad' => 'fp.especialidad',
    'estado' => 'fp.estado',
    'id' => 'fp.id'
];
$requestedColumn = isset($_GET['columns'][$orderColumnIndex]['name'])
    && is_string($_GET['columns'][$orderColumnIndex]['name'])
    && $_GET['columns'][$orderColumnIndex]['name'] !== ''
        ? $_GET['columns'][$orderColumnIndex]['name']
        : (isset($_GET['columns'][$orderColumnIndex]['data']) && is_string($_GET['columns'][$orderColumnIndex]['data'])
            ? $_GET['columns'][$orderColumnIndex]['data']
            : '');
$orderColumn = isset($columnsByData[$requestedColumn])
    ? $columnsByData[$requestedColumn]
    : ($columnsByIndex[$orderColumnIndex] ?? 'fp.fecha');

// Build WHERE clause
$where = "WHERE 1=1";
if ($filtro_estado !== 'todos') {
    $where .= " AND fp.estado = '" . $conex->real_escape_string($filtro_estado) . "'";
}
if ($filtro_proveedor > 0) {
    $where .= " AND fp.proveedor = $filtro_proveedor";
}
if ($filtro_especialidad > 0) {
    $where .= " AND fp.especialidad = $filtro_especialidad";
}
if (is_string($filtro_fecha_inicio) && is_string($filtro_fecha_fin)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtro_fecha_inicio)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtro_fecha_fin)) {
    $where .= " AND DATE(fp.fecha) BETWEEN '" . $conex->real_escape_string($filtro_fecha_inicio)
        . "' AND '" . $conex->real_escape_string($filtro_fecha_fin) . "'";
}
if ($filtro_gasto_inversion !== 'todos') {
    $where .= " AND fp.gasto_inversion = '" . $conex->real_escape_string($filtro_gasto_inversion) . "'";
}
if ($filtro_fijo_variable !== 'todos') {
    $where .= " AND fp.fijo_variable = '" . $conex->real_escape_string($filtro_fijo_variable) . "'";
}
if (!empty($searchValue)) {
    $where .= " AND (
    fp.fecha LIKE '%$searchValue%' OR
    DATE_FORMAT(fp.fecha, '%d/%m/%Y') LIKE '%$searchValue%' OR
    fp.gasto_inversion LIKE '%$searchValue%' OR
    fp.numero_documento LIKE '%$searchValue%' OR
    fp.nif_cif LIKE '%$searchValue%' OR
    fp.proveedor LIKE '%$searchValue%' OR
    p.nombre_fiscal LIKE '%$searchValue%' OR
    fp.concepto LIKE '%$searchValue%' OR
    fp.fijo_variable LIKE '%$searchValue%' OR
    fp.base_imponible LIKE '%$searchValue%' OR
    fp.iva_porcentaje LIKE '%$searchValue%' OR
    fp.iva_valor LIKE '%$searchValue%' OR
    fp.ret_irpf_porcentaje LIKE '%$searchValue%' OR
    fp.ret_irpf_valor LIKE '%$searchValue%' OR
    fp.total_factura LIKE '%$searchValue%' OR
    fp.metodo_pago LIKE '%$searchValue%' OR
    fp.pagado_por LIKE '%$searchValue%' OR
    fp.especialidad LIKE '%$searchValue%' OR
    fp.estado LIKE '%$searchValue%'
    )";
}

// Get total records
$totalRecordsQuery = "SELECT COUNT(*) as total FROM facturas_proveedor";
$totalRecordsResult = $conex->query($totalRecordsQuery);
$totalRecords = $totalRecordsResult->fetch_assoc()['total'];

// Get filtered records
$totalFilteredQuery = "SELECT COUNT(*) as total
                       FROM facturas_proveedor fp
                       LEFT JOIN proveedores p ON fp.proveedor = p.id
                       $where";
$totalFilteredResult = $conex->query($totalFilteredQuery);
$totalFiltered = $totalFilteredResult->fetch_assoc()['total'];

    // Main data query
$sql = "SELECT fp.*, p.nombre_fiscal as nombre_proveedor
        FROM facturas_proveedor fp
        LEFT JOIN proveedores p ON fp.proveedor = p.id
        $where
        ORDER BY $orderColumn $orderDir
        LIMIT $start, $length";
$resultado = $conex->query($sql);


$data = array();

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = $row;
    }
}
$conex->close();

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => intval($totalRecords),
    "recordsFiltered" => intval($totalFiltered),
    "data" => $data
]);
?>
