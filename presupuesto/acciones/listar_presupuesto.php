<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// DataTables parameters
$draw = isset($_GET['draw']) ? intval($_GET['draw']) : 0;
$start = isset($_GET['start']) ? max(0, intval($_GET['start'])) : 0;
$length = isset($_GET['length']) ? intval($_GET['length']) : 10;
$length = $length > 0 ? min($length, 500) : 10;
$search = isset($_GET['search']['value']) && is_scalar($_GET['search']['value'])
    ? $conexion->real_escape_string(trim((string)$_GET['search']['value']))
    : '';
$orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
$orderDir = isset($_GET['order'][0]['dir']) && strtolower($_GET['order'][0]['dir']) === 'asc' ? 'ASC' : 'DESC';

// columnas de la tabla para realizar la busqueda y ordenamiento
$columnsByIndex = [
    0 => 'p.numero_presupuesto',
    1 => 'p.codigo_cliente',
    2 => "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', c.nombre, c.apellidos)), ''), p.nombre_cliente, '')",
    3 => 'p.total',
    4 => 'p.fecha',
    5 => 'p.estado',
    6 => 'p.id_presupuesto'
];
$columnsByData = [
    'numero_presupuesto' => 'p.numero_presupuesto',
    'codigo_cliente' => 'p.codigo_cliente',
    'nombre_fiscal_cliente' => $columnsByIndex[2],
    'total' => 'p.total',
    'fecha' => 'p.fecha',
    'estado' => 'p.estado',
    'id_presupuesto' => 'p.id_presupuesto'
];
$requestedColumn = isset($_GET['columns'][$orderColumnIndex]['data']) && is_string($_GET['columns'][$orderColumnIndex]['data'])
    ? $_GET['columns'][$orderColumnIndex]['data']
    : '';
$orderColumn = isset($columnsByData[$requestedColumn])
    ? $columnsByData[$requestedColumn]
    : ($columnsByIndex[$orderColumnIndex] ?? 'p.numero_presupuesto');

// filtros de busqueda
$idGeneral = intval($_SESSION['id_general'] ?? 0);
$whereBase = "WHERE p.id_general = $idGeneral";
$where = $whereBase;
if ($search != '') {
    $where .= " AND (
        p.numero_presupuesto LIKE '%$search%' OR
        p.codigo_cliente LIKE '%$search%' OR
        c.nombre LIKE '%$search%' OR
        c.apellidos LIKE '%$search%' OR
        CONCAT_WS(' ', c.nombre, c.apellidos) LIKE '%$search%' OR
        p.nombre_cliente LIKE '%$search%' OR
        p.total LIKE '%$search%' OR
        p.fecha LIKE '%$search%' OR
        DATE_FORMAT(p.fecha, '%d/%m/%Y') LIKE '%$search%' OR
        p.estado LIKE '%$search%'
    )";
}

// Total registros
$sqlTotal = "SELECT COUNT(*) as total FROM presupuestos p $whereBase";
$resTotal = $conexion->query($sqlTotal);
$totalData = $resTotal ? intval($resTotal->fetch_assoc()['total']) : 0;

$sqlFiltered = "SELECT COUNT(*) as total FROM presupuestos p LEFT JOIN clientes c ON p.codigo_cliente = c.codigo_cliente $where";
$resFiltered = $conexion->query($sqlFiltered);
$totalFiltered = $resFiltered ? intval($resFiltered->fetch_assoc()['total']) : 0;

// consulta principal con limite y orden
$sql = "SELECT 
    p.*, fac.numero_borrador,
    COALESCE(NULLIF(TRIM(CONCAT_WS(' ', c.nombre, c.apellidos)), ''), p.nombre_cliente, '') AS nombre_fiscal_cliente,
    CASE WHEN conv.id_factura IS NOT NULL THEN 1 ELSE 0 END as tiene_factura,
    fac.numero_factura
    FROM presupuestos p
    LEFT JOIN clientes c ON p.codigo_cliente = c.codigo_cliente
    LEFT JOIN convertidos conv ON p.id_presupuesto = conv.id_presupuesto
    LEFT JOIN facturas fac ON conv.id_factura = fac.id_factura
    $where
    ORDER BY $orderColumn $orderDir
    LIMIT $start, $length";
$resultado = $conexion->query($sql);
// echo $sql;
$data = array();
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $row['fecha'] = formatearFechaDmy($row['fecha']);
        if (isset($row['fecha_pedido'])) {
            $row['fecha_pedido'] = formatearFechaDmy($row['fecha_pedido']);
        }
        if (isset($row['fecha_entrega'])) {
            $row['fecha_entrega'] = formatearFechaDmy($row['fecha_entrega']);
        }
        $row['total'] = number_format($row['total'], 2);
        $data[] = $row;
    }
}
$conexion->close();

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $totalData,
    "recordsFiltered" => $totalFiltered,
    "data" => $data
]);
?>
