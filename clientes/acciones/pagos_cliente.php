<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../includes/conex.php';
require_once __DIR__ . '/../../includes/funciones.php';
require_once __DIR__ . '/../../includes/saldo_pagos_cliente.php';
require_once __DIR__ . '/../../includes/deudas_clientes.php';

header('Content-Type: application/json; charset=UTF-8');

function responderPagoCliente(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_INVALID_UTF8_SUBSTITUTE);
}

// El pago ya está guardado: un fallo al recalcular la deuda no debe deshacerlo.
function recalcularDeudaTrasAnticipo(mysqli $conex, int $codigoCliente): void
{
    try {
        recalcularDeudaPaciente($conex, $codigoCliente);
    } catch (Throwable $error) {
        error_log($error->getMessage());
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderPagoCliente(['message' => 'Método no permitido.'], 405);
    return;
}

$accion = $_POST['accion'] ?? '';
$codigoCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$codigoCliente || !in_array($accion, ['listar', 'listar_profesionales', 'asignar_profesional', 'realizar', 'editar', 'borrar', 'anticipo', 'anular_anticipo', 'descuento'], true)) {
    responderPagoCliente(['message' => 'Solicitud de pagos no válida.'], 400);
    return;
}

if (empty($_SESSION['login_id']) || !comprobarPermiso('ver_submenu_clientes_listado-de-clientes')) {
    responderPagoCliente(['message' => 'No tienes permiso para consultar los pagos.'], 403);
    return;
}

$puedeEditar = comprobarPermiso('editar_cobro');
$puedeBorrar = comprobarPermiso('borrar_cobro');
$puedeCobrar = in_array($accion, ['listar', 'anticipo'], true) && comprobarPermiso('crear_cobro');
$puedeFacturar = in_array($accion, ['listar', 'anticipo'], true)
    && (comprobarPermiso('crear_factura') || comprobarPermiso('crear_factura-desde-cliente'));
$idUsuario = (int)$_SESSION['login_id'];
$idGeneral = (int)($_SESSION['id_general'] ?? 0);
$csrf = $_SESSION['csrf_pagos_cliente'] ?? '';
session_write_close();

$piezas = [
    11, 12, 13, 14, 15, 16, 17, 18,
    21, 22, 23, 24, 25, 26, 27, 28,
    31, 32, 33, 34, 35, 36, 37, 38,
    41, 42, 43, 44, 45, 46, 47, 48,
];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mensajeMigracion = 'Aplica la migración clientes/sql_anticipos_pagos_cliente.sql para gestionar anticipos.';

try {
    $tieneAnticipo = columnaAnticipoPagosCliente($conex);

    if ($accion === 'listar') {
        $columnaAnticipo = $tieneAnticipo ? 'p.anticipo' : '0 AS anticipo';
        // Alias p en todas las columnas: el cruce con usuarios solo aporta el nombre del colaborador.
        $columnasPiezasPago = 'p.`' . implode('`, p.`', $piezas) . '`';
        $stmt = $conex->prepare(
            "SELECT p.id, p.numero_pago, p.fecha, p.estado, p.codigo_articulo, p.descripcion, p.id_colaborador,
                    COALESCE(u.nombre, '') AS nombre_colaborador, p.actos, p.debe, p.paga, p.forma_pago,
                    p.importe_tratamiento, p.descuento, $columnaAnticipo, $columnasPiezasPago
             FROM pagos_clientes p
             LEFT JOIN usuarios u ON u.id_usuario = p.id_colaborador
             WHERE p.codigo_cliente = ?"
        );
        $stmt->bind_param('i', $codigoCliente);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $pagos = [];
        while ($pago = $resultado->fetch_assoc()) {
            $seleccionadas = [];
            foreach ($piezas as $pieza) {
                if ((int)$pago[$pieza] !== 0) {
                    $seleccionadas[] = $pieza;
                }
                unset($pago[$pieza]);
            }
            $pago['piezas'] = implode(', ', $seleccionadas);
            $pagos[] = $pago;
        }
        responderPagoCliente([
            'data' => $pagos, 'puedeEditar' => $puedeEditar, 'puedeBorrar' => $puedeBorrar,
            'puedeCobrar' => $puedeCobrar, 'puedeFacturar' => $puedeFacturar,
        ]);
        return;
    }

    // Profesionales que se pueden asignar a una línea: solo usuarios activos. Es de solo lectura, como listar.
    if ($accion === 'listar_profesionales') {
        $resultado = $conex->query("SELECT id_usuario, nombre FROM usuarios WHERE activo = 's' ORDER BY nombre, id_usuario");
        $profesionales = [];
        while ($usuario = $resultado->fetch_assoc()) {
            $profesionales[] = ['id' => (int)$usuario['id_usuario'], 'nombre' => $usuario['nombre']];
        }
        responderPagoCliente(['data' => $profesionales]);
        return;
    }

    $token = $_POST['csrf'] ?? '';
    $permisos = [
        'editar' => $puedeEditar, 'borrar' => $puedeBorrar, 'anticipo' => $puedeCobrar, 'anular_anticipo' => $puedeBorrar,
        'descuento' => $puedeEditar, 'asignar_profesional' => $puedeEditar, 'realizar' => $puedeEditar,
    ];
    if (!$csrf || !is_string($token) || !hash_equals($csrf, $token) || !$permisos[$accion]) {
        responderPagoCliente(['message' => 'No tienes permiso para realizar esta acción.'], 403);
        return;
    }

    if ($accion === 'anticipo') {
        $positivo = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
        $formaPago = filter_input(INPUT_POST, 'forma_pago', FILTER_VALIDATE_INT, $positivo);
        $ultimoId = filter_input(INPUT_POST, 'ultimo_id', FILTER_VALIDATE_INT, $positivo);
        $saldoConfirmado = filter_input(INPUT_POST, 'saldo_centimos', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tipoDocumento = $_POST['tipo'] ?? 'nada';
        if (!$formaPago || !$ultimoId || !$saldoConfirmado
            || !is_string($tipoDocumento) || !in_array($tipoDocumento, ['nada', 'cobro', 'factura'], true)) {
            responderPagoCliente(['message' => 'Indica la forma de pago, el documento a generar y confirma el saldo pendiente.'], 422);
            return;
        }

        $generaDocumento = $tipoDocumento !== 'nada';
        if ($tipoDocumento === 'factura' && !$puedeFacturar) {
            responderPagoCliente(['message' => 'No tienes permiso para generar facturas.'], 403);
            return;
        }
        if ($generaDocumento && !$idGeneral) {
            responderPagoCliente(['message' => 'No se ha podido identificar la empresa de la sesión.'], 403);
            return;
        }
        if ($generaDocumento && $formaPago > 99) {
            responderPagoCliente(['message' => 'Selecciona una forma de pago compatible con los documentos.'], 422);
            return;
        }
        if (!$tieneAnticipo) {
            responderPagoCliente(['message' => $mensajeMigracion], 503);
            return;
        }
        if ($generaDocumento
            && !tablasInnoDbPagosCliente($conex, array_merge(['pagos_clientes'], array_slice(documentosPagoCliente()[$tipoDocumento], 0, 2)))) {
            responderPagoCliente(['message' => 'Aplica la migración de cobros y facturas para generar el documento.'], 503);
            return;
        }

        try {
            // Mismo orden de bloqueos que el cobro por línea: numeración y después cliente.
            if ($generaDocumento && !bloquearNumeracionDocumentoPago($conex, $tipoDocumento)) {
                responderPagoCliente(['message' => 'Hay otro documento en proceso. Vuelve a intentarlo.'], 409);
                return;
            }
            if (!bloquearPagosCliente($conex, $codigoCliente)) {
                responderPagoCliente(['message' => 'Hay un pago del cliente en proceso. Vuelve a intentarlo.'], 409);
                return;
            }

            $conex->begin_transaction();
            $resumen = resumenPagosCliente($conex, $codigoCliente);
            if ($resumen['saldo'] !== $saldoConfirmado || $resumen['ultimo_id'] !== $ultimoId) {
                responderPagoCliente(['message' => 'El saldo pendiente ha cambiado. Revisa la lista actualizada antes de cobrar.'], 409);
                return;
            }
            if ($resumen['saldo'] > 9999999999) {
                responderPagoCliente(['message' => 'El saldo pendiente supera el importe que admite una línea de pago.'], 422);
                return;
            }

            $consultaForma = $conex->prepare('SELECT nombre FROM formas_pago WHERE forma_pago = ? AND activo = 1');
            $consultaForma->bind_param('i', $formaPago);
            $consultaForma->execute();
            $forma = $consultaForma->get_result()->fetch_assoc();
            if (!$forma) {
                responderPagoCliente(['message' => 'Selecciona una forma de pago activa.'], 422);
                return;
            }

            $numeroPago = $resumen['ultimo_numero'] + 1;
            $descripcion = 'Pago anticipado mediante ' . $forma['nombre'];
            $importe = $resumen['saldo'] / 100;
            $stmt = $conex->prepare(
                "INSERT INTO pagos_clientes (codigo_cliente, numero_pago, fecha, fecha_plazo, fecha_pago, codigo_articulo,
                                             descripcion, id_colaborador, actos, debe, paga, estado, forma_pago, anticipo)
                 VALUES (?, ?, CURRENT_DATE(), '0000-00-00', CURRENT_DATE(), '', ?, 0, 0, 0, ?, 'r', ?, 1)"
            );
            $stmt->bind_param('iisdi', $codigoCliente, $numeroPago, $descripcion, $importe, $formaPago);
            $stmt->execute();
            $idAnticipo = $conex->insert_id;
            $importeGuardado = $conex->prepare('SELECT CAST(paga AS DECIMAL(10,2)) FROM pagos_clientes WHERE id = ?');
            $importeGuardado->bind_param('i', $idAnticipo);
            $importeGuardado->execute();
            if ((int)round((float)$importeGuardado->get_result()->fetch_row()[0] * 100) !== $resumen['saldo']) {
                responderPagoCliente(['message' => 'No se pudo guardar el anticipo con la precisión de céntimos requerida.'], 422);
                return;
            }

            $idDocumento = 0;
            if ($generaDocumento) {
                $idDocumento = crearDocumentoPagoCliente($conex, $tipoDocumento, [
                    'origen' => 'anticipo_cliente_' . $idAnticipo,
                    'titular' => $codigoCliente,
                    'forma_pago' => $formaPago,
                    'id_usuario' => $idUsuario,
                    'id_general' => $idGeneral,
                    'codigo_articulo' => '',
                    'descripcion' => $descripcion,
                    'importe' => $importe,
                    'lorigen' => 'anticipo_cliente',
                    'idorigen' => $idAnticipo,
                ]);
            }
            $conex->commit();
            if ($generaDocumento) {
                recalcularDeudaTrasAnticipo($conex, $codigoCliente);
            }
            responderPagoCliente([
                'success' => true, 'id_pago' => $idAnticipo, 'tipo' => $tipoDocumento, 'id_documento' => $idDocumento,
            ]);
        } finally {
            $conex->rollback();
            $conex->query('DO RELEASE_ALL_LOCKS()');
        }
        return;
    }

    if ($accion === 'descuento') {
        $porcentaje = $_POST['porcentaje'] ?? '';
        $lineasConfirmadas = $_POST['lineas'] ?? '';
        $debeConfirmado = filter_input(INPUT_POST, 'debe_centimos', FILTER_VALIDATE_INT);
        $descuentoConfirmado = filter_input(INPUT_POST, 'total_centimos', FILTER_VALIDATE_INT);
        if (!is_string($porcentaje) || !preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $porcentaje) || (float)$porcentaje > 100) {
            responderPagoCliente(['message' => 'Indica un descuento entre 0 y 100, con dos decimales como máximo.'], 422);
            return;
        }
        if (!is_string($lineasConfirmadas) || !preg_match('/^\d+(?:,\d+)*$/D', $lineasConfirmadas)
            || $debeConfirmado === false || $debeConfirmado === null
            || $descuentoConfirmado === false || $descuentoConfirmado === null) {
            responderPagoCliente(['message' => 'Confirma las líneas a las que se aplica el descuento.'], 422);
            return;
        }
        $puntosDescuento = (int)round((float)$porcentaje * 100);

        try {
            if (!bloquearPagosCliente($conex, $codigoCliente)) {
                responderPagoCliente(['message' => 'Hay un pago del cliente en proceso. Vuelve a intentarlo.'], 409);
                return;
            }

            $conex->begin_transaction();
            $plan = planDescuentoPagosCliente($conex, $codigoCliente, $puntosDescuento, $tieneAnticipo);
            if ($plan['anticipo_activo']) {
                responderPagoCliente(['message' => 'El paciente tiene un anticipo activo. Anúlalo antes de aplicar un descuento.'], 409);
                return;
            }
            if (!$plan['lineas']) {
                responderPagoCliente(['message' => 'No hay líneas sin pagos a las que aplicar el descuento.'], 422);
                return;
            }

            // Solo se aplica si las líneas siguen siendo las de la vista previa.
            $idsConfirmados = array_map('intval', explode(',', $lineasConfirmadas));
            sort($idsConfirmados);
            if ($idsConfirmados !== array_column($plan['lineas'], 'id')
                || $plan['debe_antes'] !== $debeConfirmado || $plan['total_descuento'] !== $descuentoConfirmado) {
                responderPagoCliente(['message' => 'Los pagos han cambiado. Revisa la lista actualizada antes de aplicar el descuento.'], 409);
                return;
            }

            $descuento = $puntosDescuento / 100;
            $actualizar = $conex->prepare(
                'UPDATE pagos_clientes SET importe_tratamiento = ?, descuento = ?, debe = ? WHERE id = ? AND codigo_cliente = ?'
            );
            foreach ($plan['lineas'] as $linea) {
                $importe = $linea['base'] / 100;
                $debe = $linea['debe'] / 100;
                $actualizar->bind_param('dddii', $importe, $descuento, $debe, $linea['id'], $codigoCliente);
                $actualizar->execute();
            }
            $conex->commit();
            responderPagoCliente([
                'success' => true, 'lineas' => count($plan['lineas']), 'total_centimos' => $plan['total_descuento'],
            ]);
        } finally {
            $conex->rollback();
            $conex->query('DO RELEASE_ALL_LOCKS()');
        }
        return;
    }

    $idPago = filter_input(INPUT_POST, 'id_pago', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$idPago) {
        responderPagoCliente(['message' => 'El pago no es válido.'], 400);
        return;
    }

    if ($accion === 'anular_anticipo') {
        if (!$tieneAnticipo) {
            responderPagoCliente(['message' => $mensajeMigracion], 503);
            return;
        }
        if (!tablasInnoDbPagosCliente($conex, ['pagos_clientes', 'cobros', 'cobros_det', 'facturas', 'facturas_det'])) {
            responderPagoCliente(['message' => 'Aplica la migración de cobros y facturas para anular anticipos.'], 503);
            return;
        }

        try {
            if (!bloquearPagosCliente($conex, $codigoCliente)) {
                responderPagoCliente(['message' => 'Hay un pago del cliente en proceso. Vuelve a intentarlo.'], 409);
                return;
            }

            $conex->begin_transaction();
            $consulta = $conex->prepare(
                'SELECT descripcion, paga, estado, anticipo FROM pagos_clientes WHERE id = ? AND codigo_cliente = ? FOR UPDATE'
            );
            $consulta->bind_param('ii', $idPago, $codigoCliente);
            $consulta->execute();
            $pago = $consulta->get_result()->fetch_assoc();
            if (!$pago) {
                responderPagoCliente(['message' => 'No se ha encontrado ese pago del cliente.'], 404);
                return;
            }
            if ((int)$pago['anticipo'] !== 1) {
                responderPagoCliente(['message' => 'Solo se pueden anular pagos anticipados.'], 422);
                return;
            }
            if ($pago['estado'] === 'a') {
                responderPagoCliente(['message' => 'Este anticipo ya está anulado.'], 409);
                return;
            }

            $motivoBloqueo = eliminarDocumentosAnticipoCliente($conex, $idPago);
            if ($motivoBloqueo !== null) {
                responderPagoCliente(['message' => $motivoBloqueo], 409);
                return;
            }

            // Se conserva la línea como rastro; con paga a 0 deja de contar en el saldo.
            $importeAnulado = number_format((float)$pago['paga'], 2, ',', '.');
            $descripcion = mb_substr('ANULADO: ' . $pago['descripcion'] . ' (' . $importeAnulado . ' €)', 0, 255, 'UTF-8');
            $anular = $conex->prepare(
                "UPDATE pagos_clientes SET paga = 0, estado = 'a', descripcion = ? WHERE id = ? AND codigo_cliente = ?"
            );
            $anular->bind_param('sii', $descripcion, $idPago, $codigoCliente);
            $anular->execute();
            $conex->commit();
            recalcularDeudaTrasAnticipo($conex, $codigoCliente);
            responderPagoCliente(['success' => true]);
        } finally {
            $conex->rollback();
            $conex->query('DO RELEASE_ALL_LOCKS()');
        }
        return;
    }

    if ($tieneAnticipo) {
        $consultaAnticipo = $conex->prepare('SELECT anticipo FROM pagos_clientes WHERE id = ? AND codigo_cliente = ?');
        $consultaAnticipo->bind_param('ii', $idPago, $codigoCliente);
        $consultaAnticipo->execute();
        $filaAnticipo = $consultaAnticipo->get_result()->fetch_row();
        if ($filaAnticipo && (int)$filaAnticipo[0] === 1) {
            responderPagoCliente(['message' => 'Los pagos anticipados no se pueden editar ni borrar. Usa Anular.'], 409);
            return;
        }
    }

    // Cambia solo el profesional (colaborador) de la línea; los anticipos ya se han rechazado arriba.
    if ($accion === 'asignar_profesional') {
        $idProfesional = filter_input(INPUT_POST, 'id_colaborador', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$idProfesional) {
            responderPagoCliente(['message' => 'Selecciona un profesional.'], 422);
            return;
        }
        $consultaProfesional = $conex->prepare("SELECT nombre FROM usuarios WHERE id_usuario = ? AND activo = 's'");
        $consultaProfesional->bind_param('i', $idProfesional);
        $consultaProfesional->execute();
        $profesional = $consultaProfesional->get_result()->fetch_assoc();
        if (!$profesional) {
            responderPagoCliente(['message' => 'Selecciona un profesional activo.'], 422);
            return;
        }

        $soloLineasNormales = $tieneAnticipo ? ' AND anticipo = 0' : '';
        $stmt = $conex->prepare(
            'UPDATE pagos_clientes SET id_colaborador = ? WHERE id = ? AND codigo_cliente = ?' . $soloLineasNormales
        );
        $stmt->bind_param('iii', $idProfesional, $idPago, $codigoCliente);
        $stmt->execute();
        if ($stmt->affected_rows === 0) {
            // 0 filas también ocurre si ya tenía ese profesional: solo es error si la línea no existe.
            $consulta = $conex->prepare('SELECT id FROM pagos_clientes WHERE id = ? AND codigo_cliente = ?' . $soloLineasNormales);
            $consulta->bind_param('ii', $idPago, $codigoCliente);
            $consulta->execute();
            if (!$consulta->get_result()->fetch_row()) {
                responderPagoCliente(['message' => 'No se ha encontrado ese pago del cliente.'], 404);
                return;
            }
        }
        responderPagoCliente([
            'success' => true, 'id_colaborador' => $idProfesional, 'nombre_colaborador' => $profesional['nombre'],
        ]);
        return;
    }

    // Pasa una línea prevista a realizada; nunca sin profesional: el que llega (activo) o el que ya tenía asignado.
    if ($accion === 'realizar') {
        $valorProfesional = $_POST['id_colaborador'] ?? '';
        $idProfesional = null;
        $nombreProfesional = null;
        if ($valorProfesional !== '') {
            $idProfesional = filter_var($valorProfesional, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $profesional = null;
            if ($idProfesional) {
                $consultaProfesional = $conex->prepare("SELECT nombre FROM usuarios WHERE id_usuario = ? AND activo = 's'");
                $consultaProfesional->bind_param('i', $idProfesional);
                $consultaProfesional->execute();
                $profesional = $consultaProfesional->get_result()->fetch_assoc();
            }
            if (!$profesional) {
                responderPagoCliente(['message' => 'Selecciona un profesional activo.'], 422);
                return;
            }
            $nombreProfesional = $profesional['nombre'];
        }

        // Una sola sentencia: solo cambia si sigue prevista y queda con profesional (doble clic o dos usuarios a la vez).
        $soloLineasNormales = $tieneAnticipo ? ' AND anticipo = 0' : '';
        $stmt = $conex->prepare(
            "UPDATE pagos_clientes SET estado = 'r', id_colaborador = COALESCE(?, id_colaborador)
             WHERE id = ? AND codigo_cliente = ? AND estado IN ('p', 'e') AND COALESCE(?, id_colaborador) > 0"
            . $soloLineasNormales
        );
        $stmt->bind_param('iiii', $idProfesional, $idPago, $codigoCliente, $idProfesional);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            $consulta = $conex->prepare('SELECT estado, id_colaborador FROM pagos_clientes WHERE id = ? AND codigo_cliente = ?' . $soloLineasNormales);
            $consulta->bind_param('ii', $idPago, $codigoCliente);
            $consulta->execute();
            $linea = $consulta->get_result()->fetch_assoc();
            if (!$linea) {
                responderPagoCliente(['message' => 'No se ha encontrado ese pago del cliente.'], 404);
            } elseif (!in_array($linea['estado'], ['p', 'e'], true)) {
                responderPagoCliente(['message' => 'Este pago ya no está previsto. Revisa la lista actualizada.'], 409);
            } else {
                responderPagoCliente(['message' => 'Asigna un profesional antes de marcar como realizado.'], 422);
            }
            return;
        }

        $consultaLinea = $conex->prepare(
            "SELECT p.id_colaborador, COALESCE(u.nombre, '') AS nombre_colaborador
             FROM pagos_clientes p LEFT JOIN usuarios u ON u.id_usuario = p.id_colaborador
             WHERE p.id = ? AND p.codigo_cliente = ?"
        );
        $consultaLinea->bind_param('ii', $idPago, $codigoCliente);
        $consultaLinea->execute();
        $linea = $consultaLinea->get_result()->fetch_assoc();
        responderPagoCliente([
            'success' => true, 'estado' => 'r', 'id_colaborador' => (int)$linea['id_colaborador'],
            'nombre_colaborador' => $nombreProfesional ?? $linea['nombre_colaborador'],
        ]);
        return;
    }

    if ($accion === 'borrar') {
        $stmt = $conex->prepare('DELETE FROM pagos_clientes WHERE id = ? AND codigo_cliente = ?');
        $stmt->bind_param('ii', $idPago, $codigoCliente);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            responderPagoCliente(['message' => 'No se ha encontrado ese pago del cliente.'], 404);
            return;
        }
        responderPagoCliente(['success' => true]);
        return;
    }

    $fecha = $_POST['fecha'] ?? '';
    $estado = $_POST['estado'] ?? '';
    if (!in_array($estado, ['', 'p', 'e', 'r'], true)) {
        responderPagoCliente(['message' => 'Selecciona un estado de pago válido.'], 422);
        return;
    }

    $fechaPlazo = $_POST['fecha_plazo'] ?? '';
    $fechaPago = $_POST['fecha_pago'] ?? '';
    $codigoArticulo = $_POST['codigo_articulo'] ?? '';
    $descripcion = $_POST['descripcion'] ?? '';
    $seleccion = $_POST['piezas'] ?? '';
    $entero = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
    $colaborador = filter_input(INPUT_POST, 'id_colaborador', FILTER_VALIDATE_INT, $entero);
    $auxiliar = filter_input(INPUT_POST, 'id_auxiliar', FILTER_VALIDATE_INT, $entero);
    $actos = filter_input(INPUT_POST, 'actos', FILTER_VALIDATE_INT, $entero);
    $codigoFacturacion = filter_input(INPUT_POST, 'codigo_facturacion', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
    $formaPago = filter_input(INPUT_POST, 'forma_pago', FILTER_VALIDATE_INT, $entero);
    $importe = filter_input(INPUT_POST, 'importe_tratamiento', FILTER_VALIDATE_FLOAT);
    $descuento = filter_input(INPUT_POST, 'descuento', FILTER_VALIDATE_FLOAT);
    $debe = filter_input(INPUT_POST, 'debe', FILTER_VALIDATE_FLOAT);
    $paga = filter_input(INPUT_POST, 'paga', FILTER_VALIDATE_FLOAT);
    $pagaOriginal = filter_input(INPUT_POST, 'paga_original', FILTER_VALIDATE_FLOAT);
    $esFechaValida = static function ($valor): bool {
        if (!is_string($valor) || !preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $valor)) {
            return false;
        }
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        return $fecha && $fecha->format('Y-m-d') === $valor;
    };

    if (!$esFechaValida($fecha) || ($fechaPlazo !== '' && !$esFechaValida($fechaPlazo))
        || ($fechaPago !== '' && !$esFechaValida($fechaPago))
        || !is_string($codigoArticulo) || mb_strlen($codigoArticulo, 'UTF-8') > 255
        || !is_string($descripcion) || mb_strlen($descripcion, 'UTF-8') > 255
        || !is_string($seleccion) || $colaborador === false || $colaborador === null
        || $auxiliar === false || $auxiliar === null || !$codigoFacturacion || $formaPago === false || $formaPago === null
        || $importe === false || $importe === null || abs($importe) > 99999999.99
        || $descuento === false || $descuento === null || $descuento < 0 || $descuento > 100
        || $actos === false || $actos === null || $debe === false || $debe === null || abs($debe) > 99999999.99
        || $paga === false || $paga === null || abs($paga) > 99999999.99 || $pagaOriginal === false) {
        responderPagoCliente(['message' => 'Revisa la fecha, los importes y los datos del pago.'], 422);
        return;
    }

    $seleccionadas = preg_split('/[\s,]+/', trim($seleccion), -1, PREG_SPLIT_NO_EMPTY);
    if (array_diff($seleccionadas, $piezas)) {
        responderPagoCliente(['message' => 'Introduce números de piezas dentales válidos, separados por comas.'], 422);
        return;
    }

    $asignaciones = [];
    $valoresPiezas = [];
    foreach ($piezas as $pieza) {
        $asignaciones[] = "`$pieza` = IF(?, IF(`$pieza` = 0, 1, `$pieza`), 0)";
        $valoresPiezas[] = (int)in_array((string)$pieza, $seleccionadas, true);
    }
    $fechaPlazo = $fechaPlazo ?: '0000-00-00';
    $fechaPago = $fechaPago ?: '0000-00-00';
    $formaPago = $formaPago ?: null;
    $stmt = $conex->prepare(
        'UPDATE pagos_clientes SET fecha = ?, estado = COALESCE(?, estado), fecha_plazo = ?, fecha_pago = ?, codigo_articulo = ?, descripcion = ?,
         id_colaborador = ?, id_auxiliar = ?, actos = ?, importe_tratamiento = ?, descuento = ?, debe = ?, paga = ?,
         codigo_facturacion = ?, forma_pago = ?, '
        . implode(', ', $asignaciones) . ' WHERE id = ? AND codigo_cliente = ?
          AND (? IS NULL OR CAST(paga AS DECIMAL(10,2)) = CAST(? AS DECIMAL(10,2)))'
    );
    $parametros = [
        $fecha, $estado === '' ? null : $estado, $fechaPlazo, $fechaPago, $codigoArticulo, $descripcion, $colaborador, $auxiliar, $actos,
        $importe, $descuento, $debe, $paga, $codigoFacturacion, $formaPago, ...$valoresPiezas,
        $idPago, $codigoCliente, $pagaOriginal, $pagaOriginal,
    ];
    $stmt->bind_param('ssssssiiiddddii' . str_repeat('i', count($piezas) + 2) . 'dd', ...$parametros);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $consulta = $conex->prepare('SELECT paga FROM pagos_clientes WHERE id = ? AND codigo_cliente = ?');
        $consulta->bind_param('ii', $idPago, $codigoCliente);
        $consulta->execute();
        $actual = $consulta->get_result()->fetch_row();
        if (!$actual) {
            responderPagoCliente(['message' => 'No se ha encontrado ese pago del cliente.'], 404);
            return;
        }
        if ($pagaOriginal !== null && round((float)$actual[0], 2) !== round($pagaOriginal, 2)) {
            responderPagoCliente(['message' => 'El importe pagado ha cambiado. Cierra y vuelve a abrir el editor para ver el pago actualizado.'], 409);
            return;
        }
    }
    responderPagoCliente(['success' => true]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    responderPagoCliente(['message' => 'No se pudo completar la operación de pagos.'], 500);
}
