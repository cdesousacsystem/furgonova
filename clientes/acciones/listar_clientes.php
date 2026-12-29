<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/deudas_clientes.php";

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

// Column mapping for ordering
$columnsByIndex = [
    0 => 'nombre',
    1 => 'apellidos',
    2 => 'cif',
    3 => 'direccion',
    4 => 'poblacion',
    5 => 'telefono',
    6 => 'movil',
    7 => 'email',
    8 => 'pagos_pendientes',
    9 => 'codigo_cliente'
];
$columnsByData = [
    'nombre' => 'nombre',
    'apellidos' => 'apellidos',
    'cif' => 'cif',
    'direccion' => 'direccion',
    'poblacion' => 'poblacion',
    'telefono' => 'telefono',
    'movil' => 'movil',
    'email' => 'email',
    'pagos_pendientes' => 'pagos_pendientes',
    'codigo_cliente' => 'codigo_cliente'
];
$requestedColumn = isset($_GET['columns'][$orderColumnIndex]['name'])
    && is_string($_GET['columns'][$orderColumnIndex]['name'])
    && $_GET['columns'][$orderColumnIndex]['name'] !== ''
        ? $_GET['columns'][$orderColumnIndex]['name']
        : (isset($_GET['columns'][$orderColumnIndex]['data']) && is_string($_GET['columns'][$orderColumnIndex]['data'])
            ? $_GET['columns'][$orderColumnIndex]['data']
            : '');
$orderBy = isset($columnsByData[$requestedColumn])
    ? $columnsByData[$requestedColumn]
    : ($columnsByIndex[$orderColumnIndex] ?? 'nombre');

// Total records
$sqlTotal = "SELECT COUNT(*) as total FROM clientes";
$resTotal = $conex->query($sqlTotal);
$rowTotal = $resTotal->fetch_assoc();
$recordsTotal = $rowTotal['total'];

// Filtering
$where = "";
if (!empty($searchValue)) {
    $where = "WHERE
        codigo_cliente LIKE '%$searchValue%' OR
        CONCAT_WS(' ', nombre, apellidos) LIKE '%$searchValue%' OR
        nombre LIKE '%$searchValue%' OR
        apellidos LIKE '%$searchValue%' OR
        cif LIKE '%$searchValue%' OR
        direccion LIKE '%$searchValue%' OR
        poblacion LIKE '%$searchValue%' OR
        telefono LIKE '%$searchValue%' OR
        movil LIKE '%$searchValue%' OR
        email LIKE '%$searchValue%' OR
        total_adeudado LIKE '%$searchValue%' OR
        pagos_realizados LIKE '%$searchValue%' OR
        pagos_pendientes LIKE '%$searchValue%'";
}

// Total filtered records
$sqlFiltered = "SELECT COUNT(*) as total FROM clientes $where";
$resFiltered = $conex->query($sqlFiltered);
$rowFiltered = $resFiltered->fetch_assoc();
$recordsFiltered = $rowFiltered['total'];

$sql = "SELECT * FROM clientes $where ORDER BY $orderBy $orderDir LIMIT $start, $length";
$resultado = $conex->query($sql);

$data = array();
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $resumenDeuda = recalcularDeudaPaciente($conex, $row['codigo_cliente']);
        $row['total_adeudado'] = $resumenDeuda['total_adeudado'];
        $row['pagos_realizados'] = $resumenDeuda['pagos_realizados'];
        $row['pagos_pendientes'] = $resumenDeuda['pagos_pendientes'];
        $data[] = $row;
    }
}
$conex->close();

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => intval($recordsTotal),
    "recordsFiltered" => intval($recordsFiltered),
    "data" => $data
]);
?>
