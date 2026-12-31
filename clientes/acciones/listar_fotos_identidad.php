<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/fotos_identidad.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

header('Content-Type: application/json; charset=utf-8');

// Fotos del DNI y del carné del cliente: {fotos: {clave: true|false}, faltan: [claves obligatorias que no están]}
$idCliente = (int)($_GET['id_cliente'] ?? 0);
$stmt = $conex->prepare("SELECT tipo_documento FROM clientes WHERE codigo_cliente = ?");
$stmt->bind_param('i', $idCliente);
$stmt->execute();
$cliente = $stmt->get_result()->fetch_assoc();
if (!$cliente) {
    echo json_encode(['success' => false, 'message' => 'El cliente no existe.']);
    exit;
}
$fotos = fotosIdentidadExistentes($idCliente);
echo json_encode([
    'success' => true,
    'fotos' => array_map(fn($ruta) => $ruta !== null, $fotos),
    'faltan' => array_values(array_filter(fotosIdentidadRequeridas((string)$cliente['tipo_documento']), fn($clave) => $fotos[$clave] === null)),
]);
