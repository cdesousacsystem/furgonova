<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler.php";
requerirPermiso('editar_presupuesto');
requerirPermiso('crear_reserva');

header('Content-Type: application/json; charset=utf-8');

// Acepta el presupuesto y crea su reserva (confirmada). id_vehiculo: el elegido al aceptar
// (obligatorio si el presupuesto solo tiene el tipo de vehículo).
$id = (int)($_POST['id_presupuesto'] ?? 0);
$idVehiculo = (int)($_POST['id_vehiculo'] ?? 0) ?: null;
$conex->begin_transaction();
try {
    [$ok, $mensaje, $idReserva] = presupuestoAceptar($conex, $id, $idVehiculo, (int)$_SESSION['login_id']);
    $ok ? $conex->commit() : $conex->rollback();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('aceptar_presupuesto: ' . $e->getMessage());
    [$ok, $mensaje, $idReserva] = [false, 'Error al aceptar el presupuesto.', null];
}
echo json_encode(['success' => $ok, 'message' => $mensaje, 'id_reserva' => $idReserva]);
