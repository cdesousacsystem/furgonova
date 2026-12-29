<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

function guardarPresupuestoNuevo(mysqli $conex, array $cabecera, ?int $idPlantilla = null): int
{
    $tablas = $idPlantilla === null
        ? 'presupuestos WRITE'
        : 'presupuestos WRITE, presupuestos_det WRITE, clientes READ, articulos READ';

    // Las tablas de presupuestos usan MyISAM. El bloqueo protege la numeración y la copia.
    if (!$conex->query("LOCK TABLES $tablas")) {
        throw new RuntimeException($conex->error);
    }

    $idPresupuesto = 0;
    try {
        $numero = $conex->query('SELECT COALESCE(MAX(numero_presupuesto), 0) + 1 AS numero FROM presupuestos')
            ->fetch_assoc()['numero'];
        $cabecera['numero_presupuesto'] = $numero;

        $lineas = [];
        if ($idPlantilla !== null) {
            [$cabecera, $lineas] = prepararCopiaPresupuesto($conex, $cabecera, $idPlantilla);
        }

        insertarFilaPresupuesto($conex, 'presupuestos', $cabecera);
        $idPresupuesto = $conex->insert_id;
        foreach ($lineas as $linea) {
            $linea['id_presupuesto'] = $idPresupuesto;
            insertarFilaPresupuesto($conex, 'presupuestos_det', $linea);
        }

        return $idPresupuesto;
    } catch (Throwable $error) {
        if ($idPresupuesto && $idPlantilla !== null) {
            $conex->query("DELETE FROM presupuestos_det WHERE id_presupuesto = '$idPresupuesto'");
            $conex->query("DELETE FROM presupuestos WHERE id_presupuesto = $idPresupuesto");
        }
        throw $error;
    } finally {
        $conex->query('UNLOCK TABLES');
    }
}

function prepararCopiaPresupuesto(mysqli $conex, array $destino, int $idPlantilla): array
{
    $idGeneral = (int)$destino['id_general'];
    $plantilla = $conex->query(
        "SELECT * FROM presupuestos
         WHERE id_presupuesto = $idPlantilla AND id_general = $idGeneral AND plantilla = 1"
    )->fetch_assoc();
    if (!$plantilla) {
        throw new DomainException('La plantilla seleccionada ya no está disponible.');
    }

    $codigoCliente = (int)$destino['codigo_cliente'];
    $cliente = $conex->query(
        "SELECT codigo_cliente, nombre, apellidos, cif, telefono, movil FROM clientes
         WHERE codigo_cliente = $codigoCliente"
    )->fetch_assoc();
    if (!$cliente) {
        throw new DomainException('Selecciona un cliente para crear el presupuesto desde una plantilla.');
    }

    $detalles = $conex->query(
        "SELECT presupuestos_det.*, articulos.pvp1 AS precio_actual
         FROM presupuestos_det
         LEFT JOIN articulos ON articulos.id_articulo = presupuestos_det.id_articulo
         WHERE presupuestos_det.id_presupuesto = '$idPlantilla'
         ORDER BY presupuestos_det.id_presupuesto_det"
    );
    $lineas = [];
    $subtotal = 0;
    $descuentos = 0;
    while ($linea = $detalles->fetch_assoc()) {
        $esLineaManual = (int)$linea['id_articulo'] === 0;
        if (!$esLineaManual && $linea['precio_actual'] === null) {
            throw new DomainException('No se encuentra un precio vigente para el artículo «' . $linea['descripcion'] . '».');
        }

        if (!$esLineaManual) {
            $linea['precio_uni'] = $linea['precio_actual'];
        }
        $bruto = $linea['cantidad'] * $linea['precio_uni'];
        $descuento = $bruto * $linea['dto'] / 100;
        $linea['importe'] = round($bruto - $descuento, 4);
        $subtotal += $bruto;
        $descuentos += $descuento;
        unset($linea['id_presupuesto_det'], $linea['precio_actual']);
        $lineas[] = $linea;
    }

    $base = $subtotal - $descuentos;
    $iva = $base * $plantilla['iva'] / 100;
    $telefonos = array_filter([(string)$cliente['telefono'], (string)$cliente['movil']], 'strlen');

    unset($plantilla['id_presupuesto']);
    $cabecera = array_replace($plantilla, [
        'plantilla' => 0,
        'numero_presupuesto' => $destino['numero_presupuesto'],
        'fecha' => $destino['fecha'],
        'codigo_cliente' => $cliente['codigo_cliente'],
        'nombre_cliente' => trim($cliente['nombre'] . ' ' . $cliente['apellidos']),
        'cif_cliente' => $cliente['cif'],
        'tel_cliente' => implode(' / ', $telefonos),
        'estado' => 'abierto',
        'valor_cobrado' => 0,
        'vmat' => round($subtotal, 4),
        'vmano' => 0,
        'vdto' => round($descuentos, 4),
        'vbase' => round($base, 4),
        'viva' => round($iva, 4),
        'total' => round($base + $iva, 2),
    ]);

    return [$cabecera, $lineas];
}

function insertarFilaPresupuesto(mysqli $conex, string $tabla, array $fila): void
{
    // Las columnas proceden de la consulta de origen o de la cabecera definida en PHP.
    $columnas = '`' . implode('`, `', array_keys($fila)) . '`';
    $marcadores = implode(', ', array_fill(0, count($fila), '?'));
    $stmt = $conex->prepare("INSERT INTO $tabla ($columnas) VALUES ($marcadores)");
    if (!$stmt) {
        throw new RuntimeException($conex->error);
    }

    $valores = array_values($fila);
    $stmt->bind_param(str_repeat('s', count($valores)), ...$valores);
    if (!$stmt->execute()) {
        throw new RuntimeException($stmt->error);
    }
}
