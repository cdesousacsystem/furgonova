<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/horarios_usuarios.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");
asegurarTablaUsuariosHorariosRangos($conex);

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode(array("success" => false, "message" => "No se ha indicado el rango a eliminar."));
    exit;
}

$stmt = $conex->prepare("UPDATE usuarios_horarios_rangos SET activo = 0, updated_at = NOW() WHERE id = ?");
$stmt->bind_param("i", $id);
$ok = $stmt->execute();
$stmt->close();
$conex->close();

echo json_encode(array("success" => $ok, "message" => $ok ? "Rango eliminado correctamente." : "No se ha podido eliminar el rango."));
