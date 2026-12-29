<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$id_presupuesto = isset($_POST['id_presupuesto']) ? (int)$_POST['id_presupuesto'] : 0;
$detalles = [];
$texto = "Se ha generado un plan de tratamiento";

if ($id_presupuesto <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID de presupuesto inválido']);
    exit;
}

$buscarPlanVinculado = static function (mysqli $conex, int $idPresupuesto): int {
    $sql = "SELECT c.id_plan_tratamiento
            FROM convertidos c
            INNER JOIN planes_tratamiento pt
                ON pt.id_plan_tratamiento = c.id_plan_tratamiento
            WHERE c.id_presupuesto = ?
            ORDER BY c.id DESC
            LIMIT 1";
    $stmt = mysqli_prepare($conex, $sql);
    mysqli_stmt_bind_param($stmt, "i", $idPresupuesto);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $fila = mysqli_fetch_assoc($resultado);
    return $fila ? (int)$fila['id_plan_tratamiento'] : 0;
};

$idPlanExistente = $buscarPlanVinculado($conex, $id_presupuesto);
if ($idPlanExistente > 0) {
    echo json_encode([
        'success' => true,
        'already_exists' => true,
        'message' => 'El presupuesto ya tiene un plan de tratamiento vinculado',
        'mensaje' => 'El presupuesto ya tiene un plan de tratamiento vinculado',
        'id_plan_tratamiento' => $idPlanExistente,
    ]);
    exit;
}

$sqlPresupuesto = "SELECT * FROM presupuestos WHERE id_presupuesto = ? LIMIT 1";
$stmtPresupuesto = mysqli_prepare($conex, $sqlPresupuesto);
mysqli_stmt_bind_param($stmtPresupuesto, "i", $id_presupuesto);
mysqli_stmt_execute($stmtPresupuesto);
$resPresupuesto = mysqli_stmt_get_result($stmtPresupuesto);
$presupuesto = mysqli_fetch_assoc($resPresupuesto);

if (!$presupuesto) {
    echo json_encode(['success' => false, 'message' => 'No se ha encontrado el presupuesto']);
    exit;
}

if (isset($_POST['detalles_pc']) && $_POST['detalles_pc'] !== '') {
    $detallesDecodificados = json_decode($_POST['detalles_pc']);
    if (is_array($detallesDecodificados)) {
        $detalles = $detallesDecodificados;
    }
}

if (empty($detalles)) {
    $sqlDetallesPresupuesto = "SELECT id_presupuesto_det, cantidad FROM presupuestos_det WHERE id_presupuesto = ?";
    $stmtDetallesPresupuesto = mysqli_prepare($conex, $sqlDetallesPresupuesto);
    mysqli_stmt_bind_param($stmtDetallesPresupuesto, "i", $id_presupuesto);
    mysqli_stmt_execute($stmtDetallesPresupuesto);
    $resultDetallesPresupuesto = mysqli_stmt_get_result($stmtDetallesPresupuesto);
    while ($detallePresupuesto = mysqli_fetch_assoc($resultDetallesPresupuesto)) {
        $detalles[] = (object) [
            'id' => $detallePresupuesto['id_presupuesto_det'] . '_0',
            'cantidad' => $detallePresupuesto['cantidad'],
        ];
    }
}

if (empty($detalles)) {
    echo json_encode(['success' => false, 'message' => 'El presupuesto no tiene lineas para generar el plan de tratamiento']);
    exit;
}

$nombreBloqueo = 'generar_plan_presupuesto_' . $id_presupuesto;
$sqlAdquirirBloqueo = "SELECT GET_LOCK(?, 10) AS adquirido";
$stmtAdquirirBloqueo = mysqli_prepare($conex, $sqlAdquirirBloqueo);
mysqli_stmt_bind_param($stmtAdquirirBloqueo, "s", $nombreBloqueo);
mysqli_stmt_execute($stmtAdquirirBloqueo);
$filaBloqueo = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAdquirirBloqueo));

if (!$filaBloqueo || (int)$filaBloqueo['adquirido'] !== 1) {
    echo json_encode([
        'success' => false,
        'message' => 'Ya se está generando un plan para este presupuesto. Inténtalo de nuevo en unos segundos.',
    ]);
    exit;
}

$liberarBloqueo = static function (mysqli $conex, string $nombreBloqueo): void {
    try {
        $stmt = mysqli_prepare($conex, "SELECT RELEASE_LOCK(?)");
        mysqli_stmt_bind_param($stmt, "s", $nombreBloqueo);
        mysqli_stmt_execute($stmt);
    } catch (Throwable $e) {
        error_log('No se pudo liberar el bloqueo ' . $nombreBloqueo . ': ' . $e->getMessage());
    }
};

$idPlanTratamiento = 0;
$idConversionCreada = 0;
$idConversionActualizada = 0;
$idPlanAnteriorConversion = 0;

mysqli_begin_transaction($conex);

try {
    $sqlBloquearPresupuesto = "SELECT id_presupuesto FROM presupuestos WHERE id_presupuesto = ? FOR UPDATE";
    $stmtBloquearPresupuesto = mysqli_prepare($conex, $sqlBloquearPresupuesto);
    mysqli_stmt_bind_param($stmtBloquearPresupuesto, "i", $id_presupuesto);
    mysqli_stmt_execute($stmtBloquearPresupuesto);
    mysqli_stmt_get_result($stmtBloquearPresupuesto);

    $idPlanExistente = $buscarPlanVinculado($conex, $id_presupuesto);
    if ($idPlanExistente > 0) {
        mysqli_commit($conex);
        $liberarBloqueo($conex, $nombreBloqueo);
        echo json_encode([
            'success' => true,
            'already_exists' => true,
            'message' => 'El presupuesto ya tiene un plan de tratamiento vinculado',
            'mensaje' => 'El presupuesto ya tiene un plan de tratamiento vinculado',
            'id_plan_tratamiento' => $idPlanExistente,
        ]);
        exit;
    }

    //creamos el plan de tratamiento
    $idGeneral = isset($_SESSION['id_general']) ? (int)$_SESSION['id_general'] : (int)$presupuesto['id_general'];

    $sqlNumero = "SELECT numero_plan_tratamiento FROM planes_tratamiento WHERE id_general = ? ORDER BY numero_plan_tratamiento DESC LIMIT 1";
    $stmtNumero = mysqli_prepare($conex, $sqlNumero);
    mysqli_stmt_bind_param($stmtNumero, "i", $idGeneral);
    mysqli_stmt_execute($stmtNumero);
    $resNumero = mysqli_stmt_get_result($stmtNumero);
    $filaNumero = mysqli_fetch_assoc($resNumero);
    $nuevoNumero = $filaNumero ? ((int)$filaNumero['numero_plan_tratamiento'] + 1) : 1;

    $origen = 'presupuesto';
    $fecha = date('Y-m-d');
    $estadoPlan = 'abierto';
    $codigoCliente = isset($presupuesto['codigo_cliente']) ? $presupuesto['codigo_cliente'] : '';
    $nombreCliente = isset($presupuesto['nombre_cliente']) ? $presupuesto['nombre_cliente'] : '';
    $cifCliente = isset($presupuesto['cif_cliente']) ? $presupuesto['cif_cliente'] : '';
    $telCliente = isset($presupuesto['tel_cliente']) ? $presupuesto['tel_cliente'] : '';
    $idCentro = isset($presupuesto['id_centro']) ? (int)$presupuesto['id_centro'] : 0;
    $numAgente = isset($presupuesto['num_agente']) ? $presupuesto['num_agente'] : '';
    $idVendedor = isset($presupuesto['id_vendedor']) ? (int)$presupuesto['id_vendedor'] : 0;
    $ejercicioContable = isset($presupuesto['ejercicio_contable']) ? (int)$presupuesto['ejercicio_contable'] : (int)date('Y');
    $notas = isset($presupuesto['notas']) ? $presupuesto['notas'] : '';

    $sqlInsertPlan = "INSERT INTO planes_tratamiento (
        origen,
        numero_plan_tratamiento,
        fecha,
        codigo_cliente,
        nombre_cliente,
        cif_cliente,
        tel_cliente,
        id_centro,
        num_agente,
        id_vendedor,
        ejercicio_contable,
        estado,
        notas,
        id_general
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmtInsertPlan = mysqli_prepare($conex, $sqlInsertPlan);
    mysqli_stmt_bind_param(
        $stmtInsertPlan,
        "sisssssisiissi",
        $origen,
        $nuevoNumero,
        $fecha,
        $codigoCliente,
        $nombreCliente,
        $cifCliente,
        $telCliente,
        $idCentro,
        $numAgente,
        $idVendedor,
        $ejercicioContable,
        $estadoPlan,
        $notas,
        $idGeneral
    );

    if (!mysqli_stmt_execute($stmtInsertPlan)) {
        throw new Exception('No se pudo crear la plan de tratamiento');
    }

    $idPlanTratamiento = mysqli_insert_id($conex);

    $sqlConversionExistente = "SELECT id, id_plan_tratamiento FROM convertidos WHERE id_presupuesto = ? ORDER BY id DESC LIMIT 1 FOR UPDATE";
    $stmtConversionExistente = mysqli_prepare($conex, $sqlConversionExistente);
    mysqli_stmt_bind_param($stmtConversionExistente, "i", $id_presupuesto);
    mysqli_stmt_execute($stmtConversionExistente);
    $resConversionExistente = mysqli_stmt_get_result($stmtConversionExistente);
    $conversionExistente = mysqli_fetch_assoc($resConversionExistente);

    if ($conversionExistente) {
        $idConversion = (int)$conversionExistente['id'];
        $idConversionActualizada = $idConversion;
        $idPlanAnteriorConversion = (int)$conversionExistente['id_plan_tratamiento'];
        $sqlActualizarConversion = "UPDATE convertidos SET id_plan_tratamiento = ? WHERE id = ?";
        $stmtActualizarConversion = mysqli_prepare($conex, $sqlActualizarConversion);
        mysqli_stmt_bind_param($stmtActualizarConversion, "ii", $idPlanTratamiento, $idConversion);
        if (!mysqli_stmt_execute($stmtActualizarConversion)) {
            throw new Exception('No se pudo actualizar la vinculación del plan de tratamiento');
        }
    } else {
        $sqlInsertarConversion = "INSERT INTO convertidos (id_presupuesto, id_plan_tratamiento) VALUES (?, ?)";
        $stmtInsertarConversion = mysqli_prepare($conex, $sqlInsertarConversion);
        mysqli_stmt_bind_param($stmtInsertarConversion, "ii", $id_presupuesto, $idPlanTratamiento);
        if (!mysqli_stmt_execute($stmtInsertarConversion)) {
            throw new Exception('No se pudo registrar la vinculación del plan de tratamiento');
        }
        $idConversionCreada = mysqli_insert_id($conex);
    }

    $total = 0;

    // columnas de piezas
    $columnasPiezas = [
        '11', '12', '13', '14', '15', '16', '17', '18',
        '21', '22', '23', '24', '25', '26', '27', '28',
        '31', '32', '33', '34', '35', '36', '37', '38',
        '41', '42', '43', '44', '45', '46', '47', '48'
    ];

    $sqlDetallePresupuesto = "SELECT *
                              FROM presupuestos_det
                              WHERE id_presupuesto_det = ?
                                AND id_presupuesto = ?
                              LIMIT 1";
    $stmtDetallePresupuesto = mysqli_prepare($conex, $sqlDetallePresupuesto);

    foreach ($detalles as $detalle) {

        $partesDetalle = explode('_', (string)($detalle->id ?? ''), 2);
        if (count($partesDetalle) !== 2) {
            throw new Exception('Hay una línea de presupuesto inválida');
        }

        $id = (int)$partesDetalle[0];
        $pieza = (int)$partesDetalle[1];
        $cantidadInput = (int)($detalle->cantidad ?? 0);

        if ($id <= 0 || $cantidadInput <= 0 || ($pieza !== 0 && !in_array((string)$pieza, $columnasPiezas, true))) {
            throw new Exception('Hay una línea de presupuesto inválida');
        }

        // Obtener datos del presupuesto
        mysqli_stmt_bind_param($stmtDetallePresupuesto, "ii", $id, $id_presupuesto);
        mysqli_stmt_execute($stmtDetallePresupuesto);
        $resdet = mysqli_stmt_get_result($stmtDetallePresupuesto);
        $filasdet = mysqli_fetch_assoc($resdet);

        if (!$filasdet) {
            throw new Exception('No se ha encontrado una de las líneas del presupuesto');
        }

        $idArticulo = (int)$filasdet['id_articulo'];
        $codigoArticulo = mysqli_real_escape_string($conex, (string)$filasdet['codigo_articulo']);
        $descripcion = mysqli_real_escape_string($conex, (string)$filasdet['descripcion']);
        $coste = (float)$filasdet['coste'];
        $precioUnitario = (float)$filasdet['precio_uni'];
        $descuento = (float)$filasdet['dto'];
        $ivaDetalle = (float)$filasdet['iva'];

        // 🔹 CASO 1: SIN PIEZAS
        if ($pieza == 0) {

            $cantidad = $cantidadInput;
            $importe = $precioUnitario * $cantidad;

            if ($descuento > 0) {
                $importe -= $importe * ($descuento / 100);
            }

            // piezas todas a 0
            $piezasValores = array_fill(0, count($columnasPiezas), 0);

            $sql = "INSERT INTO planes_tratamiento_det (
                    id_plan_tratamiento, id_articulo, codigo_articulo, descripcion,
                    coste, cantidad, precio_uni, dto, importe, iva,
                    " . implode(',', array_map(fn($c) => "`$c`", $columnasPiezas)) . "
                ) VALUES (
                    '$idPlanTratamiento',
                    '$idArticulo',
                    '$codigoArticulo',
                    '$descripcion',
                    '$coste',
                    '$cantidad',
                    '$precioUnitario',
                    '$descuento',
                    '$importe',
                    '$ivaDetalle',
                    " . implode(',', $piezasValores) . "
                )";

            if (!$conex->query($sql)) {
                throw new Exception('No se pudo crear una línea del plan de tratamiento');
            }
            $total += $importe;

        } else {

            // 🔹 CASO 2: CON PIEZAS

            $campoPieza = $pieza;

            // comprobar si ya existe
            $check = "SELECT * FROM planes_tratamiento_det 
                  WHERE id_plan_tratamiento = '$idPlanTratamiento' 
                  AND id_articulo = '$idArticulo'";

            $resCheck = $conex->query($check);

            if ($resCheck->num_rows == 0) {

                // 🔸 INSERT
                $cantidad = 1;
                $importe = $precioUnitario;

                if ($descuento > 0) {
                    $importe -= $importe * ($descuento / 100);
                }

                // inicializar piezas a 0
                $piezas = array_fill_keys($columnasPiezas, 0);
                $piezas[$campoPieza] = 1;

                $sql = "INSERT INTO planes_tratamiento_det (
                        id_plan_tratamiento, id_articulo, codigo_articulo, descripcion,
                        coste, cantidad, precio_uni, dto, importe, iva,
                        " . implode(',', array_map(fn($c) => "`$c`", $columnasPiezas)) . "
                    ) VALUES (
                        '$idPlanTratamiento',
                        '$idArticulo',
                        '$codigoArticulo',
                        '$descripcion',
                        '$coste',
                        '$cantidad',
                        '$precioUnitario',
                        '$descuento',
                        '$importe',
                        '$ivaDetalle',
                        " . implode(',', $piezas) . "
                    )";

                if (!$conex->query($sql)) {
                    throw new Exception('No se pudo crear una línea del plan de tratamiento');
                }
                $total += $importe;

            } else {

                // 🔸 UPDATE
                $filaExistente = $resCheck->fetch_assoc();

                $nuevaCantidad = $filaExistente['cantidad'] + 1;

                $importe = $filaExistente['precio_uni'] * $nuevaCantidad;

                if ($filaExistente['dto'] > 0) {
                    $importe -= $importe * ($filaExistente['dto'] / 100);
                }

                $sql = "UPDATE planes_tratamiento_det 
                    SET cantidad = '$nuevaCantidad',
                        importe = '$importe',
                        `$campoPieza` = 1
                    WHERE id_plan_tratamiento = '$idPlanTratamiento'
                    AND id_articulo = '$idArticulo'";

                if (!$conex->query($sql)) {
                    throw new Exception('No se pudo actualizar una línea del plan de tratamiento');
                }

                // sumamos solo el incremento (1 unidad)
                $total += $filaExistente['precio_uni'] * (1 - $filaExistente['dto'] / 100);
            }
        }
    }

    // 🔹 UPDATE FINAL DEL TOTAL (UNA SOLA VEZ)
    $ivaPresupuesto = (float)$presupuesto['iva'];
    $formaPago = (int)$presupuesto['forma_pago'];
    $total_con_iva = $total * (1 + $ivaPresupuesto / 100);

    $sqlTotal = "UPDATE planes_tratamiento
                 SET total = ?, iva = ?, forma_pago = ?
                 WHERE id_plan_tratamiento = ?";
    $stmtTotal = mysqli_prepare($conex, $sqlTotal);
    mysqli_stmt_bind_param($stmtTotal, "ddii", $total_con_iva, $ivaPresupuesto, $formaPago, $idPlanTratamiento);
    if (!mysqli_stmt_execute($stmtTotal)) {
        throw new Exception('No se pudo actualizar el total del plan de tratamiento');
    }

    mysqli_commit($conex);
    $liberarBloqueo($conex, $nombreBloqueo);
    echo json_encode([
        'success' => true,
        'already_exists' => false,
        'mensaje' => $texto,
        'id_plan_tratamiento' => $idPlanTratamiento,
    ]);
} catch (Throwable $e) {
    mysqli_rollback($conex);

    try {
        if ($idPlanTratamiento > 0) {
            $stmtLimpiarDetalles = mysqli_prepare($conex, "DELETE FROM planes_tratamiento_det WHERE id_plan_tratamiento = ?");
            mysqli_stmt_bind_param($stmtLimpiarDetalles, "i", $idPlanTratamiento);
            mysqli_stmt_execute($stmtLimpiarDetalles);

            if ($idConversionCreada > 0) {
                $stmtLimpiarConversion = mysqli_prepare($conex, "DELETE FROM convertidos WHERE id = ? AND id_plan_tratamiento = ?");
                mysqli_stmt_bind_param($stmtLimpiarConversion, "ii", $idConversionCreada, $idPlanTratamiento);
                mysqli_stmt_execute($stmtLimpiarConversion);
            } elseif ($idConversionActualizada > 0) {
                $stmtRestaurarConversion = mysqli_prepare($conex, "UPDATE convertidos SET id_plan_tratamiento = ? WHERE id = ? AND id_plan_tratamiento = ?");
                mysqli_stmt_bind_param($stmtRestaurarConversion, "iii", $idPlanAnteriorConversion, $idConversionActualizada, $idPlanTratamiento);
                mysqli_stmt_execute($stmtRestaurarConversion);
            }

            $stmtLimpiarPlan = mysqli_prepare($conex, "DELETE FROM planes_tratamiento WHERE id_plan_tratamiento = ?");
            mysqli_stmt_bind_param($stmtLimpiarPlan, "i", $idPlanTratamiento);
            mysqli_stmt_execute($stmtLimpiarPlan);
        }
    } catch (Throwable $errorLimpieza) {
        error_log('Error al limpiar una generación fallida del presupuesto ' . $id_presupuesto . ': ' . $errorLimpieza->getMessage());
    }

    $liberarBloqueo($conex, $nombreBloqueo);
    error_log('Error al generar plan desde presupuesto ' . $id_presupuesto . ': ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'No se ha podido generar el plan de tratamiento',
    ]);
}
