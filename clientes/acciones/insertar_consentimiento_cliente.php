<?php
require_once __DIR__ . "/../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');

$idCliente = filter_input(INPUT_POST, 'idCliente', FILTER_VALIDATE_INT);
$idEspecialidad = filter_input(INPUT_POST, 'idEspecialidad', FILTER_VALIDATE_INT);
$idTipoConsentimiento = filter_input(INPUT_POST, 'idTipoConsentimiento', FILTER_VALIDATE_INT);
$tipoConsentimiento = isset($_POST['tipoConsentimiento']) ? trim((string)$_POST['tipoConsentimiento']) : '';
$fecha = date('Y-m-d');
$firmado = '0';
$id_tecnico_consentimiento = filter_input(INPUT_POST, 'idTecnicoConsentimiento', FILTER_VALIDATE_INT);

if (!$idCliente || !$idEspecialidad || !$idTipoConsentimiento || $tipoConsentimiento === '') {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);
    exit;
}

$sql = "INSERT INTO consentimientos_clientes (id_cliente, id_especialidad, id_tecnico, id_tipo_consentimiento, tipo_consentimiento, fecha, firmado)
        VALUES (?, ?, ?, ?, ?, ?, ?)";
$stmt = $conex->prepare($sql);
$stmt->bind_param("iiiisss", $idCliente, $idEspecialidad, $id_tecnico_consentimiento, $idTipoConsentimiento, $tipoConsentimiento, $fecha, $firmado);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Consentimiento añadido correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al añadir el consentimiento.']);
}
?>
