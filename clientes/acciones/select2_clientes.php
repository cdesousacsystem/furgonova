<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

// select2 de clientes (presupuestos, facturas, cobros y reservas): ?q=texto
// Busca por nombre, apellidos, documento, teléfonos y por los conductores del cliente.
// Para preseleccionar una opción, get_cliente_by_id.php.
// Sin cabecera JSON: algunas pantallas antiguas hacen JSON.parse() de la respuesta.
$termino = trim((string)($_GET['q'] ?? ''));
$campos = "c.codigo_cliente AS id, TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS text, c.cif, c.movil, c.telefono,
           c.bloquear_ventas, c.avisos,
           (SELECT COUNT(*) FROM clientes_conductores cd WHERE cd.codigo_cliente = c.codigo_cliente AND cd.activo = 1) AS conductores";
if ($termino !== '') {
    $patron = '%' . str_replace(' ', '%', $termino) . '%';
    $stmt = $conex->prepare(
        "SELECT $campos FROM clientes c
          WHERE CONCAT_WS(' ', c.nombre, c.apellidos, c.cif, c.movil, c.telefono) LIKE ?
             OR EXISTS (SELECT 1 FROM clientes_conductores cd WHERE cd.codigo_cliente = c.codigo_cliente
                         AND CONCAT_WS(' ', cd.nombre, cd.apellidos, cd.documento) LIKE ?)
       ORDER BY c.nombre, c.apellidos"
    );
    $stmt->bind_param('ss', $patron, $patron);
} else {
    $stmt = $conex->prepare("SELECT $campos FROM clientes c ORDER BY c.nombre, c.apellidos");
}
$stmt->execute();
echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
