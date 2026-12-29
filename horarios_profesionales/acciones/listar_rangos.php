<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/horarios_citas.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");
asegurarTablaUsuariosHorariosRangos($conex);

$idUsuario = isset($_GET['id_usuario']) ? intval($_GET['id_usuario']) : 0;
if ($idUsuario <= 0) {
    echo json_encode(array("success" => false, "message" => "Seleccione un profesional.", "data" => array()));
    exit;
}

$sql = "SELECT uhr.id, uhr.id_usuario, uhr.id_horario, uhr.fecha_inicio, uhr.fecha_fin,
               h.nombre AS horario, u.nombre AS usuario
        FROM usuarios_horarios_rangos uhr
        INNER JOIN usuarios u ON u.id_usuario = uhr.id_usuario
        INNER JOIN horarios h ON h.id = uhr.id_horario
        WHERE uhr.id_usuario = ? AND uhr.activo = 1
        ORDER BY uhr.fecha_inicio ASC, uhr.fecha_fin ASC, uhr.id ASC";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $idUsuario);
$stmt->execute();
$resultado = $stmt->get_result();

$data = array();
while ($row = $resultado->fetch_assoc()) {
    $data[] = $row;
}

$stmt->close();
$conex->close();

echo json_encode(array("success" => true, "data" => $data));
