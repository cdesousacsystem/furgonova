<?php
require_once __DIR__ . "/../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');

$idDetalle = filter_input(INPUT_POST, 'idDetalle', FILTER_VALIDATE_INT);
$tipoConsentimiento = isset($_POST['tipoConsentimiento']) ? trim((string)$_POST['tipoConsentimiento']) : '';
$fecha = isset($_POST['fecha']) ? trim((string)$_POST['fecha']) : '';
$firmado = isset($_POST['firmado']) ? trim((string)$_POST['firmado']) : '0';

if (!$idDetalle || $tipoConsentimiento === '' || $fecha === '') {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);
    exit;
}

$idTipoConsentimiento = null;
$sqlTipo = "SELECT tc.id
            FROM tipos_consentimiento tc
            INNER JOIN consentimientos_clientes cc ON cc.id_especialidad = tc.id_especialidad
            WHERE cc.id = ? AND tc.nombre = ?
            LIMIT 1";
$stmtTipo = $conex->prepare($sqlTipo);
if ($stmtTipo) {
    $stmtTipo->bind_param("is", $idDetalle, $tipoConsentimiento);
    $stmtTipo->execute();
    $resultadoTipo = $stmtTipo->get_result();
    if ($resultadoTipo && $filaTipo = $resultadoTipo->fetch_assoc()) {
        $idTipoConsentimiento = (int)$filaTipo['id'];
    }
}

if ($idTipoConsentimiento) {
    $sql = "UPDATE consentimientos_clientes SET id_tipo_consentimiento = ?, tipo_consentimiento = ?, fecha = ?, firmado = ? WHERE id = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("isssi", $idTipoConsentimiento, $tipoConsentimiento, $fecha, $firmado, $idDetalle);
} else {
    $sql = "UPDATE consentimientos_clientes SET tipo_consentimiento = ?, fecha = ?, firmado = ? WHERE id = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("sssi", $tipoConsentimiento, $fecha, $firmado, $idDetalle);
}

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Consentimiento actualizado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar el consentimiento.']);
}
?>
