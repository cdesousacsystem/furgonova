<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/clientes.php";
require_once __DIR__ . "/../../includes/fotos_identidad.php";
requerirPermiso('editar_cliente');

header('Content-Type: application/json; charset=utf-8');

$idCliente = (int)($_POST['id_cliente'] ?? 0);
[$campos, $error] = clienteLeerFormulario($_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}
if ($idCliente <= 0 || !$campos) {
    echo json_encode(['success' => false, 'mensaje' => 'No hay datos que guardar.']);
    exit;
}
if (array_key_exists('nombre', $campos) && $campos['nombre'] === '') {
    echo json_encode(['success' => false, 'mensaje' => 'El nombre del cliente es obligatorio.']);
    exit;
}
if (clienteDocumentoDuplicado($conex, $campos['cif'] ?? '', $idCliente)) {
    echo json_encode(['success' => false, 'mensaje' => 'Ya hay otro cliente registrado con este documento.']);
    exit;
}

// Fotos del DNI y del carné que se suban desde la ficha (sustituyen a las anteriores).
[$fotos, $error] = fotosIdentidadLeerSubidas($_FILES, 'foto_', []);
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}

$asignaciones = implode(', ', array_map(fn($columna) => "`$columna` = ?", array_keys($campos)));
try {
    $stmt = $conex->prepare("UPDATE clientes SET $asignaciones WHERE codigo_cliente = ?");
    clienteBindValores($stmt, array_merge(array_values($campos), [$idCliente]));
    $stmt->execute();
    if ($fotos && !fotosIdentidadGuardar($idCliente, 0, $fotos)) {
        echo json_encode(['success' => false, 'mensaje' => 'Los datos se han guardado, pero no las fotos del documento. Inténtelo de nuevo.']);
        exit;
    }
    echo json_encode(['success' => true, 'fotos' => array_keys($fotos)]);
} catch (mysqli_sql_exception $e) {
    error_log('editar_cliente: ' . $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al actualizar el cliente.']);
}
