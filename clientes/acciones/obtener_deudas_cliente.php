<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";

header('Content-Type: application/json; charset=utf-8');

$idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
if (!$idCliente || !$conex || !($conex instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'No se pudieron cargar las deudas.']);
    exit;
}

mysqli_set_charset($conex, 'utf8');
$resumen = recalcularDeudaPaciente($conex, $idCliente);
$fechaInicio = normalizarFechaFiltro($_POST['fecha_inicio'] ?? '');
$fechaFin = normalizarFechaFiltro($_POST['fecha_fin'] ?? '');

function formatoDeuda($valor)
{
    return number_format((float)$valor, 2, ',', '.') . ' €';
}

function escaparDeuda($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatearFechaDeuda($fecha)
{
    $fecha = trim((string)$fecha);
    if ($fecha === '' || $fecha === '0000-00-00' || $fecha === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime($fecha);
    return $timestamp ? date('d/m/Y', $timestamp) : $fecha;
}

function normalizarFechaFiltro($fecha)
{
    $fecha = trim((string)$fecha);
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) ? $fecha : '';
}

function normalizarFechaOrdenDeuda($fecha)
{
    $fecha = trim((string)$fecha);
    if ($fecha === '' || $fecha === '0000-00-00' || $fecha === '0000-00-00 00:00:00') {
        return '';
    }

    $timestamp = strtotime($fecha);
    return $timestamp ? date('Y-m-d', $timestamp) : substr($fecha, 0, 10);
}

function deudaDentroRangoFechas($fecha, $fechaInicio, $fechaFin)
{
    if ($fechaInicio === '' && $fechaFin === '') {
        return true;
    }

    $fechaOrden = normalizarFechaOrdenDeuda($fecha);
    if ($fechaOrden === '') {
        return false;
    }

    if ($fechaInicio !== '' && $fechaOrden < $fechaInicio) {
        return false;
    }

    if ($fechaFin !== '' && $fechaOrden > $fechaFin) {
        return false;
    }

    return true;
}

function filaDeudaHtml($fecha, $origen, $concepto, $cargo, $pago, $estado, $tipoDocumento, $idDocumento, $clasePago = '')
{
    $fechaOrden = normalizarFechaOrdenDeuda($fecha);
    $cargo = (float)$cargo;
    $pago = (float)$pago;
    $clasePago = trim('text-end ' . $clasePago);
    $conceptoHtml = "<button type='button' class='btn btn-link btn-sm p-0 text-start' onclick=\"abrirDocumentoDeuda('" . escaparDeuda($tipoDocumento) . "', '" . escaparDeuda((int)$idDocumento) . "')\">" . escaparDeuda($concepto) . "</button>";

    return "<tr>
        <td data-order='" . escaparDeuda($fechaOrden) . "'>" . escaparDeuda(formatearFechaDeuda($fecha)) . "</td>
        <td>" . escaparDeuda($origen) . "</td>
        <td>" . $conceptoHtml . "</td>
        <td class='text-end' data-order='" . escaparDeuda($cargo) . "'>" . formatoDeuda($cargo) . "</td>
        <td class='" . escaparDeuda($clasePago) . "' data-order='" . escaparDeuda($pago) . "'>" . formatoDeuda($pago) . "</td>
        <td>" . escaparDeuda($estado) . "</td>
    </tr>";
}

function movimientoDeuda($fecha, $origen, $concepto, $cargo, $pago, $estado, $tipoDocumento, $idDocumento, $clasePago = '')
{
    return compact('fecha', 'origen', 'concepto', 'cargo', 'pago', 'estado', 'tipoDocumento', 'idDocumento', 'clasePago');
}

function renderizarMovimientoDeuda($movimiento)
{
    return filaDeudaHtml(
        $movimiento['fecha'], $movimiento['origen'], $movimiento['concepto'],
        $movimiento['cargo'], $movimiento['pago'], $movimiento['estado'],
        $movimiento['tipoDocumento'], $movimiento['idDocumento'], $movimiento['clasePago']
    );
}

// Cargamos las relaciones por separado para que varias conversiones o previsiones
// del mismo documento no multipliquen los importes de los movimientos.
$presupuestos = [];
$presupuestoPorDocumento = [];
$sqlRelaciones = "
    SELECT p.id_presupuesto, p.numero_presupuesto,
           cv.id_plan_tratamiento, cv.id_factura,
           cp.id_cita, cp.documento_generado
    FROM presupuestos p
    INNER JOIN convertidos cv ON cv.id_presupuesto = p.id_presupuesto
    LEFT JOIN planes_tratamiento pt
        ON pt.id_plan_tratamiento = cv.id_plan_tratamiento
        AND pt.codigo_cliente = p.codigo_cliente
    LEFT JOIN cobros_planes cp ON cp.id_plan_tratamiento = pt.id_plan_tratamiento
    WHERE p.codigo_cliente = ?
    ORDER BY p.id_presupuesto ASC
";
$stmtRelaciones = mysqli_prepare($conex, $sqlRelaciones);
if ($stmtRelaciones) {
    mysqli_stmt_bind_param($stmtRelaciones, 'i', $idCliente);
    mysqli_stmt_execute($stmtRelaciones);
    $resultadoRelaciones = mysqli_stmt_get_result($stmtRelaciones);
    while ($relacion = mysqli_fetch_assoc($resultadoRelaciones)) {
        $idPresupuesto = (int)$relacion['id_presupuesto'];
        $presupuestos[$idPresupuesto] = $relacion;
        foreach (['plan_tratamiento' => 'id_plan_tratamiento', 'factura' => 'id_factura',
                  'cita' => 'id_cita', 'cobro' => 'documento_generado'] as $tipo => $campo) {
            $idDocumento = (int)$relacion[$campo];
            $clave = $tipo . '_' . $idDocumento;
            if ($idDocumento > 0 && !isset($presupuestoPorDocumento[$clave])) {
                $presupuestoPorDocumento[$clave] = $idPresupuesto;
            }
        }
    }
    mysqli_stmt_close($stmtRelaciones);
}

$movimientos = [];

$html = "<table id='tabla_deudas_paciente' class='table table-sm table-striped mb-0'>
    <thead style='position: sticky; top: 0; background-color: #bdbdbdce; z-index: 1;'>
        <tr>
            <th style='background-color:#bdbdbdce;'>Fecha</th>
            <th style='background-color:#bdbdbdce;'>Origen</th>
            <th style='background-color:#bdbdbdce;'>Concepto</th>
            <th style='background-color:#bdbdbdce;' class='text-end'>Cargo</th>
            <th style='background-color:#bdbdbdce;' class='text-end'>Pago</th>
            <th style='background-color:#bdbdbdce;'>Estado</th>
        </tr>
    </thead>
    <tbody>";

$filas = 0;

$sqlBonos = "
    SELECT cb.id,
           cb.id_bono,
           cb.fecha_asignacion,
           b.nombre,
           COALESCE(b.pvp, 0) AS pvp,
           COALESCE(NULLIF(bd.lineas_bono, 0), 1) AS lineas_bono
    FROM clientes_bonos cb
    LEFT JOIN bonos b ON cb.id_bono = b.id
    LEFT JOIN (
        SELECT id_bono, COUNT(*) AS lineas_bono
        FROM bonos_det
        GROUP BY id_bono
    ) bd ON bd.id_bono = cb.id_bono
    WHERE cb.codigo_cliente = ?
    ORDER BY cb.id_bono ASC, cb.id ASC
";
$stmtBonos = mysqli_prepare($conex, $sqlBonos);
if ($stmtBonos) {
    mysqli_stmt_bind_param($stmtBonos, 'i', $idCliente);
    mysqli_stmt_execute($stmtBonos);
    $resultadoBonos = mysqli_stmt_get_result($stmtBonos);
    $gruposBonos = [];
    $contadorPorBono = [];
    while ($lineaBono = mysqli_fetch_assoc($resultadoBonos)) {
        $idBono = (int)$lineaBono['id_bono'];
        $lineasBono = max(1, (int)$lineaBono['lineas_bono']);
        if (!isset($contadorPorBono[$idBono])) {
            $contadorPorBono[$idBono] = 0;
        }

        $indiceGrupo = (int)floor($contadorPorBono[$idBono] / $lineasBono);
        $claveGrupo = $idBono . '_' . $indiceGrupo;
        if (!isset($gruposBonos[$claveGrupo])) {
            $gruposBonos[$claveGrupo] = [
                'id_linea' => (int)$lineaBono['id'],
                'id_bono' => $idBono,
                'fecha_asignacion' => $lineaBono['fecha_asignacion'],
                'nombre' => $lineaBono['nombre'],
                'pvp' => (float)$lineaBono['pvp'],
                'lineas_cliente' => 0,
                'lineas_bono' => $lineasBono,
            ];
        }

        $gruposBonos[$claveGrupo]['lineas_cliente']++;
        $contadorPorBono[$idBono]++;
    }

    usort($gruposBonos, function ($a, $b) {
        $fechaA = empty($a['fecha_asignacion']) ? '0000-00-00' : $a['fecha_asignacion'];
        $fechaB = empty($b['fecha_asignacion']) ? '0000-00-00' : $b['fecha_asignacion'];
        if ($fechaA === $fechaB) {
            return (int)$b['id_linea'] - (int)$a['id_linea'];
        }

        return strcmp($fechaB, $fechaA);
    });

    foreach ($gruposBonos as $fila) {
        $unidades = ((float)$fila['lineas_cliente']) / max(1, (float)$fila['lineas_bono']);
        $cargo = $unidades * (float)$fila['pvp'];
        if ($cargo <= 0 || !deudaDentroRangoFechas($fila['fecha_asignacion'], $fechaInicio, $fechaFin)) {
            continue;
        }

        $movimientos[] = movimientoDeuda($fila['fecha_asignacion'], 'Bono', $fila['nombre'], $cargo, 0, 'Pendiente', 'bono', $fila['id_bono']);
        $filas++;
    }
    mysqli_stmt_close($stmtBonos);
}

$sqlCitas = "
    SELECT c.id, c.date, c.estado, SUM(cd.precio_total) AS cargo
    FROM citas c
    INNER JOIN citas_det cd ON c.id = cd.id_cita
    WHERE c.id_cliente = ?
      AND c.estado IN ('Finalizada', 'Cobrada')
      AND c.cobrar = 1
      AND COALESCE(cd.bono, 'n') <> 's'
    GROUP BY c.id, c.date, c.estado
    HAVING cargo > 0
    ORDER BY c.date DESC, c.id DESC
";
$stmtCitas = mysqli_prepare($conex, $sqlCitas);
if ($stmtCitas) {
    mysqli_stmt_bind_param($stmtCitas, 'i', $idCliente);
    mysqli_stmt_execute($stmtCitas);
    $resultadoCitas = mysqli_stmt_get_result($stmtCitas);
    while ($fila = mysqli_fetch_assoc($resultadoCitas)) {
        if (!deudaDentroRangoFechas($fila['date'], $fechaInicio, $fechaFin)) {
            continue;
        }

        $movimientos[] = movimientoDeuda($fila['date'], 'Cita', 'Cita #' . (int)$fila['id'], $fila['cargo'], 0, $fila['estado'], 'cita', $fila['id']);
        $filas++;
    }
    mysqli_stmt_close($stmtCitas);
}

$sqlPrevisionesVencidas = "
    SELECT cp.id,
           cp.id_plan_tratamiento,
           cp.fecha_prevista,
           cp.descripcion,
           cp.valor AS cargo,
           pt.numero_plan_tratamiento
    FROM cobros_planes cp
    INNER JOIN planes_tratamiento pt
        ON pt.id_plan_tratamiento = cp.id_plan_tratamiento
    WHERE pt.codigo_cliente = ?
      AND COALESCE(cp.id_cita, 0) = 0
      AND cp.fecha_prevista IS NOT NULL
      AND cp.fecha_prevista <> ''
      AND cp.fecha_prevista <> '0000-00-00'
      AND cp.fecha_prevista <= CURDATE()
      AND cp.valor > 0
    ORDER BY cp.fecha_prevista DESC, cp.id DESC
";
$stmtPrevisionesVencidas = mysqli_prepare($conex, $sqlPrevisionesVencidas);
if ($stmtPrevisionesVencidas) {
    mysqli_stmt_bind_param($stmtPrevisionesVencidas, 'i', $idCliente);
    mysqli_stmt_execute($stmtPrevisionesVencidas);
    $resultadoPrevisionesVencidas = mysqli_stmt_get_result($stmtPrevisionesVencidas);
    while ($fila = mysqli_fetch_assoc($resultadoPrevisionesVencidas)) {
        if (!deudaDentroRangoFechas($fila['fecha_prevista'], $fechaInicio, $fechaFin)) {
            continue;
        }

        $numeroPlan = trim((string)$fila['numero_plan_tratamiento']);
        if ($numeroPlan === '') {
            $numeroPlan = (string)(int)$fila['id_plan_tratamiento'];
        }
        $descripcion = trim((string)$fila['descripcion']);
        $concepto = 'Plan #' . $numeroPlan;
        if ($descripcion !== '') {
            $concepto .= ' - ' . $descripcion;
        }

        $movimientos[] = movimientoDeuda(
            $fila['fecha_prevista'],
            'Plan de tratamiento',
            $concepto,
            $fila['cargo'],
            0,
            'Vencida',
            'plan_tratamiento',
            $fila['id_plan_tratamiento']
        );
        $filas++;
    }
    mysqli_stmt_close($stmtPrevisionesVencidas);
}

$sqlPagos = "
    SELECT id_cobro AS id_documento, fecha, 'Cobro' AS origen, CONCAT('Cobro #', numero_cobro) AS concepto, valor_cobrado AS pago, estado, 'cobro' AS tipo_documento,
           origen AS origen_documento
    FROM cobros
    WHERE codigo_cliente = ? AND valor_cobrado > 0
    ORDER BY fecha DESC
";
$stmtPagos = mysqli_prepare($conex, $sqlPagos);
if ($stmtPagos) {
    mysqli_stmt_bind_param($stmtPagos, 'i', $idCliente);
    mysqli_stmt_execute($stmtPagos);
    $resultadoPagos = mysqli_stmt_get_result($stmtPagos);
    while ($fila = mysqli_fetch_assoc($resultadoPagos)) {
        if (!deudaDentroRangoFechas($fila['fecha'], $fechaInicio, $fechaFin)) {
            continue;
        }

        // Los cobros de citas guardan la relación en cobros.origen (c_ID).
        $claveCobro = 'cobro_' . (int)$fila['id_documento'];
        if (!isset($presupuestoPorDocumento[$claveCobro])
            && preg_match('/^c_(\d+)$/', (string)$fila['origen_documento'], $coincidencias)) {
            $claveCita = 'cita_' . (int)$coincidencias[1];
            if (isset($presupuestoPorDocumento[$claveCita])) {
                $presupuestoPorDocumento[$claveCobro] = $presupuestoPorDocumento[$claveCita];
            }
        }

        $movimientos[] = movimientoDeuda($fila['fecha'], $fila['origen'], $fila['concepto'], 0, $fila['pago'], $fila['estado'], $fila['tipo_documento'], $fila['id_documento'], 'text-success');
        $filas++;
    }
    mysqli_stmt_close($stmtPagos);
}

$sqlFacturas = "
    SELECT f.id_factura, f.numero_factura, f.numero_borrador, f.fecha,
           f.total, f.valor_cobrado, f.estado
    FROM facturas f
    WHERE f.codigo_cliente = ?
      AND EXISTS (
          SELECT 1 FROM convertidos cv
          INNER JOIN presupuestos p ON p.id_presupuesto = cv.id_presupuesto
          WHERE cv.id_factura = f.id_factura AND p.codigo_cliente = f.codigo_cliente
      )
    ORDER BY f.fecha DESC, f.id_factura DESC
";
$stmtFacturas = mysqli_prepare($conex, $sqlFacturas);
if ($stmtFacturas) {
    mysqli_stmt_bind_param($stmtFacturas, 'i', $idCliente);
    mysqli_stmt_execute($stmtFacturas);
    $resultadoFacturas = mysqli_stmt_get_result($stmtFacturas);
    while ($fila = mysqli_fetch_assoc($resultadoFacturas)) {
        if (!deudaDentroRangoFechas($fila['fecha'], $fechaInicio, $fechaFin)) {
            continue;
        }
        $concepto = (int)$fila['numero_factura'] > 0
            ? 'Factura #' . $fila['numero_factura']
            : 'Factura borrador #' . $fila['numero_borrador'];
        $movimientos[] = movimientoDeuda($fila['fecha'], 'Factura', $concepto,
            $fila['total'], $fila['valor_cobrado'], $fila['estado'], 'factura', $fila['id_factura']);
    }
    mysqli_stmt_close($stmtFacturas);
}

$gruposPresupuestos = [];
$movimientosSinPresupuesto = [];
foreach ($movimientos as $movimiento) {
    $clave = $movimiento['tipoDocumento'] . '_' . (int)$movimiento['idDocumento'];
    $idPresupuesto = $presupuestoPorDocumento[$clave] ?? 0;
    if ($idPresupuesto > 0) {
        $gruposPresupuestos[$idPresupuesto][] = $movimiento;
    } else {
        $movimientosSinPresupuesto[] = $movimiento;
    }
}

foreach ($gruposPresupuestos as $idPresupuesto => $movimientosGrupo) {
    usort($movimientosGrupo, function ($a, $b) {
        return strcmp(normalizarFechaOrdenDeuda($b['fecha']), normalizarFechaOrdenDeuda($a['fecha']));
    });
    $cargo = 0;
    $pago = 0;
    $detalle = '';
    foreach ($movimientosGrupo as $movimiento) {
        $cargo += (float)$movimiento['cargo'];
        $pago += (float)$movimiento['pago'];
        $detalle .= renderizarMovimientoDeuda($movimiento);
    }
    $numero = trim((string)$presupuestos[$idPresupuesto]['numero_presupuesto']);
    if ($numero === '' || $numero === '0') {
        $numero = (string)$idPresupuesto;
    }
    $fecha = $movimientosGrupo[0]['fecha'];
    $pendiente = round(max(0, $cargo - $pago), 2);
    $estado = $pendiente > 0 ? 'Pendiente: ' . formatoDeuda($pendiente) : 'Pagado';
    // DataTables despliega el detalle en una fila hija que ocupa todo el ancho.
    $html .= "<tr>
        <td data-order='" . escaparDeuda(normalizarFechaOrdenDeuda($fecha)) . "'>" . escaparDeuda(formatearFechaDeuda($fecha)) . "</td>
        <td>Presupuesto</td>
        <td><button type='button' class='btn btn-link btn-sm p-0 text-start desplegar-presupuesto-deuda' aria-expanded='false'>
            <span class='indicador-despliegue' aria-hidden='true'>&#9656;</span> Presupuesto #" . escaparDeuda($numero) . "</button>
            <template class='detalle-presupuesto-deuda'>
            <div class='table-responsive p-2'><table class='table table-sm mb-0' style='width:100%;'>
                <thead><tr><th>Fecha</th><th>Origen</th><th>Concepto</th><th>Cargo</th><th>Pago</th><th>Estado</th></tr></thead>
                <tbody>" . $detalle . "</tbody>
            </table></div></template></td>
        <td class='text-end' data-order='" . escaparDeuda($cargo) . "'>" . formatoDeuda($cargo) . "</td>
        <td class='text-end text-success' data-order='" . escaparDeuda($pago) . "'>" . formatoDeuda($pago) . "</td>
        <td>" . escaparDeuda($estado) . "</td>
    </tr>";
}
foreach ($movimientosSinPresupuesto as $movimiento) {
    $html .= renderizarMovimientoDeuda($movimiento);
}

$html .= "</tbody></table>";

echo json_encode([
    'success' => true,
    'resumen' => $resumen,
    'resumen_formateado' => [
        'total_adeudado' => formatoDeuda($resumen['total_adeudado']),
        'pagos_realizados' => formatoDeuda($resumen['pagos_realizados']),
        'pagos_pendientes' => formatoDeuda($resumen['pagos_pendientes']),
    ],
    'html' => $html,
]);
?>
