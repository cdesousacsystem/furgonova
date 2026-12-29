<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../includes/conex.php';
require_once __DIR__ . '/../../includes/funciones.php';
require_once __DIR__ . '/../../includes/saldo_pagos_cliente.php';

header('Content-Type: application/json; charset=UTF-8');

function responderCobroCliente(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_INVALID_UTF8_SUBSTITUTE);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderCobroCliente(['message' => 'Método no permitido.'], 405);
    return;
}

$documentos = documentosPagoCliente();
$tipo = $_POST['tipo'] ?? '';
$operacion = $_POST['operacion'] ?? '';
$cantidad = $_POST['cantidad'] ?? '';
$positivo = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
$idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT, $positivo);
$idPago = filter_input(INPUT_POST, 'id_pago', FILTER_VALIDATE_INT, $positivo);
$formaPago = filter_input(INPUT_POST, 'forma_pago', FILTER_VALIDATE_INT, $positivo);

if (!is_string($tipo) || !isset($documentos[$tipo]) || !$idCliente || !$idPago || !$formaPago
    || !is_string($cantidad) || !preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $cantidad)
    || !is_string($operacion) || !preg_match('/^[a-f0-9]{32}$/D', $operacion)) {
    responderCobroCliente(['message' => 'Indica un importe válido, la forma de pago y el documento.'], 422);
    return;
}

$idUsuario = (int)($_SESSION['login_id'] ?? 0);
$idGeneral = (int)($_SESSION['id_general'] ?? 0);
$csrf = $_SESSION['csrf_pagos_cliente'] ?? '';
$token = $_POST['csrf'] ?? '';
if (!$idUsuario || !$idGeneral || !$csrf || !is_string($token) || !hash_equals($csrf, $token)
    || !comprobarPermiso('ver_submenu_clientes_listado-de-clientes')) {
    responderCobroCliente(['message' => 'No tienes permiso para registrar este pago.'], 403);
    return;
}
$autorizado = $tipo === 'cobro'
    ? comprobarPermiso('crear_cobro')
    : (comprobarPermiso('crear_factura') || comprobarPermiso('crear_factura-desde-cliente'));
session_write_close();
if (!$autorizado) {
    responderCobroCliente(['message' => 'No tienes permiso para generar este documento.'], 403);
    return;
}

$centimos = (int)round((float)$cantidad * 100);
if ($centimos <= 0) {
    responderCobroCliente(['message' => 'El importe a cobrar debe ser mayor que cero.'], 422);
    return;
}

[$tabla, $tablaDetalle] = $documentos[$tipo];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$enTransaccion = false;

try {
    $motores = $conex->query(
        "SELECT COUNT(*) FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME IN ('pagos_clientes', '$tabla', '$tablaDetalle') AND ENGINE = 'InnoDB'"
    );
    if ((int)$motores->fetch_row()[0] !== 3) {
        responderCobroCliente(['message' => 'Aplica la migración de cobros y facturas para registrar el pago.'], 503);
        return;
    }

    if (!bloquearNumeracionDocumentoPago($conex, $tipo)) {
        responderCobroCliente(['message' => 'Hay otro documento en proceso. Vuelve a intentarlo.'], 409);
        return;
    }
    if (!bloquearPagosCliente($conex, $idCliente)) {
        responderCobroCliente(['message' => 'Hay un pago del cliente en proceso. Vuelve a intentarlo.'], 409);
        return;
    }

    $conex->begin_transaction();
    $enTransaccion = true;
    $stmt = $conex->prepare(
        'SELECT codigo_articulo, descripcion, debe, paga, codigo_facturacion
         FROM pagos_clientes WHERE id = ? AND codigo_cliente = ? FOR UPDATE'
    );
    $stmt->bind_param('ii', $idPago, $idCliente);
    $stmt->execute();
    $pago = $stmt->get_result()->fetch_assoc();
    if (!$pago) {
        responderCobroCliente(['message' => 'No se ha encontrado esa línea de pago del cliente.'], 404);
        return;
    }

    $origen = 'pago_cliente_' . $idPago . '_' . $operacion;
    $existente = $conex->prepare(
        "SELECT id_cobro AS id_documento, 'cobro' AS tipo FROM cobros WHERE origen = ? AND id_general = ?
         UNION ALL
         SELECT id_factura, 'factura' FROM facturas WHERE origen = ? AND id_general = ?"
    );
    $existente->bind_param('sisi', $origen, $idGeneral, $origen, $idGeneral);
    $existente->execute();
    if ($documento = $existente->get_result()->fetch_assoc()) {
        responderCobroCliente(['success' => true] + $documento);
        return;
    }

    $pagado = (int)round((float)$pago['paga'] * 100);
    $pendiente = (int)round((float)$pago['debe'] * 100) - $pagado;
    if ($centimos > min($pendiente, resumenPagosCliente($conex, $idCliente)['saldo'])) {
        responderCobroCliente(['message' => 'El importe supera el saldo pendiente de esta línea. Actualiza la lista y vuelve a intentarlo.'], 409);
        return;
    }
    if (mb_strlen($pago['codigo_articulo'], 'UTF-8') > 20) {
        responderCobroCliente(['message' => 'El código de tratamiento supera los 20 caracteres que admite el documento.'], 422);
        return;
    }
    $consultaForma = $conex->prepare('SELECT forma_pago FROM formas_pago WHERE forma_pago = ? AND activo = 1');
    $consultaForma->bind_param('i', $formaPago);
    $consultaForma->execute();
    if ($formaPago > 99 || !$consultaForma->get_result()->fetch_row()) {
        responderCobroCliente(['message' => 'Selecciona una forma de pago activa compatible con los documentos.'], 422);
        return;
    }

    $titular = $tipo === 'factura' ? ((int)$pago['codigo_facturacion'] ?: $idCliente) : $idCliente;
    $consultaTitular = $conex->prepare('SELECT codigo_cliente FROM clientes WHERE codigo_cliente = ?');
    $consultaTitular->bind_param('i', $titular);
    $consultaTitular->execute();
    if (!$consultaTitular->get_result()->fetch_row()) {
        responderCobroCliente(['message' => 'No se han encontrado los datos del titular del documento.'], 422);
        return;
    }

    $importe = $centimos / 100;
    $idDocumento = crearDocumentoPagoCliente($conex, $tipo, [
        'origen' => $origen,
        'titular' => $titular,
        'forma_pago' => $formaPago,
        'id_usuario' => $idUsuario,
        'id_general' => $idGeneral,
        'codigo_articulo' => $pago['codigo_articulo'],
        'descripcion' => $pago['descripcion'],
        'importe' => $importe,
        'lorigen' => 'pago_cliente',
        'idorigen' => $idPago,
    ]);

    $nuevoPagado = ($pagado + $centimos) / 100;
    $actualizarPago = $conex->prepare(
        'UPDATE pagos_clientes SET paga = ?, fecha_pago = CURRENT_DATE(), forma_pago = ? WHERE id = ? AND codigo_cliente = ?'
    );
    $actualizarPago->bind_param('diii', $nuevoPagado, $formaPago, $idPago, $idCliente);
    $actualizarPago->execute();
    $conex->commit();
    $enTransaccion = false;

    responderCobroCliente(['success' => true, 'tipo' => $tipo, 'id_documento' => $idDocumento]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    responderCobroCliente(['message' => 'No se pudo registrar el pago ni crear el documento.'], 500);
} finally {
    if ($enTransaccion) {
        $conex->rollback();
    }
    $conex->close();
}
