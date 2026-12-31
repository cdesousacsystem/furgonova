<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('editar_presupuesto');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_presupuesto'] ?? 0);
$anterior = presupuestoLeer($conex, $id);
if (!$anterior) {
    echo json_encode(['success' => false, 'message' => 'El presupuesto no existe.']);
    exit;
}
// Aceptado (ya es una reserva) o rechazado: no se cambia. Un rechazado se vuelve a abrir antes.
if ($anterior['estado'] !== 'pendiente') {
    echo json_encode(['success' => false, 'message' => 'Solo se pueden cambiar los presupuestos pendientes.']);
    exit;
}
$extrasPermitidos = array_values(array_filter(array_map(
    fn($l) => $l['tipo'] === 'extra' ? (int)$l['id_extra'] : null, presupuestoLineas($conex, $id))));
[$c, $error] = presupuestoLeerFormulario($conex, $_POST);
[$lineas, $error] = $error === null ? presupuestoLeerLineas($conex, $_POST, $c['dias'], $extrasPermitidos) : [[], $error];
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}
// El número no cambia aunque cambie la fecha (el ejercicio es el del alta).
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("UPDATE presupuestos_alquiler SET " . implode(', ', array_map(fn($col) => "`$col` = ?", array_keys($c))) . " WHERE id_presupuesto = ?");
    bindTodoTexto($stmt, array_merge(array_values($c), [$id]));
    $stmt->execute();
    presupuestoGuardarLineas($conex, $id, $lineas);
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('editar_presupuesto: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar el presupuesto.']);
    exit;
}
$p = presupuestoLeer($conex, $id);
echo json_encode(['success' => true, 'message' => 'Presupuesto guardado correctamente.', 'total' => (float)$p['total']]);
