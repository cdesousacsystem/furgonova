<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
mysqli_set_charset($conex, "utf8");

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(["success" => false, "message" => "ID de cita no válido."]);
    exit;
}

// Primero comprobamos si tiene cobro asociado
$sqlCobro = "SELECT id_cobro FROM cobros WHERE origen = 'c_$id' LIMIT 1";
$resultadoCobro = $conex->query($sqlCobro);

if ($resultadoCobro && $resultadoCobro->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "No se puede eliminar la cita porque ya tiene un cobro asociado."
    ]);
    exit;
}

// Si NO tiene cobro, entonces eliminamos
$sqlUpdate = "UPDATE cobros_planes SET id_cita = 0 WHERE id_cita = $id";
$resultadoUpdate = $conex->query($sqlUpdate);

$sqlDeleteDet = "DELETE FROM citas_det WHERE id_cita = $id";
$resultadoDet = $conex->query($sqlDeleteDet);

$sqlDeleteCita = "DELETE FROM citas WHERE id = $id";
$resultadoCita = $conex->query($sqlDeleteCita);

$conex->close();

if ($resultadoUpdate && $resultadoDet && $resultadoCita) {
    echo json_encode(["success" => true, "message" => "Cita eliminada correctamente."]);
} else {
    echo json_encode(["success" => false, "message" => "Error al eliminar la cita."]);
}
?>