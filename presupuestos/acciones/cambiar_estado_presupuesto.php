<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('editar_presupuesto');

header('Content-Type: application/json; charset=utf-8');

// Rechazar un pendiente, o volver a abrir (pendiente) uno rechazado. Para aceptar: aceptar_presupuesto.php.
$id = (int)($_POST['id_presupuesto'] ?? 0);
$nuevo = (string)($_POST['estado'] ?? '');
$desde = ['rechazado' => 'pendiente', 'pendiente' => 'rechazado'][$nuevo] ?? null;
if ($desde === null) {
    echo json_encode(['success' => false, 'message' => 'Estado no válido.']);
    exit;
}
$stmt = $conex->prepare("UPDATE presupuestos_alquiler SET estado = ? WHERE id_presupuesto = ? AND estado = ?");
$stmt->bind_param('sis', $nuevo, $id, $desde);
$stmt->execute();
echo json_encode($stmt->affected_rows === 1
    ? ['success' => true, 'message' => $nuevo === 'rechazado' ? 'Presupuesto rechazado.' : 'Presupuesto abierto de nuevo (pendiente).']
    : ['success' => false, 'message' => $nuevo === 'rechazado' ? 'Solo se pueden rechazar presupuestos pendientes.' : 'Solo se pueden volver a abrir presupuestos rechazados.']);
