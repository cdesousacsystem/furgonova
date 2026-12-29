<?php

function obtenerFloatDeuda($valor)
{
    return round((float)($valor ?? 0), 2);
}

function obtenerEscalarDeuda(mysqli $conex, $sql, $types = '', $params = [])
{
    $stmt = mysqli_prepare($conex, $sql);
    if (!$stmt) {
        return 0.0;
    }

    if ($types !== '' && count($params) > 0) {
        $bindParams = [$types];
        foreach ($params as $key => $value) {
            $bindParams[] = &$params[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $fila = $resultado ? mysqli_fetch_row($resultado) : null;
    mysqli_stmt_close($stmt);

    return obtenerFloatDeuda($fila[0] ?? 0);
}

function calcularResumenDeudaPaciente(mysqli $conex, $idCliente)
{
    $idCliente = (int)$idCliente;

    $sqlBonos = "
        SELECT COALESCE(SUM((lineas_cliente / lineas_bono) * pvp), 0) AS total_bonos
        FROM (
            SELECT cb.id_bono,
                   COUNT(*) AS lineas_cliente,
                   COALESCE(NULLIF(bd.lineas_bono, 0), 1) AS lineas_bono,
                   COALESCE(MAX(b.pvp), 0) AS pvp
            FROM clientes_bonos cb
            LEFT JOIN bonos b ON cb.id_bono = b.id
            LEFT JOIN (
                SELECT id_bono, COUNT(*) AS lineas_bono
                FROM bonos_det
                GROUP BY id_bono
            ) bd ON bd.id_bono = cb.id_bono
            WHERE cb.codigo_cliente = ?
            GROUP BY cb.id_bono, bd.lineas_bono
        ) bonos_asignados
    ";

    $sqlCitas = "
        SELECT COALESCE(SUM(cd.precio_total), 0) AS total_citas
        FROM citas c
        INNER JOIN citas_det cd ON c.id = cd.id_cita
        WHERE c.id_cliente = ?
          AND c.estado IN ('Finalizada', 'Cobrada')
          AND c.cobrar = 1
          AND COALESCE(cd.bono, 'n') <> 's'
          AND COALESCE(cd.volante, 'n') <> 's'
    ";

    $sqlCobros = "
        SELECT COALESCE(SUM(valor_cobrado), 0) AS total_cobrado
        FROM cobros
        WHERE codigo_cliente = ?
    ";

    // Las facturas convertidas directamente desde presupuesto no tienen una cita
    // ni una previsión que aporte su cargo. EXISTS evita duplicar conversiones.
    $sqlFacturasPresupuesto = "
        SELECT COALESCE(SUM(%s), 0)
        FROM facturas f
        WHERE f.codigo_cliente = ?
          AND EXISTS (
              SELECT 1 FROM convertidos cv
              INNER JOIN presupuestos p ON p.id_presupuesto = cv.id_presupuesto
              WHERE cv.id_factura = f.id_factura AND p.codigo_cliente = f.codigo_cliente
          )
    ";

    // Contamos cobros de planes vencidos si todavia no tienen cita agendada.
    $sqlCobrosPlanesVencidos = "
        SELECT COALESCE(SUM(cp.valor), 0) AS total_cobros_planes_vencidos
        FROM cobros_planes cp
        INNER JOIN planes_tratamiento pt
            ON pt.id_plan_tratamiento = cp.id_plan_tratamiento
        WHERE pt.codigo_cliente = ?
          AND COALESCE(cp.id_cita, 0) = 0
          AND cp.fecha_prevista IS NOT NULL
          AND cp.fecha_prevista <> ''
          AND cp.fecha_prevista <> '0000-00-00'
          AND cp.fecha_prevista <= CURDATE()
    ";
    $totalBonos = obtenerEscalarDeuda($conex, $sqlBonos, 'i', [$idCliente]);
    $totalCitas = obtenerEscalarDeuda($conex, $sqlCitas, 'i', [$idCliente]);
    $totalCobrosPlanesVencidos = obtenerEscalarDeuda($conex, $sqlCobrosPlanesVencidos, 'i', [$idCliente]);
    $pagosCobros = obtenerEscalarDeuda($conex, $sqlCobros, 'i', [$idCliente]);
    $totalFacturasPresupuesto = obtenerEscalarDeuda($conex, sprintf($sqlFacturasPresupuesto, 'f.total'), 'i', [$idCliente]);
    $pagosFacturasPresupuesto = obtenerEscalarDeuda($conex, sprintf($sqlFacturasPresupuesto, 'f.valor_cobrado'), 'i', [$idCliente]);

    $totalAdeudado = obtenerFloatDeuda($totalBonos + $totalCitas + $totalCobrosPlanesVencidos + $totalFacturasPresupuesto);
    $pagosRealizados = obtenerFloatDeuda($pagosCobros + $pagosFacturasPresupuesto);
    $pagosPendientes = obtenerFloatDeuda(max(0, $totalAdeudado - $pagosRealizados));

    return [
        'total_bonos' => $totalBonos,
        'total_citas' => $totalCitas,
        'total_cobros_planes_vencidos' => $totalCobrosPlanesVencidos,
        'total_facturas_presupuesto' => $totalFacturasPresupuesto,
        'total_adeudado' => $totalAdeudado,
        'pagos_realizados' => $pagosRealizados,
        'pagos_pendientes' => $pagosPendientes,
    ];
}

function recalcularDeudaPaciente(mysqli $conex, $idCliente)
{
    $resumen = calcularResumenDeudaPaciente($conex, $idCliente);
    $sqlActualizar = "
        UPDATE clientes
        SET total_adeudado = ?,
            pagos_realizados = ?,
            pagos_pendientes = ?
        WHERE codigo_cliente = ?
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conex, $sqlActualizar);
    if ($stmt) {
        $idCliente = (int)$idCliente;
        $totalAdeudado = $resumen['total_adeudado'];
        $pagosRealizados = $resumen['pagos_realizados'];
        $pagosPendientes = $resumen['pagos_pendientes'];
        mysqli_stmt_bind_param($stmt, 'dddi', $totalAdeudado, $pagosRealizados, $pagosPendientes, $idCliente);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    return $resumen;
}
