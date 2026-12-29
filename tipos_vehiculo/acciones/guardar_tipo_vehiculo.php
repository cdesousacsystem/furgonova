<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_vehiculo'] ?? 0);
requerirPermiso($id > 0 ? 'editar_tipo-vehiculo' : 'crear_tipo-vehiculo');

$nombre = mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 100, 'UTF-8');
$descripcion = mb_substr(trim((string)($_POST['descripcion'] ?? '')), 0, 255, 'UTF-8');
$precio = numeroDecimalONull($_POST['precio_dia_base'] ?? '');
$fianza = numeroDecimalONull($_POST['fianza_base'] ?? '');

if ($nombre === '') {
    echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
    exit;
}
foreach (['precio_dia_base' => $precio, 'fianza_base' => $fianza] as $campo => $valor) {
    if (trim((string)($_POST[$campo] ?? '')) !== '' && ($valor === null || $valor < 0)) {
        echo json_encode(['success' => false, 'message' => 'El precio y la fianza deben ser importes válidos.']);
        exit;
    }
}
$precio = $precio ?? 0.0;
$fianza = $fianza ?? 0.0;

$stmt = $conex->prepare("SELECT 1 FROM tipos_vehiculo WHERE nombre = ? AND id_tipo_vehiculo <> ?");
$stmt->bind_param('si', $nombre, $id);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'Ya existe un tipo de vehículo con ese nombre.']);
    exit;
}

if ($id > 0) {
    $stmt = $conex->prepare("UPDATE tipos_vehiculo SET nombre = ?, descripcion = ?, precio_dia_base = ?, fianza_base = ? WHERE id_tipo_vehiculo = ?");
    $stmt->bind_param('ssddi', $nombre, $descripcion, $precio, $fianza, $id);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Tipo de vehículo actualizado correctamente.', 'id' => $id]);
} else {
    $stmt = $conex->prepare("INSERT INTO tipos_vehiculo (nombre, descripcion, precio_dia_base, fianza_base) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssdd', $nombre, $descripcion, $precio, $fianza);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Tipo de vehículo creado correctamente.', 'id' => (int)$conex->insert_id]);
}
