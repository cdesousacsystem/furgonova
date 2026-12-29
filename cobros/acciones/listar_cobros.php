<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}

mysqli_set_charset($conex, "utf8");

// Parámetros de DataTables
$draw = isset($_GET['draw']) ? intval($_GET['draw']) : 0;
$start = isset($_GET['start']) ? max(0, intval($_GET['start'])) : 0;
$length = isset($_GET['length']) ? intval($_GET['length']) : 10;
$length = $length > 0 ? min($length, 500) : 10;
$searchValue = isset($_GET['search']['value']) && is_scalar($_GET['search']['value'])
    ? $conex->real_escape_string(trim((string)$_GET['search']['value']))
    : '';
$orderColumnIndex = isset($_GET['order'][0]['column']) ? intval($_GET['order'][0]['column']) : 0;
$orderDir = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'ASC' : 'DESC';

$filtroPaciente = isset($_GET['filtro_paciente']) ? (int) $_GET['filtro_paciente'] : 0;
$filtroEstado = isset($_GET['filtro_estado']) ? trim($_GET['filtro_estado']) : '';
$fechaInicio = isset($_GET['fecha_inicio']) ? trim($_GET['fecha_inicio']) : '';
$fechaFin = isset($_GET['fecha_fin']) ? trim($_GET['fecha_fin']) : '';
$formaPago = isset($_GET['filtro_forma_pago']) ? trim($_GET['filtro_forma_pago']) : '';

// Columnas permitidas para ordenar
$columnsByIndex = [
    0 => 'c.numero_cobro',
    1 => 'c.codigo_cliente',
    2 => "CONCAT_WS(' ', cli.nombre, cli.apellidos)",
    3 => 'c.total',
    4 => 'fp.nombre',
    5 => 'c.fecha',
    6 => 'c.estado',
    7 => 'c.id_cobro'
];
$columnsByData = [
    'numero' => 'c.numero_cobro',
    'numero_cobro' => 'c.numero_cobro',
    'codigo_cliente' => 'c.codigo_cliente',
    'nombre_cliente' => $columnsByIndex[2],
    'total' => 'c.total',
    'forma_pago' => 'fp.nombre',
    'fecha' => 'c.fecha',
    'estado' => 'c.estado',
    'id_cobro' => 'c.id_cobro'
];
$requestedColumn = isset($_GET['columns'][$orderColumnIndex]['data']) && is_string($_GET['columns'][$orderColumnIndex]['data'])
    ? $_GET['columns'][$orderColumnIndex]['data']
    : '';
$orderColumn = isset($columnsByData[$requestedColumn])
    ? $columnsByData[$requestedColumn]
    : ($columnsByIndex[$orderColumnIndex] ?? 'c.numero_cobro');

// Construcción del WHERE
$idGeneral = (int) ($_SESSION['id_general'] ?? 0);
$where = "WHERE c.id_general = '$idGeneral'";

if ($searchValue !== '') {
    $where .= " AND (
        c.numero_cobro LIKE '%$searchValue%' OR
        c.codigo_cliente LIKE '%$searchValue%' OR
        cli.nombre LIKE '%$searchValue%' OR
        cli.apellidos LIKE '%$searchValue%' OR
        CONCAT(cli.nombre, ' ', cli.apellidos) LIKE '%$searchValue%' OR
        c.total LIKE '%$searchValue%' OR
        fp.nombre LIKE '%$searchValue%' OR
        c.fecha LIKE '%$searchValue%' OR
        DATE_FORMAT(c.fecha, '%d/%m/%Y') LIKE '%$searchValue%' OR
        c.estado LIKE '%$searchValue%'
    )";
}

if ($filtroPaciente > 0) {
    $where .= " AND c.codigo_cliente = '$filtroPaciente'";
}

if ($filtroEstado === 'abierto' || $filtroEstado === 'cerrado') {
    $filtroEstado = $conex->real_escape_string($filtroEstado);
    $where .= " AND c.estado = '$filtroEstado'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
    $fechaInicio = $conex->real_escape_string($fechaInicio);
    $where .= " AND c.fecha >= '$fechaInicio'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
    $fechaFin = $conex->real_escape_string($fechaFin);
    $where .= " AND c.fecha <= '$fechaFin'";
}

if ($formaPago !== '') {
    $formaPago = $conex->real_escape_string($formaPago);
    $where .= " AND c.forma_pago = '$formaPago'";
}

// Total de registros
$totalRecordsQuery = "
    SELECT COUNT(*) AS total
    FROM cobros c
    WHERE c.id_general = '$idGeneral'
      AND c.numero_cobro != 0
";

$totalRecordsResult = $conex->query($totalRecordsQuery);
$totalRecords = $totalRecordsResult
    ? (int) $totalRecordsResult->fetch_assoc()['total']
    : 0;

// Total de registros filtrados
$totalFilteredQuery = "
    SELECT COUNT(*) AS total
    FROM cobros c

    LEFT JOIN clientes cli
        ON cli.codigo_cliente = c.codigo_cliente

    LEFT JOIN formas_pago fp
        ON fp.forma_pago = c.forma_pago

    $where
    AND c.numero_cobro != 0
";

$totalFilteredResult = $conex->query($totalFilteredQuery);
$totalFiltered = $totalFilteredResult
    ? (int) $totalFilteredResult->fetch_assoc()['total']
    : 0;

// Consulta principal
$sql = "
    SELECT
        c.*,
        c.numero_cobro AS numero,

        CONCAT(
            COALESCE(cli.nombre, ''),
            ' ',
            COALESCE(cli.apellidos, '')
        ) AS nombre_cliente,

        COALESCE(fp.nombre, 'Sin asignar') AS nombre_forma_pago,
        f.id_factura AS id_factura_asociada,
        f.numero_borrador AS numero_borrador_factura,
        f.numero_factura,
        f.estado AS estado_factura

    FROM cobros c

    LEFT JOIN clientes cli
        ON cli.codigo_cliente = c.codigo_cliente

    LEFT JOIN formas_pago fp
        ON fp.forma_pago = c.forma_pago

    LEFT JOIN (
        SELECT origen, MAX(id_factura) AS id_factura
        FROM facturas
        WHERE origen LIKE 'cobro\_%'
        GROUP BY origen
    ) ultima_factura
        ON ultima_factura.origen = CONCAT('cobro_', c.id_cobro)

    LEFT JOIN facturas f
        ON f.id_factura = ultima_factura.id_factura

    $where
    AND c.numero_cobro != 0

    ORDER BY $orderColumn $orderDir
    LIMIT $start, $length
";

$resultado = $conex->query($sql);

$data = [];

if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $nombreCliente = trim($row['nombre_cliente']);

        if ($nombreCliente === '') {
            $nombreCliente = 'Sin asignar';
        }

        $row['fecha'] = formatearFechaDmy($row['fecha']);

        if (isset($row['fecha_pedido'])) {
            $row['fecha_pedido'] = formatearFechaDmy($row['fecha_pedido']);
        }

        $row['total'] = number_format($row['total'], 2);
        $row['nombre_cliente'] = $nombreCliente;

        // Sustituimos el identificador por el nombre de la forma de pago
        $row['forma_pago'] = $row['nombre_forma_pago'];

        unset($row['nombre_forma_pago']);

        $data[] = $row;
    }
}

$conex->close();

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $totalRecords,
    "recordsFiltered" => $totalFiltered,
    "data" => $data
]);
?>
