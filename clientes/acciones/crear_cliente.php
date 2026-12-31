<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/clientes.php";
require_once __DIR__ . "/../../includes/fotos_identidad.php";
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
// Fotos del DNI y del carné: obligatorias en el alta completa (la que las envía), salvo para empresas.
// El alta rápida desde facturación (body_crear_cliente_p.php) no las lleva y no se le exigen.
$conFotos = !empty($_POST['con_fotos_identidad']);
[$fotos, $error] = fotosIdentidadLeerSubidas($_FILES, 'foto_', $conFotos ? fotosIdentidadRequeridas($campos['tipo_documento'] ?? 'DNI') : []);
if ($error !== null) {
    echo json_encode(['success' => false, 'mensaje' => $error]);
    exit;
}
$campos += ['fecha' => date('Y-m-d'), 'activo' => 's'];

$columnas = '`' . implode('`, `', array_keys($campos)) . '`';
$marcas = implode(', ', array_fill(0, count($campos), '?'));
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("INSERT INTO clientes ($columnas) VALUES ($marcas)");
    clienteBindValores($stmt, $campos);
    $stmt->execute();
    $idCliente = (int)$conex->insert_id;
    if (!fotosIdentidadGuardar($idCliente, 0, $fotos)) {
        throw new RuntimeException('no se pudieron guardar las fotos');
    }
    $conex->commit();
    echo json_encode(['success' => true, 'ultimoId' => (string)$idCliente]);
} catch (mysqli_sql_exception | RuntimeException $e) {
    $conex->rollback();
    if (isset($idCliente)) {
        documentacionBorrarCarpetaFicha('clientes', $idCliente);
    }
    error_log('crear_cliente: ' . $e->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al crear el cliente.']);
}
