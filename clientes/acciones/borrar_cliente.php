<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_cliente');

header('Content-Type: application/json; charset=utf-8');

$idCliente = (int)($_POST['id_cliente'] ?? 0);

// Un cliente con documentos de venta no se borra (se conservan por obligación fiscal).
// Tampoco si tiene reservas (son el historial del cliente y de los vehículos).
$stmt = $conex->prepare("SELECT COUNT(*) FROM reservas WHERE codigo_cliente = ?");
$stmt->bind_param('i', $idCliente);
$stmt->execute();
$reservas = (int)$stmt->get_result()->fetch_row()[0];
if ($reservas > 0) {
    echo json_encode(['success' => false, 'message' => "No se puede borrar: el cliente tiene $reservas reserva(s)."]);
    exit;
}
foreach (['presupuestos' => 'presupuestos', 'facturas' => 'facturas', 'cobros' => 'cobros'] as $tabla => $descripcion) {
    $stmt = $conex->prepare("SELECT 1 FROM `$tabla` WHERE codigo_cliente = ? LIMIT 1");
    $codigo = (string)$idCliente; // en estas tablas codigo_cliente es varchar
    $stmt->bind_param('s', $codigo);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        echo json_encode(['success' => false, 'message' => "No se puede borrar: el cliente tiene $descripcion."]);
        exit;
    }
}

// Los conductores se borran en cascada (FK de clientes_conductores).
$stmt = $conex->prepare("DELETE FROM clientes WHERE codigo_cliente = ? LIMIT 1");
$stmt->bind_param('i', $idCliente);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    // Su documentación (DNI, carnés, contratos) se elimina con él.
    documentacionBorrarCarpetaFicha('clientes', $idCliente);
    echo json_encode(['success' => true, 'message' => '¡Cliente eliminado correctamente!']);
} else {
    echo json_encode(['success' => false, 'message' => 'El cliente no existe.']);
}
