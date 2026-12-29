<?php

function bloquearPagosCliente(mysqli $conex, int $idCliente): bool
{
    $stmt = $conex->prepare("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':pagos_clientes:', ?), 256), 10)");
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0] === 1;
}

function resumenPagosCliente(mysqli $conex, int $idCliente): array
{
    $stmt = $conex->prepare(
        'SELECT id, numero_pago, CAST(debe AS DECIMAL(10,2)) AS debe, CAST(paga AS DECIMAL(10,2)) AS paga
         FROM pagos_clientes WHERE codigo_cliente = ? FOR UPDATE'
    );
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $filas = $stmt->get_result();
    $saldo = 0;
    $ultimoId = 0;
    $ultimoNumero = 0;
    while ($fila = $filas->fetch_assoc()) {
        $saldo += (int)round((float)$fila['debe'] * 100) - (int)round((float)$fila['paga'] * 100);
        $ultimoId = max($ultimoId, (int)$fila['id']);
        $ultimoNumero = max($ultimoNumero, (int)$fila['numero_pago']);
    }

    return ['saldo' => max(0, $saldo), 'ultimo_id' => $ultimoId, 'ultimo_numero' => $ultimoNumero];
}

// Mismo cálculo que el editor de pagos (editar_pago_cliente.js): importe en céntimos menos el % en centésimas.
function aplicarDescuentoCentimos(int $centimos, int $puntosDescuento): int
{
    return (int)round($centimos * (10000 - $puntosDescuento) / 10000);
}

// Líneas sin ningún pago a las que se aplica un descuento masivo; el % sustituye al que tuvieran.
// Las líneas de presupuesto no guardan importe: su debe actual hace de importe.
function planDescuentoPagosCliente(mysqli $conex, int $idCliente, int $puntosDescuento, bool $conAnticipos): array
{
    $columnaAnticipo = $conAnticipos ? 'anticipo' : '0 AS anticipo';
    $stmt = $conex->prepare(
        "SELECT id, CAST(debe AS DECIMAL(10,2)) AS debe, CAST(paga AS DECIMAL(10,2)) AS paga, importe_tratamiento, estado,
                $columnaAnticipo
         FROM pagos_clientes WHERE codigo_cliente = ? ORDER BY id FOR UPDATE"
    );
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    $filas = $stmt->get_result();

    $plan = ['anticipo_activo' => false, 'lineas' => [], 'debe_antes' => 0, 'total_descuento' => 0];
    while ($fila = $filas->fetch_assoc()) {
        if ((int)$fila['anticipo'] === 1) {
            $plan['anticipo_activo'] = $plan['anticipo_activo'] || $fila['estado'] !== 'a';
            continue;
        }
        $debe = (int)round((float)$fila['debe'] * 100);
        $paga = (int)round((float)$fila['paga'] * 100);
        if ($paga !== 0 || $debe <= 0) {
            continue;
        }
        $importe = $fila['importe_tratamiento'] === null ? 0 : (int)round((float)$fila['importe_tratamiento'] * 100);
        $base = $importe > 0 ? $importe : $debe;
        $nuevoDebe = aplicarDescuentoCentimos($base, $puntosDescuento);
        $plan['lineas'][] = ['id' => (int)$fila['id'], 'base' => $base, 'debe' => $nuevoDebe];
        $plan['debe_antes'] += $debe;
        $plan['total_descuento'] += $debe - $nuevoDebe;
    }

    return $plan;
}

// tabla, tabla de detalle, columna id, columna de numeración y estado inicial de cada documento.
function documentosPagoCliente(): array
{
    return [
        'cobro' => ['cobros', 'cobros_det', 'id_cobro', 'numero_cobro', 'cerrado'],
        'factura' => ['facturas', 'facturas_det', 'id_factura', 'numero_borrador', 'abierto'],
    ];
}

function tablasInnoDbPagosCliente(mysqli $conex, array $tablas): bool
{
    $marcadores = implode(', ', array_fill(0, count($tablas), '?'));
    $stmt = $conex->prepare(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($marcadores) AND ENGINE = 'InnoDB'"
    );
    $stmt->bind_param(str_repeat('s', count($tablas)), ...$tablas);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0] === count($tablas);
}

function columnaAnticipoPagosCliente(mysqli $conex): bool
{
    $resultado = $conex->query(
        "SELECT COUNT(*) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pagos_clientes' AND COLUMN_NAME = 'anticipo'"
    );
    return (int)$resultado->fetch_row()[0] === 1;
}

// Serializa la numeración de los documentos generados desde los pagos del cliente.
function bloquearNumeracionDocumentoPago(mysqli $conex, string $tipo): bool
{
    $tabla = documentosPagoCliente()[$tipo][0];
    $bloqueo = $conex->query("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':numeracion:$tabla'), 256), 10)");
    return (int)$bloqueo->fetch_row()[0] === 1;
}

// Crea un cobro o una factura borrador de una sola línea. Requiere transacción y bloqueo de numeración.
function crearDocumentoPagoCliente(mysqli $conex, string $tipo, array $datos): int
{
    [$tabla, $tablaDetalle, $columnaId, $columnaNumero, $estadoDocumento] = documentosPagoCliente()[$tipo];
    $numero = (int)$conex->query("SELECT COALESCE(MAX($columnaNumero), 0) + 1 FROM $tabla")->fetch_row()[0];
    $importe = $datos['importe'];
    $documento = $conex->prepare(
        "INSERT INTO $tabla (origen, $columnaNumero, estado, fecha, codigo_cliente, tipo_dato_fact, forma_pago,
                             id_vendedor, id_general, ejercicio_contable, iva, vmat, valor_cobrado, vbase, total, valorar)
         VALUES (?, ?, ?, CURRENT_DATE(), ?, 'c', ?, ?, ?, YEAR(CURRENT_DATE()), 0, ?, ?, ?, ?, 'si')"
    );
    $documento->bind_param('sisiiiidddd', $datos['origen'], $numero, $estadoDocumento, $datos['titular'],
        $datos['forma_pago'], $datos['id_usuario'], $datos['id_general'], $importe, $importe, $importe, $importe);
    $documento->execute();
    $idDocumento = $conex->insert_id;

    $detalle = $conex->prepare(
        "INSERT INTO $tablaDetalle ($columnaId, id_articulo, codigo_articulo, descripcion, univen, cantidad, precio_uni,
                                    dto, importe, iva, lorigen, idorigen)
         VALUES (?, 0, ?, ?, '1', 1, ?, 0, ?, 0, ?, ?)"
    );
    $detalle->bind_param('issddsi', $idDocumento, $datos['codigo_articulo'], $datos['descripcion'], $importe, $importe,
        $datos['lorigen'], $datos['idorigen']);
    $detalle->execute();

    return $idDocumento;
}

// Borra el cobro o la factura borrador del anticipo. Una factura emitida solo se anula con una rectificativa.
function eliminarDocumentosAnticipoCliente(mysqli $conex, int $idAnticipo): ?string
{
    $idOrigen = (string)$idAnticipo;
    $consultaCobros = $conex->prepare(
        "SELECT DISTINCT c.id_cobro FROM cobros c
         INNER JOIN cobros_det cd ON cd.id_cobro = c.id_cobro
         WHERE cd.lorigen = 'anticipo_cliente' AND cd.idorigen = ? FOR UPDATE"
    );
    $consultaCobros->bind_param('s', $idOrigen);
    $consultaCobros->execute();
    $cobros = array_column($consultaCobros->get_result()->fetch_all(MYSQLI_ASSOC), 'id_cobro');

    $condicion = "(fd.lorigen = 'anticipo_cliente' AND fd.idorigen = ?)";
    $parametros = [$idOrigen];
    if ($cobros) {
        // También las facturas generadas después a partir del cobro del anticipo.
        $condicion .= ' OR f.origen IN (' . implode(', ', array_fill(0, count($cobros), '?')) . ')';
        foreach ($cobros as $idCobro) {
            $parametros[] = 'cobro_' . $idCobro;
        }
    }
    $consultaFacturas = $conex->prepare(
        "SELECT DISTINCT f.id_factura, f.numero_borrador, f.numero_factura, f.estado, f.id_verifactu
         FROM facturas f
         LEFT JOIN facturas_det fd ON fd.id_factura = f.id_factura
         WHERE $condicion FOR UPDATE"
    );
    $consultaFacturas->bind_param(str_repeat('s', count($parametros)), ...$parametros);
    $consultaFacturas->execute();
    $facturas = $consultaFacturas->get_result()->fetch_all(MYSQLI_ASSOC);

    $consultaCobrosFactura = $conex->prepare('SELECT COUNT(*) FROM cobros_facturas WHERE id_factura = ?');
    foreach ($facturas as $factura) {
        $numeroFactura = trim((string)$factura['numero_factura']);
        if ($factura['estado'] !== 'abierto' || !in_array($numeroFactura, ['', '0'], true) || (int)$factura['id_verifactu'] > 0) {
            $numero = in_array($numeroFactura, ['', '0'], true)
                ? 'del borrador nº ' . $factura['numero_borrador']
                : 'nº ' . $numeroFactura;
            return 'La factura ' . $numero . ' de este anticipo ya está emitida o enviada a VeriFactu. '
                . 'Para anularla haz una factura rectificativa.';
        }
        $idFactura = (string)$factura['id_factura'];
        $consultaCobrosFactura->bind_param('s', $idFactura);
        $consultaCobrosFactura->execute();
        if ((int)$consultaCobrosFactura->get_result()->fetch_row()[0] > 0) {
            return 'La factura borrador nº ' . $factura['numero_borrador'] . ' tiene cobros registrados. Elimínalos antes de anular el anticipo.';
        }
    }

    $borrarDetalleFactura = $conex->prepare('DELETE FROM facturas_det WHERE id_factura = ?');
    $borrarFactura = $conex->prepare('DELETE FROM facturas WHERE id_factura = ?');
    foreach ($facturas as $factura) {
        $idFactura = (int)$factura['id_factura'];
        $borrarDetalleFactura->bind_param('i', $idFactura);
        $borrarDetalleFactura->execute();
        $borrarFactura->bind_param('i', $idFactura);
        $borrarFactura->execute();
    }

    $borrarDetalleCobro = $conex->prepare('DELETE FROM cobros_det WHERE id_cobro = ?');
    $borrarCobro = $conex->prepare('DELETE FROM cobros WHERE id_cobro = ?');
    foreach ($cobros as $idCobro) {
        $idCobro = (int)$idCobro;
        $borrarDetalleCobro->bind_param('i', $idCobro);
        $borrarDetalleCobro->execute();
        $borrarCobro->bind_param('i', $idCobro);
        $borrarCobro->execute();
    }

    return null;
}
