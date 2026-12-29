<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

function tableColumns($conex, $table)
{
    $columns = [];
    $result = $conex->query("SHOW COLUMNS FROM `$table`");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }

    return $columns;
}

function sqlValue($conex, $value)
{
    if ($value === null) {
        return "NULL";
    }

    return "'" . $conex->real_escape_string($value) . "'";
}

function obtenerFacturaAsociadaCobro($conex, $idCobro)
{
    $origen = 'cobro_' . $idCobro;
    $stmt = $conex->prepare(
        'SELECT id_factura, numero_borrador, numero_factura, estado
         FROM facturas
         WHERE origen = ?
         ORDER BY id_factura DESC
         LIMIT 1'
    );
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $origen);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $factura = $resultado ? $resultado->fetch_assoc() : null;
    $stmt->close();

    return $factura;
}

function respuestaFacturaCobro($factura, $existente)
{
    return [
        'success' => true,
        'existente' => $existente,
        'id_factura' => (int) $factura['id_factura'],
        'numero_borrador' => (int) $factura['numero_borrador'],
        'numero_factura' => (string) $factura['numero_factura'],
        'estado_factura' => (string) $factura['estado'],
    ];
}

function liberarBloqueoFacturaCobro($conex, $nombreBloqueo)
{
    $stmt = $conex->prepare('SELECT RELEASE_LOCK(?)');
    if ($stmt) {
        $stmt->bind_param('s', $nombreBloqueo);
        $stmt->execute();
        $stmt->close();
    }
}

$idCobro = isset($_POST['id_cobro']) ? (int) $_POST['id_cobro'] : 0;
if ($idCobro <= 0) {
    echo json_encode(['success' => false, 'message' => 'No se ha indicado el cobro.']);
    exit;
}

$stmtCobro = $conex->prepare('SELECT * FROM cobros WHERE id_cobro = ? LIMIT 1');
$stmtCobro->bind_param('i', $idCobro);
$stmtCobro->execute();
$resultadoCobro = $stmtCobro->get_result();
$cobro = $resultadoCobro ? $resultadoCobro->fetch_assoc() : null;
$stmtCobro->close();

if (!$cobro) {
    echo json_encode(['success' => false, 'message' => 'Cobro no encontrado.']);
    exit;
}

$nombreBloqueo = 'generar_factura_cobro_' . $idCobro;
$stmtBloqueo = $conex->prepare('SELECT GET_LOCK(?, 10) AS bloqueado');
$stmtBloqueo->bind_param('s', $nombreBloqueo);
$stmtBloqueo->execute();
$resultadoBloqueo = $stmtBloqueo->get_result();
$filaBloqueo = $resultadoBloqueo ? $resultadoBloqueo->fetch_assoc() : null;
$stmtBloqueo->close();

if ((int) ($filaBloqueo['bloqueado'] ?? 0) !== 1) {
    echo json_encode([
        'success' => false,
        'message' => 'No se pudo completar la generación de la factura.',
    ]);
    exit;
}

$facturaExistente = obtenerFacturaAsociadaCobro($conex, $idCobro);
if ($facturaExistente) {
    liberarBloqueoFacturaCobro($conex, $nombreBloqueo);
    echo json_encode(respuestaFacturaCobro($facturaExistente, true));
    exit;
}

if (($cobro['estado'] ?? '') !== 'cerrado') {
    liberarBloqueoFacturaCobro($conex, $nombreBloqueo);
    echo json_encode(['success' => false, 'message' => 'Solo se puede generar una factura desde un cobro cerrado.']);
    exit;
}

$resultNumero = $conex->query("SELECT numero_borrador FROM facturas ORDER BY numero_borrador DESC LIMIT 1");
$filaNumero = $resultNumero ? $resultNumero->fetch_assoc() : null;
$numeroBorrador = (int)($filaNumero['numero_borrador'] ?? 0) + 1;

$facturaColumns = tableColumns($conex, 'facturas');
$cobroColumns = tableColumns($conex, 'cobros');
$commonColumns = array_values(array_intersect($facturaColumns, $cobroColumns));
$excludedColumns = ['id_factura', 'numero_factura', 'numero_borrador', 'estado', 'origen'];

$insertColumns = ['numero_factura', 'numero_borrador', 'estado'];
$insertValues = ['0', sqlValue($conex, $numeroBorrador), sqlValue($conex, 'abierto')];
if (in_array('origen', $facturaColumns, true)) {
    $insertColumns[] = 'origen';
    $insertValues[] = sqlValue($conex, 'cobro_' . $cobro['id_cobro']);
}

foreach ($commonColumns as $column) {
    if (in_array($column, $excludedColumns, true)) {
        continue;
    }

    $insertColumns[] = $column;
    $insertValues[] = sqlValue($conex, $cobro[$column] ?? null);
}

$sqlFactura = "INSERT INTO facturas (`" . implode("`, `", $insertColumns) . "`) VALUES (" . implode(", ", $insertValues) . ")";
$resultFactura = $conex->query($sqlFactura);
if (!$resultFactura) {
    liberarBloqueoFacturaCobro($conex, $nombreBloqueo);
    echo json_encode(['success' => false, 'message' => 'Error al crear la factura.', 'error' => $conex->error]);
    exit;
}

$idFactura = mysqli_insert_id($conex);
$facturaDetColumns = tableColumns($conex, 'facturas_det');
$cobroDetColumns = tableColumns($conex, 'cobros_det');
$commonDetColumns = array_values(array_intersect($facturaDetColumns, $cobroDetColumns));
$excludedDetColumns = ['id_factura_det', 'id_factura', 'id_cobro_det', 'id_cobro'];

$resultDetalles = $conex->query("SELECT * FROM cobros_det WHERE id_cobro = '$idCobro' ORDER BY id_cobro_det ASC");
if ($resultDetalles) {
    while ($detalle = $resultDetalles->fetch_assoc()) {
        $detColumns = ['id_factura'];
        $detValues = [sqlValue($conex, $idFactura)];

        foreach ($commonDetColumns as $column) {
            if (in_array($column, $excludedDetColumns, true)) {
                continue;
            }

            $detColumns[] = $column;
            $detValues[] = sqlValue($conex, $detalle[$column] ?? null);
        }

        $sqlDetalle = "INSERT INTO facturas_det (`" . implode("`, `", $detColumns) . "`) VALUES (" . implode(", ", $detValues) . ")";
        if (!$conex->query($sqlDetalle)) {
            $conex->query("DELETE FROM facturas_det WHERE id_factura = '$idFactura'");
            $conex->query("DELETE FROM facturas WHERE id_factura = '$idFactura'");
            liberarBloqueoFacturaCobro($conex, $nombreBloqueo);
            echo json_encode(['success' => false, 'message' => 'Error al copiar los detalles.', 'error' => $conex->error]);
            exit;
        }
    }
}

if (!empty($cobro['codigo_cliente'])) {
    recalcularDeudaPaciente($conex, $cobro['codigo_cliente']);
}

$facturaCreada = [
    'id_factura' => $idFactura,
    'numero_borrador' => $numeroBorrador,
    'numero_factura' => '0',
    'estado' => 'abierto',
];

liberarBloqueoFacturaCobro($conex, $nombreBloqueo);
echo json_encode(respuestaFacturaCobro($facturaCreada, false));
