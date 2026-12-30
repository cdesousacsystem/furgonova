<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirPermiso('editar_reserva');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_reserva'] ?? 0);
$conex->begin_transaction();
try {
    [$ok, $mensaje] = reservaCambiarEstado($conex, $id, (string)($_POST['estado'] ?? ''), $_POST);
    $ok ? $conex->commit() : $conex->rollback();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('cambiar_estado_reserva: ' . $e->getMessage());
    [$ok, $mensaje] = [false, 'Error al cambiar el estado.'];
}
$r = $ok ? reservaLeer($conex, $id) : null;
echo json_encode(['success' => $ok, 'message' => $mensaje, 'estado' => $r['estado'] ?? null]);
