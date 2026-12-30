<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
requerirAlgunPermiso(['crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

// select2 de clientes para las reservas: ?q=nombre, documento o teléfono  |  ?id=N
$campos = "c.codigo_cliente AS id, TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS text, c.cif, c.movil, c.telefono, c.avisos, c.bloquear_ventas,
           (SELECT COUNT(*) FROM clientes_conductores cd WHERE cd.codigo_cliente = c.codigo_cliente AND cd.activo = 1) AS conductores";
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $conex->prepare("SELECT $campos FROM clientes c WHERE c.codigo_cliente = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc() ?: new stdClass());
    exit;
}
$patron = '%' . str_replace(' ', '%', trim((string)($_GET['q'] ?? ''))) . '%';
$stmt = $conex->prepare("SELECT $campos FROM clientes c
                          WHERE CONCAT_WS(' ', c.nombre, c.apellidos, c.cif, c.movil, c.telefono) LIKE ?
                             OR EXISTS (SELECT 1 FROM clientes_conductores cd WHERE cd.codigo_cliente = c.codigo_cliente
                                         AND CONCAT_WS(' ', cd.nombre, cd.apellidos, cd.documento) LIKE ?)
                       ORDER BY c.nombre, c.apellidos LIMIT 50");
$stmt->bind_param('ss', $patron, $patron);
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
