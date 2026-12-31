<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('crear_presupuesto');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = presupuestoLeerFormulario($conex, $_POST);
[$lineas, $error] = $error === null ? presupuestoLeerLineas($conex, $_POST, $c['dias']) : [[], $error];
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$conex->begin_transaction();
try {
    // El número es correlativo dentro del año de la fecha del presupuesto.
    $c['ejercicio'] = (int)substr($c['fecha'], 0, 4);
    $c['numero'] = presupuestoSiguienteNumero($conex, $c['ejercicio']);
    $c['estado'] = 'pendiente';
    $c['id_usuario_creador'] = (int)$_SESSION['login_id'];
    $columnas = array_keys($c);
    $stmt = $conex->prepare("INSERT INTO presupuestos_alquiler (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
    bindTodoTexto($stmt, array_values($c));
    $stmt->execute();
    $id = (int)$conex->insert_id;
    presupuestoGuardarLineas($conex, $id, $lineas);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('crear_presupuesto: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar el presupuesto.']);
    exit;
}

echo json_encode([
    'success' => true, 'message' => 'Presupuesto ' . numeroPresupuestoAlquiler($c['ejercicio'], $c['numero']) . ' creado correctamente.',
    'ultimoId' => $id,
]);
