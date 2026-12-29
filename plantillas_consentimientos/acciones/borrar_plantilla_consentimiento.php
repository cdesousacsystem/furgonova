<?php
require_once "../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");

$idPlantilla = (int)($_POST["id_plantilla_consentimiento"] ?? 0);

if ($idPlantilla <= 0) {
    echo json_encode(["success" => false, "message" => "Falta la plantilla."]);
    exit;
}

$sql = "DELETE FROM tipos_consentimiento WHERE id = ? LIMIT 1";
$stmt = $conex->prepare($sql);

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "No se pudo preparar la consulta."]);
    exit;
}

$stmt->bind_param("i", $idPlantilla);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Registro eliminado correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Ha ocurrido un error."]);
}

$stmt->close();
?>
