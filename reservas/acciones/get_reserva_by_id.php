<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['ver_submenu_reservas_listado', 'ver_submenu_reservas_cronograma', 'ver_submenu_clientes_listado-de-clientes', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Una reserva concreta: ?id=N  →  {id, text, estado, id_vehiculo, codigo_cliente, fecha_recogida, fecha_devolucion}
$id = (int)($_GET['id'] ?? 0);
$stmt = $conex->prepare(
    "SELECT r.id_reserva AS id,
            CONCAT('Reserva nº ', r.id_reserva, ' · ', v.matricula, ' · ', TRIM(CONCAT(c.nombre, ' ', c.apellidos)), ' · ',
                   DATE_FORMAT(r.fecha_recogida, '%d/%m/%Y')) AS text,
            r.estado, r.id_vehiculo, r.codigo_cliente, r.fecha_recogida, r.fecha_devolucion
       FROM reservas r
       JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
       JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
      WHERE r.id_reserva = ?"
);
$stmt->bind_param('i', $id);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
