<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/clientes.php";
require_once __DIR__ . "/../../includes/fotos_identidad.php";
requerirPermiso('editar_conductor-cliente');

header('Content-Type: application/json; charset=utf-8');

$idCliente = (int)($_POST['id_cliente'] ?? 0);
$idConductor = (int)($_POST['id_conductor'] ?? 0);
if ($idConductor <= 0) {
    echo json_encode(['success' => false, 'message' => 'Conductor no válido.']);
    exit;
}
[$c, $error] = conductorLeerFormulario($conex, $_POST, $idCliente, $idConductor);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

[$fotos, $esCliente, $error] = conductorFotosLeer($conex, $_FILES, $idCliente, $idConductor, $c);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$conex->begin_transaction();
try {
    if ($c['principal']) {
        conductorQuitarOtrosPrincipales($conex, $idCliente, $idConductor);
    }
    $stmt = $conex->prepare(
        "UPDATE clientes_conductores SET
            nombre = ?, apellidos = ?, tipo_documento = ?, documento = ?, nacionalidad = ?,
            fecha_nacimiento = ?, telefono = ?, email = ?, carnet_numero = ?, carnet_tipo = ?,
            carnet_fecha_expedicion = ?, carnet_fecha_caducidad = ?, principal = ?, activo = ?, obs = ?
          WHERE id_conductor = ? AND codigo_cliente = ?"
    );
    $stmt->bind_param(
        'ssssssssssssiisii',
        $c['nombre'], $c['apellidos'], $c['tipo_documento'], $c['documento'], $c['nacionalidad'],
        $c['fecha_nacimiento'], $c['telefono'], $c['email'], $c['carnet_numero'], $c['carnet_tipo'],
        $c['carnet_fecha_expedicion'], $c['carnet_fecha_caducidad'], $c['principal'], $c['activo'], $c['obs'],
        $idConductor, $idCliente
    );
    $stmt->execute();
    if ($fotos && !fotosIdentidadGuardar($idCliente, $esCliente ? 0 : $idConductor, $fotos)) {
        throw new RuntimeException('no se pudieron guardar las fotos');
    }
    $conex->commit();
} catch (mysqli_sql_exception | RuntimeException $e) {
    $conex->rollback();
    error_log('editar_conductor: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar el conductor.']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Conductor actualizado correctamente.', 'id_conductor' => $idConductor]);
