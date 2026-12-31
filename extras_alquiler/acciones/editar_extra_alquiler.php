<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/extras_alquiler.php";
requerirPermiso('editar_extra-alquiler');

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_extra'] ?? 0);
$stmt = $conex->prepare("SELECT 1 FROM extras_alquiler WHERE id_extra = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'El extra no existe.']);
    exit;
}
[$c, $error] = extraAlquilerLeerFormulario($conex, $_POST, $id);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

// Las reservas que ya lo tienen conservan su nombre, precio y forma de cobro (reservas_extras).
$stmt = $conex->prepare("UPDATE extras_alquiler SET nombre = ?, descripcion = ?, precio = ?, modo = ?, activo = ? WHERE id_extra = ?");
$stmt->bind_param('ssdsii', $c['nombre'], $c['descripcion'], $c['precio'], $c['modo'], $c['activo'], $id);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Extra editado correctamente.']);
