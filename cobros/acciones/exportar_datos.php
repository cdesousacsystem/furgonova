<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=cobros_exportados.csv');

require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexion: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$idGeneral = isset($_SESSION['id_general']) ? (int) $_SESSION['id_general'] : 0;
$busqueda = isset($_REQUEST['busqueda']) ? trim($_REQUEST['busqueda']) : '';
$filtroPaciente = isset($_REQUEST['filtro_paciente']) ? (int) $_REQUEST['filtro_paciente'] : 0;
$filtroEstado = isset($_REQUEST['filtro_estado']) ? trim($_REQUEST['filtro_estado']) : '';
$fechaInicio = isset($_REQUEST['fecha_inicio']) ? trim($_REQUEST['fecha_inicio']) : '';
$fechaFin = isset($_REQUEST['fecha_fin']) ? trim($_REQUEST['fecha_fin']) : '';
$filtroFormaPago = isset($_REQUEST['filtro_forma_pago']) ? trim($_REQUEST['filtro_forma_pago']) : '';

$where = "WHERE c.id_general = '$idGeneral' AND c.numero_cobro != 0";

if ($busqueda !== '') {
    $busqueda = $conexion->real_escape_string($busqueda);
    $where .= " AND (
        c.numero_cobro LIKE '%$busqueda%' OR
        c.codigo_cliente LIKE '%$busqueda%' OR
        cli.nombre LIKE '%$busqueda%' OR
        cli.apellidos LIKE '%$busqueda%' OR
        CONCAT(cli.nombre, ' ', cli.apellidos) LIKE '%$busqueda%' OR
        c.total LIKE '%$busqueda%' OR
        c.fecha LIKE '%$busqueda%' OR
        c.estado LIKE '%$busqueda%'
    )";
}

if ($filtroPaciente > 0) {
    $where .= " AND c.codigo_cliente = '$filtroPaciente'";
}

if ($filtroEstado === 'abierto' || $filtroEstado === 'cerrado') {
    $where .= " AND c.estado = '" . $conexion->real_escape_string($filtroEstado) . "'";
}

if ($filtroFormaPago !== '') {
    $where .= " AND c.forma_pago = '" . $conexion->real_escape_string($filtroFormaPago) . "'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)) {
    $where .= " AND c.fecha >= '" . $conexion->real_escape_string($fechaInicio) . "'";
}

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)) {
    $where .= " AND c.fecha <= '" . $conexion->real_escape_string($fechaFin) . "'";
}

$sql = "
    SELECT
        c.numero_cobro,
        c.codigo_cliente,
        CONCAT(
            COALESCE(cli.nombre, ''),
            ' ',
            COALESCE(cli.apellidos, '')
        ) AS nombre_cliente,
        c.total,
        c.fecha,
        c.estado,
        COALESCE(fp.nombre, '') AS nombre_forma_pago,
        CASE
            WHEN LEFT(c.origen, 3) = 'pt_' AND pt.numero_plan_tratamiento IS NOT NULL THEN CONCAT('Plan Tratamiento n.', pt.numero_plan_tratamiento)
            WHEN LEFT(c.origen, 2) = 'c_' THEN CONCAT('Cita n.', SUBSTRING_INDEX(c.origen, '_', -1))
            WHEN LEFT(c.origen, 2) = 'b_' THEN CONCAT('Bono ', COALESCE(b.nombre, SUBSTRING_INDEX(c.origen, '_', -1)))
            ELSE ''
        END AS cargo_origen
    FROM cobros c
    LEFT JOIN clientes cli ON cli.codigo_cliente = c.codigo_cliente
    LEFT JOIN formas_pago fp ON fp.forma_pago = c.forma_pago
    LEFT JOIN planes_tratamiento pt
        ON LEFT(c.origen, 3) = 'pt_'
        AND pt.id_plan_tratamiento = CAST(SUBSTRING_INDEX(c.origen, '_', -1) AS UNSIGNED)
    LEFT JOIN clientes_bonos cb
        ON LEFT(c.origen, 2) = 'b_'
        AND cb.id = CAST(SUBSTRING_INDEX(c.origen, '_', -1) AS UNSIGNED)
    LEFT JOIN bonos b ON b.id = cb.id_bono
    $where
    ORDER BY c.numero_cobro DESC
";

$resultado = $conexion->query($sql);
$output = fopen('php://output', 'w');

echo "\xEF\xBB\xBF";

fputcsv($output, [
    'numero',
    'codigo cliente',
    'nombre cliente',
    'valor',
    'fecha',
    'estado',
    'forma pago',
    'cargo'
], ';');

if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $nombreCliente = trim($fila['nombre_cliente']);
        if ($nombreCliente === '') {
            $nombreCliente = 'Sin Asignar';
        }

        fputcsv($output, [
            $fila['numero_cobro'],
            $fila['codigo_cliente'],
            $nombreCliente,
            number_format((float) $fila['total'], 2, ',', ''),
            $fila['fecha'],
            $fila['estado'],
            $fila['nombre_forma_pago'],
            $fila['cargo_origen']
        ], ';');
    }
}

fclose($output);
$conexion->close();
exit;
?>
