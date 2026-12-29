<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../includes/conex.php';
require_once __DIR__ . '/../../includes/funciones.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$idPresupuesto = (int)($_POST['idPresupuesto'] ?? 0);
$idGeneral = (int)($_SESSION['id_general'] ?? 0);
if ($idPresupuesto <= 0 || $idGeneral <= 0 || empty($_SESSION['login_id'])) {
    echo json_encode(['success' => false, 'message' => 'No se ha podido identificar el presupuesto.']);
    exit;
}

if (!comprobarPermiso('editar_presupuesto')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permiso para aceptar presupuestos.']);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $motores = $conex->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('presupuestos', 'pagos_clientes') AND ENGINE = 'InnoDB'"
    );
    if ((int)$motores->fetch_row()[0] !== 2) {
        http_response_code(503);
        echo json_encode(['success' => false, 'message' => 'Se requiere la migración a InnoDB para registrar los cargos del presupuesto.']);
        return;
    }

    $conex->begin_transaction();
    $consulta = $conex->prepare(
        'SELECT estado, codigo_cliente, CURRENT_DATE() AS fecha_cargo
         FROM presupuestos WHERE id_presupuesto = ? AND id_general = ? FOR UPDATE'
    );
    $consulta->bind_param('ii', $idPresupuesto, $idGeneral);
    $consulta->execute();
    $presupuesto = $consulta->get_result()->fetch_assoc();

    if (!$presupuesto || !in_array($presupuesto['estado'], ['abierto', 'aceptado'], true)) {
        echo json_encode(['success' => false, 'message' => 'Solo se pueden aceptar presupuestos abiertos.']);
        return;
    }

    if ($presupuesto['estado'] === 'aceptado') {
        echo json_encode(['success' => true]);
        return;
    }

    $codigoCliente = (int)$presupuesto['codigo_cliente'];
    if ($codigoCliente <= 0) {
        echo json_encode(['success' => false, 'message' => 'El presupuesto debe tener un cliente para registrar sus cargos.']);
        return;
    }

    // El bloqueo por cliente se mantiene hasta cerrar la conexión, después del commit o rollback.
    $bloqueo = $conex->prepare("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':pagos_clientes:', ?), 256), 10)");
    $bloqueo->bind_param('i', $codigoCliente);
    $bloqueo->execute();
    if ((int)$bloqueo->get_result()->fetch_row()[0] !== 1) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Se están registrando cargos para este cliente. Inténtalo de nuevo en unos segundos.']);
        return;
    }

    $consultaNumero = $conex->prepare('SELECT COALESCE(MAX(numero_pago), 0) FROM pagos_clientes WHERE codigo_cliente = ?');
    $consultaNumero->bind_param('i', $codigoCliente);
    $consultaNumero->execute();
    $numeroPago = (int)$consultaNumero->get_result()->fetch_row()[0];

    $piezas = [
        11, 12, 13, 14, 15, 16, 17, 18,
        21, 22, 23, 24, 25, 26, 27, 28,
        31, 32, 33, 34, 35, 36, 37, 38,
        41, 42, 43, 44, 45, 46, 47, 48,
    ];
    $columnasPiezas = '`' . implode('`, `', $piezas) . '`';
    $consultaDetalles = $conex->prepare(
        "SELECT codigo_articulo, descripcion, importe, $columnasPiezas
         FROM presupuestos_det WHERE id_presupuesto = ? ORDER BY id_presupuesto_det"
    );
    $consultaDetalles->bind_param('s', $idPresupuesto);
    $consultaDetalles->execute();
    $detalles = $consultaDetalles->get_result();

    $parametrosPiezas = implode(', ', array_fill(0, count($piezas), '?'));
    $tiposPago = 'iisssd' . str_repeat('i', count($piezas));
    $insertarPago = $conex->prepare(
        "INSERT INTO pagos_clientes (
            codigo_cliente, numero_pago, fecha, fecha_plazo, fecha_pago, codigo_articulo, descripcion,
            id_colaborador, actos, debe, paga, $columnasPiezas
         ) VALUES (?, ?, ?, '0000-00-00', '0000-00-00', ?, ?, 0, 0, ?, 0, $parametrosPiezas)"
    );
    while ($detalle = $detalles->fetch_assoc()) {
        $indices = [];
        foreach ($piezas as $indice => $pieza) {
            if ((int)$detalle[$pieza] === 1) {
                $indices[] = $indice;
            }
        }

        // Sin piezas se registra un solo cargo sin marcar ninguna columna.
        if (!$indices) {
            $indices[] = null;
        }
        $totalCentimos = (int)round((float)$detalle['importe'] * 100);
        $cuota = intdiv($totalCentimos, count($indices));
        $resto = $totalCentimos % count($indices);
        foreach ($indices as $posicion => $indice) {
            $valoresPiezas = array_fill(0, count($piezas), 0);
            if ($indice !== null) {
                $valoresPiezas[$indice] = 1;
            }
            $centimos = $cuota;
            if ($posicion < abs($resto)) {
                $centimos += $resto <=> 0;
            }
            $parametros = [
                $codigoCliente, ++$numeroPago, $presupuesto['fecha_cargo'],
                $detalle['codigo_articulo'], $detalle['descripcion'], $centimos / 100, ...$valoresPiezas,
            ];
            $insertarPago->bind_param($tiposPago, ...$parametros);
            $insertarPago->execute();
        }
    }

    $actualizarEstado = $conex->prepare("UPDATE presupuestos SET estado = 'aceptado' WHERE id_presupuesto = ? AND id_general = ?");
    $actualizarEstado->bind_param('ii', $idPresupuesto, $idGeneral);
    $actualizarEstado->execute();
    $conex->commit();

    echo json_encode(['success' => true]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al aceptar el presupuesto.']);
} finally {
    $conex->close();
}
