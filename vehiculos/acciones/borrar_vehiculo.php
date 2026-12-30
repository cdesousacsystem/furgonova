<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('borrar_vehiculo');

header('Content-Type: application/json; charset=utf-8');

$idVehiculo = (int)($_POST['id_vehiculo'] ?? 0);

// Con historial (mantenimientos o reservas) no se borra: se da de baja y se conserva el historial.
foreach (['mantenimientos' => 'mantenimiento(s)', 'reservas' => 'reserva(s)'] as $tabla => $descripcion) {
    $stmt = $conex->prepare("SELECT COUNT(*) FROM `$tabla` WHERE id_vehiculo = ?");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $cuantos = (int)$stmt->get_result()->fetch_row()[0];
    if ($cuantos > 0) {
        echo json_encode(['success' => false, 'message' => "No se puede borrar: tiene $cuantos $descripcion en su historial. Si deja la flota, póngalo en estado Baja desde su ficha."]);
        exit;
    }
}

$stmt = $conex->prepare("DELETE FROM vehiculos WHERE id_vehiculo = ?");
$stmt->bind_param('i', $idVehiculo);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    documentacionBorrarCarpetaFicha('vehiculos', $idVehiculo);
    echo json_encode(['success' => true, 'message' => 'Vehículo borrado correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'El vehículo no existe.']);
}
