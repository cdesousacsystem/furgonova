<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/horarios_usuarios.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");

$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
$idUsuario = isset($_REQUEST['id_usuario']) ? intval($_REQUEST['id_usuario']) : 0;
$fechaInicio = isset($_REQUEST['fecha_inicio']) ? trim($_REQUEST['fecha_inicio']) : '';
$fechaFin = isset($_REQUEST['fecha_fin']) ? trim($_REQUEST['fecha_fin']) : '';

if ($idUsuario <= 0 || !fechaHorarioRangoValida($fechaInicio) || !fechaHorarioRangoValida($fechaFin)) {
    echo json_encode(array("success" => false, "message" => "Datos insuficientes para validar el solapamiento."));
    exit;
}

$solapamiento = existeSolapamientoHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $id);
$conex->close();

echo json_encode(array(
    "success" => true,
    "solapado" => (bool) $solapamiento,
    "rango" => $solapamiento ? $solapamiento : null
));
