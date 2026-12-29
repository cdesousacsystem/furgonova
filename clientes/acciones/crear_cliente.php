<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/clientes.php";
requerirPermiso('crear_cliente');

// Sin cabecera JSON: hay llamadas antiguas que hacen JSON.parse() de la respuesta.

[$campos, $error] = clienteLeerFormulario($_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}
if (($campos['nombre'] ?? '') === '') {
    echo json_encode(['success' => false, 'mensaje' => 'El nombre del cliente es obligatorio.']);
    exit;
}
if (clienteDocumentoDuplicado($conex, $campos['cif'] ?? '')) {
    echo json_encode(['success' => false, 'mensaje' => 'Ya hay un cliente registrado con este documento.']);
    exit;
}
$campos += ['fecha' => date('Y-m-d'), 'activo' => 's'];

$columnas = '`' . implode('`, `', array_keys($campos)) . '`';
$marcas = implode(', ', array_fill(0, count($campos), '?'));
try {
    $stmt = $conex->prepare("INSERT INTO clientes ($columnas) VALUES ($marcas)");
    clienteBindValores($stmt, $campos);
    $stmt->execute();
    echo json_encode(['success' => true, 'ultimoId' => (string)$conex->insert_id]);
} catch (mysqli_sql_exception $e) {
    error_log('crear_cliente: ' . $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al crear el cliente.']);
}
