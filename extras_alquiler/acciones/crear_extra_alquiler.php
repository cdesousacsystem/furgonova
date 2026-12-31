<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/extras_alquiler.php";
requerirPermiso('crear_extra-alquiler');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = extraAlquilerLeerFormulario($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$stmt = $conex->prepare("INSERT INTO extras_alquiler (nombre, descripcion, precio, modo, activo) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param('ssdsi', $c['nombre'], $c['descripcion'], $c['precio'], $c['modo'], $c['activo']);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Extra creado correctamente.', 'ultimoId' => (int)$conex->insert_id]);
