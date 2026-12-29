<?php
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../asegurar_campos_plantillas_consentimientos.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");
asegurarCamposPlantillasConsentimientos($conex);

$sql = "SELECT tc.*, e.nombre AS nombre_especialidad
        FROM tipos_consentimiento tc
        LEFT JOIN especialidades e ON e.id = tc.id_especialidad
        ORDER BY tc.nombre ASC";
$resultado = $conex->query($sql);
$data = [];

if ($resultado) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode(["data" => $data]);
?>
