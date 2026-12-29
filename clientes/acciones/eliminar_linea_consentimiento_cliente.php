<?php
require_once __DIR__ . "/../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');

$idDetalle = filter_input(INPUT_POST, 'idDetalle', FILTER_VALIDATE_INT);

if (!$idDetalle) {
    echo json_encode(['success' => false, 'message' => 'Falta el consentimiento.']);
    exit;
}

$sql = "DELETE FROM consentimientos_clientes WHERE id = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $idDetalle);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Consentimiento eliminado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al eliminar el consentimiento.']);
}
?>
