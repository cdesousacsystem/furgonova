<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_tipo-mantenimiento');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_mantenimiento'] ?? 0);

$stmt = $conex->prepare("SELECT COUNT(*) FROM mantenimientos WHERE id_tipo_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$enUso = (int)$stmt->get_result()->fetch_row()[0];
if ($enUso > 0) {
    echo json_encode(['success' => false, 'message' => "No se puede borrar: hay $enUso mantenimiento(s) de este tipo en el historial."]);
    exit;
}

$stmt = $conex->prepare("DELETE FROM tipos_mantenimiento WHERE id_tipo_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->affected_rows === 1
    ? ['success' => true, 'message' => 'Tipo de mantenimiento borrado correctamente.']
    : ['success' => false, 'message' => 'El tipo de mantenimiento no existe.']);
