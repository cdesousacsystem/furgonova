<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// Conductores activos de un cliente, para elegir el de la reserva (principal primero).
$cliente = (int)($_GET['codigo_cliente'] ?? 0);
$stmt = $conex->prepare(
    "SELECT id_conductor, TRIM(CONCAT(nombre, ' ', apellidos)) AS nombre, documento, carnet_tipo, carnet_fecha_caducidad, principal
       FROM clientes_conductores WHERE codigo_cliente = ? AND activo = 1
   ORDER BY principal DESC, nombre, apellidos"
);
$stmt->bind_param('i', $cliente);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
