<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/fotos_identidad.php";
requerirPermiso('borrar_conductor-cliente');

header('Content-Type: application/json; charset=utf-8');

$idConductor = (int)($_POST['id_conductor'] ?? 0);
$idCliente = (int)($_POST['id_cliente'] ?? 0);

// Si figura en alguna reserva no se borra: se da de baja (activo = 0) y se conserva en el historial.
$conex->begin_transaction();
try {
    $stmt = $conex->prepare("SELECT principal FROM clientes_conductores WHERE id_conductor = ? AND codigo_cliente = ? FOR UPDATE");
    $stmt->bind_param('ii', $idConductor, $idCliente);
    $stmt->execute();
    $conductor = $stmt->get_result()->fetch_assoc();
    if (!$conductor) {
        $conex->rollback();
        echo json_encode(['success' => false, 'message' => 'El conductor no existe.']);
        exit;
    }

    $stmt = $conex->prepare("SELECT COUNT(*) FROM reservas WHERE id_conductor = ?");
    $stmt->bind_param('i', $idConductor);
    $stmt->execute();
    $enReservas = (int)$stmt->get_result()->fetch_row()[0];
    $stmt = $conex->prepare($enReservas > 0
        ? "UPDATE clientes_conductores SET activo = 0, principal = 0 WHERE id_conductor = ? AND codigo_cliente = ?"
        : "DELETE FROM clientes_conductores WHERE id_conductor = ? AND codigo_cliente = ?");
    $stmt->bind_param('ii', $idConductor, $idCliente);
    $stmt->execute();

    // Si era el principal, pasa a serlo el siguiente conductor activo.
    if ((int)$conductor['principal'] === 1) {
        $stmt = $conex->prepare(
            "UPDATE clientes_conductores SET principal = 1
              WHERE codigo_cliente = ? AND activo = 1
           ORDER BY id_conductor LIMIT 1"
        );
        $stmt->bind_param('i', $idCliente);
        $stmt->execute();
    }
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('borrar_conductor: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'No se pudo borrar el conductor.']);
    exit;
}

// Borrado del todo: fuera también sus fotos (si solo se da de baja, se conservan).
if ($enReservas === 0) {
    fotosIdentidadBorrarConductor($idCliente, $idConductor);
}

echo json_encode(['success' => true, 'message' => $enReservas > 0
    ? 'El conductor figura en reservas: se ha dado de baja en lugar de borrarlo.'
    : 'Conductor borrado correctamente.']);
