<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirPermiso('borrar_extra-alquiler');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_extra'] ?? 0);

// Un extra que ya está en alguna reserva (también en las canceladas) no se borra: se deja de ofrecer.
$stmt = $conex->prepare("SELECT COUNT(*) FROM reservas_extras WHERE id_extra = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$enUso = (int)$stmt->get_result()->fetch_row()[0];
if ($enUso > 0) {
    echo json_encode(['success' => false, 'message' => "No se puede borrar: está en $enUso reserva(s). Edítelo y desmarque «Se ofrece en reservas nuevas»."]);
    exit;
}

$stmt = $conex->prepare("DELETE FROM extras_alquiler WHERE id_extra = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->affected_rows === 1
    ? ['success' => true, 'message' => 'Extra borrado correctamente.']
    : ['success' => false, 'message' => 'El extra no existe.']);
