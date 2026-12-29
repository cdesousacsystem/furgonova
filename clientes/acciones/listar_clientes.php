<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

header('Content-Type: application/json; charset=utf-8');

// Parámetros de DataTables (serverSide)
$draw = (int)($_GET['draw'] ?? 0);
$start = max(0, (int)($_GET['start'] ?? 0));
$length = (int)($_GET['length'] ?? 10);
$length = $length > 0 ? min($length, 500) : 10;
$busqueda = isset($_GET['search']['value']) && is_scalar($_GET['search']['value']) ? trim((string)$_GET['search']['value']) : '';

// Columnas ordenables: nombre de la columna en DataTables => expresión SQL
$ordenables = [
    'nombre' => 'c.nombre',
    'apellidos' => 'c.apellidos',
    'cif' => 'c.cif',
    'direccion' => 'c.direccion',
    'poblacion' => 'c.poblacion',
    'telefono' => 'c.telefono',
    'movil' => 'c.movil',
    'email' => 'c.email',
    'num_conductores' => 'num_conductores',
    'codigo_cliente' => 'c.codigo_cliente',
];
$indiceOrden = (int)($_GET['order'][0]['column'] ?? 0);
$columnaPedida = $_GET['columns'][$indiceOrden]['name'] ?? '';
if (!is_string($columnaPedida) || $columnaPedida === '') {
    $columnaPedida = $_GET['columns'][$indiceOrden]['data'] ?? '';
}
$ordenarPor = $ordenables[is_string($columnaPedida) ? $columnaPedida : ''] ?? 'c.nombre';
$direccion = strtolower($_GET['order'][0]['dir'] ?? '') === 'desc' ? 'DESC' : 'ASC';

$recordsTotal = (int)$conex->query("SELECT COUNT(*) FROM clientes")->fetch_row()[0];

$where = '';
$parametros = [];
if ($busqueda !== '') {
    $camposBusqueda = ["CONCAT_WS(' ', c.nombre, c.apellidos)", 'c.cif', 'c.direccion', 'c.poblacion',
        'c.telefono', 'c.movil', 'c.email', 'c.nacionalidad'];
    $condiciones = array_map(fn($campo) => "$campo LIKE ?", $camposBusqueda);
    // También encuentra al cliente por el nombre o el documento de uno de sus conductores.
    $condiciones[] = "EXISTS (SELECT 1 FROM clientes_conductores cc WHERE cc.codigo_cliente = c.codigo_cliente
                              AND (CONCAT_WS(' ', cc.nombre, cc.apellidos) LIKE ? OR cc.documento LIKE ?))";
    $condiciones[] = 'c.codigo_cliente = ?';
    $where = 'WHERE ' . implode(' OR ', $condiciones);
    $patron = '%' . $busqueda . '%';
    $parametros = array_merge(array_fill(0, count($camposBusqueda) + 2, $patron), [$busqueda]);
}

/** Ejecuta una consulta preparada con todos los parámetros como texto. */
function consultar(mysqli $conex, string $sql, array $parametros): mysqli_result
{
    $stmt = $conex->prepare($sql);
    if ($parametros) {
        $stmt->bind_param(str_repeat('s', count($parametros)), ...$parametros);
    }
    $stmt->execute();
    return $stmt->get_result();
}

$recordsFiltered = (int)consultar($conex, "SELECT COUNT(*) FROM clientes c $where", $parametros)->fetch_row()[0];

$sql = "SELECT c.codigo_cliente, c.nombre, c.apellidos, c.tipo_documento, c.cif, c.direccion, c.poblacion,
               c.telefono, c.movil, c.email, c.bloquear_ventas,
               (SELECT COUNT(*) FROM clientes_conductores cc
                 WHERE cc.codigo_cliente = c.codigo_cliente AND cc.activo = 1) AS num_conductores
          FROM clientes c
          $where
      ORDER BY $ordenarPor $direccion
         LIMIT $start, $length";
$data = consultar($conex, $sql, $parametros)->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'draw' => $draw,
    'recordsTotal' => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data' => $data,
]);
