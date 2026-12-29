<?php
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../documentos_consentimientos.php";
require_once __DIR__ . "/../asegurar_campos_plantillas_consentimientos.php";

mysqli_set_charset($conex, "utf8");
asegurarCamposPlantillasConsentimientos($conex);

$nombre = trim((string)($_POST["nombre"] ?? ""));
$idEspecialidad = (int)($_POST["id_especialidad"] ?? 0);
$nombreHtml = trim((string)($_POST["nombre_html"] ?? ""));
$nombrePaciente = isset($_POST["nombre_paciente"]) ? 1 : 0;
$cif = isset($_POST["cif"]) ? 1 : 0;
$firma = isset($_POST["firma"]) ? 1 : 0;
$fechaActual = isset($_POST["fecha_actual"]) ? 1 : 0;
$nombreTecnico = isset($_POST["nombre_tecnico"]) ? 1 : 0;
$lopd = isset($_POST["lopd"]) ? 1 : 0;

if ($nombre === "" || $idEspecialidad <= 0) {
    echo json_encode(["success" => false, "message" => "Rellene los campos obligatorios."]);
    exit;
}

if (!documentoConsentimientoValido($nombreHtml)) {
    echo json_encode(["success" => false, "message" => "Seleccione un documento HTML valido."]);
    exit;
}

$sql = "INSERT INTO tipos_consentimiento
            (nombre, id_especialidad, nombre_html, nombre_paciente, dni_paciente, firma, fecha_actual, nombre_tecnico, lopd)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conex->prepare($sql);

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "No se pudo preparar la consulta."]);
    exit;
}

$stmt->bind_param("sisiiiiii", $nombre, $idEspecialidad, $nombreHtml, $nombrePaciente, $cif, $firma, $fechaActual, $nombreTecnico, $lopd);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "ultimoId" => (string)$conex->insert_id]);
} else {
    echo json_encode(["success" => false, "message" => "Error al crear la plantilla de consentimiento."]);
}

$stmt->close();
?>
