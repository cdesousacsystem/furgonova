<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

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
$tipoFiltro = isset($_GET['filtro']) && $_GET['filtro'] === 'factura' ? 'factura' : 'borrador';
$numberColumn = $tipoFiltro === 'factura' ? 'f.numero_factura' : 'f.numero_borrador';
$clientNameExpression = "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', cli.nombre, cli.apellidos)), ''), 'Sin asignar')";

$columnsByIndex = [
    0 => $numberColumn,
    1 => 'f.codigo_cliente',
    2 => $clientNameExpression,
    3 => 'f.total',
    4 => 'f.fecha',
    5 => 'f.estado',
    6 => 'f.id_factura'
];
$columnsByData = [
    'numero' => $numberColumn,
    'numero_borrador' => 'f.numero_borrador',
    'numero_factura' => 'f.numero_factura',
    'codigo_cliente' => 'f.codigo_cliente',
    'nombre_cliente' => $clientNameExpression,
    'total' => 'f.total',
    'fecha' => 'f.fecha',
    'estado' => 'f.estado',
    'id_factura' => 'f.id_factura'
];
$requestedColumn = isset($_GET['columns'][$orderColumnIndex]['data']) && is_string($_GET['columns'][$orderColumnIndex]['data'])
    ? $_GET['columns'][$orderColumnIndex]['data']
    : '';
$orderColumn = isset($columnsByData[$requestedColumn])
    ? $columnsByData[$requestedColumn]
    : ($columnsByIndex[$orderColumnIndex] ?? $numberColumn);

// Build WHERE clause
$idGeneral = intval($_SESSION['id_general'] ?? 0);
$typeCondition = $tipoFiltro === 'factura'
    ? 'f.numero_factura <> 0'
    : 'f.numero_factura = 0 AND f.numero_borrador <> 0';
$whereBase = "WHERE f.id_general = $idGeneral AND $typeCondition";
$where = $whereBase;
if (!empty($searchValue)) {
    $where .= " AND (
        f.numero_factura LIKE '%$searchValue%' OR
        f.numero_borrador LIKE '%$searchValue%' OR
        f.codigo_cliente LIKE '%$searchValue%' OR
        cli.nombre LIKE '%$searchValue%' OR
        cli.apellidos LIKE '%$searchValue%' OR
        CONCAT_WS(' ', cli.nombre, cli.apellidos) LIKE '%$searchValue%' OR
        f.total LIKE '%$searchValue%' OR
        f.fecha LIKE '%$searchValue%' OR
        DATE_FORMAT(f.fecha, '%d/%m/%Y') LIKE '%$searchValue%' OR
        f.estado LIKE '%$searchValue%'
    )";
}

// Get total records
$totalRecordsQuery = "SELECT COUNT(*) as total FROM facturas f $whereBase";
$totalRecordsResult = $conex->query($totalRecordsQuery);
$totalRecords = $totalRecordsResult ? intval($totalRecordsResult->fetch_assoc()['total']) : 0;

// Get filtered records
$totalFilteredQuery = "SELECT COUNT(*) as total
                       FROM facturas f
                       LEFT JOIN clientes cli ON cli.codigo_cliente = f.codigo_cliente
                       $where";
$totalFilteredResult = $conex->query($totalFilteredQuery);
$totalFiltered = $totalFilteredResult ? intval($totalFilteredResult->fetch_assoc()['total']) : 0;

$sql = "SELECT f.*, $numberColumn AS numero, $clientNameExpression AS nombre_cliente
        FROM facturas f
        LEFT JOIN clientes cli ON cli.codigo_cliente = f.codigo_cliente
        $where
        ORDER BY $orderColumn $orderDir
        LIMIT $start, $length";
$resultado = $conex->query($sql);

$data = array();

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $row['fecha'] = formatearFechaDmy($row['fecha']);
        if (isset($row['fecha_pedido'])) {
            $row['fecha_pedido'] = formatearFechaDmy($row['fecha_pedido']);
        }
        $row['total'] = number_format($row['total'], 2);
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
