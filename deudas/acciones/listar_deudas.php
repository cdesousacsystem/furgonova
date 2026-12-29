<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . '/../../includes/conex.php';

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, 'utf8');

function normalizarFechaListadoDeudas($fecha)
{
    $fecha = trim((string)$fecha);
    if ($fecha === '' || $fecha === '0000-00-00' || $fecha === '0000-00-00 00:00:00') {
        return '';
    }

    $timestamp = strtotime($fecha);
    return $timestamp ? date('Y-m-d', $timestamp) : '';
}

function formatearFechaListadoDeudas($fecha)
{
    $fecha = normalizarFechaListadoDeudas($fecha);
    if ($fecha === '') {
        return '-';
    }

    $timestamp = strtotime($fecha);
    return $timestamp ? date('d/m/Y', $timestamp) : '-';
}

function antiguedadListadoDeudas($fecha)
{
    $fecha = normalizarFechaListadoDeudas($fecha);
    if ($fecha === '') {
        return -1;
    }

    $timestamp = strtotime($fecha);
    $hoy = strtotime(date('Y-m-d'));
    return max(0, (int)floor(($hoy - $timestamp) / 86400));
}

function textoAntiguedadListadoDeudas($dias)
{
    $dias = (int)$dias;
    if ($dias < 0) {
        return '-';
    }

    return $dias === 1 ? '1 día' : $dias . ' días';
}

function nombrePacienteListadoDeudas($nombre, $apellidos, $codigoCliente)
{
    $paciente = trim(trim((string)$nombre) . ' ' . trim((string)$apellidos));
    return $paciente !== '' ? $paciente : 'Paciente #' . (int)$codigoCliente;
}

function agregarMovimientoListadoDeudas(&$movimientos, $datos)
{
    $fecha = normalizarFechaListadoDeudas($datos['fecha'] ?? '');
    $antiguedad = antiguedadListadoDeudas($fecha);
    $movimientos[] = [
        'fecha' => $fecha,
        'fecha_formateada' => formatearFechaListadoDeudas($fecha),
        'fecha_orden' => $fecha !== '' ? (int)strtotime($fecha) : 0,
        'antiguedad' => $antiguedad,
        'antiguedad_texto' => textoAntiguedadListadoDeudas($antiguedad),
        'codigo_cliente' => (int)$datos['codigo_cliente'],
        'paciente' => nombrePacienteListadoDeudas($datos['nombre'] ?? '', $datos['apellidos'] ?? '', $datos['codigo_cliente']),
        'origen' => trim((string)$datos['origen']),
        'concepto' => trim((string)$datos['concepto']),
        'tipo_movimiento' => $datos['tipo_movimiento'] === 'pago' ? 'pago' : 'deuda',
        'importe' => round((float)$datos['importe'], 2),
        'estado' => trim((string)($datos['estado'] ?? '')),
        'tipo_documento' => trim((string)$datos['tipo_documento']),
        'id_documento' => (int)$datos['id_documento'],
    ];
}

function contieneTextoListadoDeudas($texto, $busqueda)
{
    if ($busqueda === '') {
        return true;
    }

    if (function_exists('mb_stripos')) {
        return mb_stripos((string)$texto, $busqueda, 0, 'UTF-8') !== false;
    }

    return stripos((string)$texto, $busqueda) !== false;
}

function ejecutarConsultaListadoDeudas(mysqli $conex, $sql)
{
    $resultado = mysqli_query($conex, $sql);
    if (!$resultado) {
        throw new RuntimeException('No se pudo consultar el origen de las deudas.');
    }

    return $resultado;
}

$draw = isset($_GET['draw']) ? (int)$_GET['draw'] : 0;
$start = max(0, isset($_GET['start']) ? (int)$_GET['start'] : 0);
$length = isset($_GET['length']) ? (int)$_GET['length'] : 25;
$length = $length > 0 ? min($length, 100) : 25;
$busqueda = trim((string)($_GET['search']['value'] ?? ''));
$movimiento = trim((string)($_GET['movimiento'] ?? 'deuda'));
$origen = trim((string)($_GET['origen'] ?? ''));
$fechaInicio = normalizarFechaListadoDeudas($_GET['fecha_inicio'] ?? '');
$fechaFin = normalizarFechaListadoDeudas($_GET['fecha_fin'] ?? '');
$indiceOrden = isset($_GET['order'][0]['column']) ? (int)$_GET['order'][0]['column'] : 1;
$direccionOrden = isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc' ? 'asc' : 'desc';

if (!in_array($movimiento, ['deuda', 'pago', 'todos'], true)) {
    $movimiento = 'deuda';
}

$movimientos = [];

try {
    $sqlBonos = "
        SELECT cb.id,
               cb.id_bono,
               cb.codigo_cliente,
               cb.fecha_asignacion,
               b.nombre AS nombre_bono,
               COALESCE(b.pvp, 0) AS pvp,
               COALESCE(NULLIF(bd.lineas_bono, 0), 1) AS lineas_bono,
               cli.nombre,
               cli.apellidos
        FROM clientes_bonos cb
        INNER JOIN clientes cli ON cli.codigo_cliente = cb.codigo_cliente
        LEFT JOIN bonos b ON b.id = cb.id_bono
        LEFT JOIN (
            SELECT id_bono, COUNT(*) AS lineas_bono
            FROM bonos_det
            GROUP BY id_bono
        ) bd ON bd.id_bono = cb.id_bono
        ORDER BY cb.codigo_cliente ASC, cb.id_bono ASC, cb.id ASC
    ";
    $resultadoBonos = ejecutarConsultaListadoDeudas($conex, $sqlBonos);
    $gruposBonos = [];
    $contadorPorBono = [];

    while ($fila = mysqli_fetch_assoc($resultadoBonos)) {
        $codigoCliente = (int)$fila['codigo_cliente'];
        $idBono = (int)$fila['id_bono'];
        $lineasBono = max(1, (int)$fila['lineas_bono']);
        $claveBono = $codigoCliente . '_' . $idBono;
        $contador = $contadorPorBono[$claveBono] ?? 0;
        $indiceGrupo = (int)floor($contador / $lineasBono);
        $claveGrupo = $claveBono . '_' . $indiceGrupo;

        if (!isset($gruposBonos[$claveGrupo])) {
            $gruposBonos[$claveGrupo] = [
                'id_linea' => (int)$fila['id'],
                'id_bono' => $idBono,
                'codigo_cliente' => $codigoCliente,
                'fecha_asignacion' => $fila['fecha_asignacion'],
                'nombre_bono' => $fila['nombre_bono'],
                'nombre' => $fila['nombre'],
                'apellidos' => $fila['apellidos'],
                'pvp' => (float)$fila['pvp'],
                'lineas_cliente' => 0,
                'lineas_bono' => $lineasBono,
            ];
        }

        $gruposBonos[$claveGrupo]['lineas_cliente']++;
        $contadorPorBono[$claveBono] = $contador + 1;
    }
    mysqli_free_result($resultadoBonos);

    foreach ($gruposBonos as $fila) {
        $unidades = (float)$fila['lineas_cliente'] / max(1, (float)$fila['lineas_bono']);
        $importe = $unidades * (float)$fila['pvp'];
        if ($importe <= 0) {
            continue;
        }

        $nombreBono = trim((string)$fila['nombre_bono']);
        agregarMovimientoListadoDeudas($movimientos, [
            'fecha' => $fila['fecha_asignacion'],
            'codigo_cliente' => $fila['codigo_cliente'],
            'nombre' => $fila['nombre'],
            'apellidos' => $fila['apellidos'],
            'origen' => 'Bono',
            'concepto' => $nombreBono !== '' ? $nombreBono : 'Bono #' . $fila['id_bono'],
            'tipo_movimiento' => 'deuda',
            'importe' => $importe,
            'estado' => 'Pendiente',
            'tipo_documento' => 'bono',
            'id_documento' => $fila['id_bono'],
        ]);
    }

    $sqlCitas = "
        SELECT c.id,
               c.id_cliente AS codigo_cliente,
               c.date AS fecha,
               c.estado,
               SUM(cd.precio_total) AS importe,
               cli.nombre,
               cli.apellidos
        FROM citas c
        INNER JOIN citas_det cd ON cd.id_cita = c.id
        INNER JOIN clientes cli ON cli.codigo_cliente = c.id_cliente
        WHERE c.estado IN ('Finalizada', 'Cobrada')
          AND c.cobrar = 1
          AND COALESCE(cd.bono, 'n') <> 's'
        GROUP BY c.id, c.id_cliente, c.date, c.estado, cli.nombre, cli.apellidos
        HAVING importe > 0
    ";
    $resultadoCitas = ejecutarConsultaListadoDeudas($conex, $sqlCitas);
    while ($fila = mysqli_fetch_assoc($resultadoCitas)) {
        agregarMovimientoListadoDeudas($movimientos, [
            'fecha' => $fila['fecha'],
            'codigo_cliente' => $fila['codigo_cliente'],
            'nombre' => $fila['nombre'],
            'apellidos' => $fila['apellidos'],
            'origen' => 'Cita',
            'concepto' => 'Cita #' . (int)$fila['id'],
            'tipo_movimiento' => 'deuda',
            'importe' => $fila['importe'],
            'estado' => $fila['estado'],
            'tipo_documento' => 'cita',
            'id_documento' => $fila['id'],
        ]);
    }
    mysqli_free_result($resultadoCitas);

    $sqlPlanes = "
        SELECT cp.id,
               cp.id_plan_tratamiento,
               cp.fecha_prevista AS fecha,
               cp.descripcion,
               cp.valor AS importe,
               pt.codigo_cliente,
               pt.numero_plan_tratamiento,
               cli.nombre,
               cli.apellidos
        FROM cobros_planes cp
        INNER JOIN planes_tratamiento pt
            ON pt.id_plan_tratamiento = cp.id_plan_tratamiento
        INNER JOIN clientes cli ON cli.codigo_cliente = pt.codigo_cliente
        WHERE COALESCE(cp.id_cita, 0) = 0
          AND cp.fecha_prevista IS NOT NULL
          AND cp.fecha_prevista <> ''
          AND cp.fecha_prevista <> '0000-00-00'
          AND cp.fecha_prevista <= CURDATE()
          AND cp.valor > 0
    ";
    $resultadoPlanes = ejecutarConsultaListadoDeudas($conex, $sqlPlanes);
    while ($fila = mysqli_fetch_assoc($resultadoPlanes)) {
        $numeroPlan = trim((string)$fila['numero_plan_tratamiento']);
        if ($numeroPlan === '') {
            $numeroPlan = (string)(int)$fila['id_plan_tratamiento'];
        }
        $concepto = 'Plan #' . $numeroPlan;
        $descripcion = trim((string)$fila['descripcion']);
        if ($descripcion !== '') {
            $concepto .= ' - ' . $descripcion;
        }

        agregarMovimientoListadoDeudas($movimientos, [
            'fecha' => $fila['fecha'],
            'codigo_cliente' => $fila['codigo_cliente'],
            'nombre' => $fila['nombre'],
            'apellidos' => $fila['apellidos'],
            'origen' => 'Plan de tratamiento',
            'concepto' => $concepto,
            'tipo_movimiento' => 'deuda',
            'importe' => $fila['importe'],
            'estado' => 'Vencida',
            'tipo_documento' => 'plan_tratamiento',
            'id_documento' => $fila['id_plan_tratamiento'],
        ]);
    }
    mysqli_free_result($resultadoPlanes);

    $sqlPagos = "
        SELECT co.id_cobro,
               co.codigo_cliente,
               co.fecha,
               co.numero_cobro,
               co.valor_cobrado AS importe,
               co.estado,
               cli.nombre,
               cli.apellidos
        FROM cobros co
        INNER JOIN clientes cli ON cli.codigo_cliente = co.codigo_cliente
        WHERE co.valor_cobrado > 0
    ";
    $resultadoPagos = ejecutarConsultaListadoDeudas($conex, $sqlPagos);
    while ($fila = mysqli_fetch_assoc($resultadoPagos)) {
        agregarMovimientoListadoDeudas($movimientos, [
            'fecha' => $fila['fecha'],
            'codigo_cliente' => $fila['codigo_cliente'],
            'nombre' => $fila['nombre'],
            'apellidos' => $fila['apellidos'],
            'origen' => 'Cobro',
            'concepto' => 'Cobro #' . (int)$fila['numero_cobro'],
            'tipo_movimiento' => 'pago',
            'importe' => $fila['importe'],
            'estado' => $fila['estado'],
            'tipo_documento' => 'cobro',
            'id_documento' => $fila['id_cobro'],
        ]);
    }
    mysqli_free_result($resultadoPagos);

    $recordsTotal = count($movimientos);
    $movimientos = array_values(array_filter($movimientos, function ($fila) use ($movimiento, $origen, $fechaInicio, $fechaFin, $busqueda) {
        if ($movimiento !== 'todos' && $fila['tipo_movimiento'] !== $movimiento) {
            return false;
        }
        if ($origen !== '' && $fila['origen'] !== $origen) {
            return false;
        }
        if ($fechaInicio !== '' && ($fila['fecha'] === '' || $fila['fecha'] < $fechaInicio)) {
            return false;
        }
        if ($fechaFin !== '' && ($fila['fecha'] === '' || $fila['fecha'] > $fechaFin)) {
            return false;
        }

        $textoBusqueda = implode(' ', [
            $fila['codigo_cliente'],
            $fila['paciente'],
            $fila['fecha'],
            $fila['fecha_formateada'],
            $fila['origen'],
            $fila['concepto'],
            $fila['tipo_movimiento'],
            $fila['importe'],
            $fila['estado'],
        ]);
        return contieneTextoListadoDeudas($textoBusqueda, $busqueda);
    }));

    $recordsFiltered = count($movimientos);
    $columnasOrden = [
        0 => 'fecha_orden',
        1 => 'antiguedad',
        2 => 'paciente',
        3 => 'origen',
        4 => 'concepto',
        5 => 'tipo_movimiento',
        6 => 'importe',
        7 => 'estado',
    ];
    $campoOrden = $columnasOrden[$indiceOrden] ?? 'antiguedad';

    usort($movimientos, function ($a, $b) use ($campoOrden, $direccionOrden) {
        $valorA = $a[$campoOrden] ?? '';
        $valorB = $b[$campoOrden] ?? '';
        if (is_numeric($valorA) && is_numeric($valorB)) {
            $comparacion = (float)$valorA <=> (float)$valorB;
        } else {
            $comparacion = strcasecmp((string)$valorA, (string)$valorB);
        }

        if ($comparacion === 0) {
            $comparacion = strcasecmp($a['paciente'], $b['paciente']);
        }

        return $direccionOrden === 'asc' ? $comparacion : -$comparacion;
    });

    if (($_GET['exportar'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="deudas_pacientes.csv"');
        $output = fopen('php://output', 'w');
        echo "\xEF\xBB\xBF";
        fputcsv($output, ['Fecha', 'Antigüedad', 'Código paciente', 'Paciente', 'Origen', 'Concepto', 'Movimiento', 'Cantidad (EUR)', 'Estado'], ';');
        // Se exporta todo el resultado filtrado y ordenado, sin paginacion.
        foreach ($movimientos as $fila) {
            $textos = [
                $fila['fecha_formateada'],
                $fila['antiguedad_texto'],
                $fila['codigo_cliente'],
                $fila['paciente'],
                $fila['origen'],
                $fila['concepto'],
                $fila['tipo_movimiento'] === 'pago' ? 'Pago' : 'Deuda',
                number_format($fila['importe'], 2, ',', ''),
                $fila['estado'],
            ];
            // Los textos del paciente y del concepto deben abrirse como texto en Excel.
            foreach ([3, 4, 5, 8] as $indiceTexto) {
                if (preg_match('/^[\s]*[=+@\-\t\r\n]/u', (string) $textos[$indiceTexto])) {
                    $textos[$indiceTexto] = "'" . $textos[$indiceTexto];
                }
            }
            fputcsv($output, $textos, ';');
        }
        fclose($output);
        exit;
    }

    $datos = array_slice($movimientos, $start, $length);
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $datos,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'No se pudieron cargar las deudas.',
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}
?>
