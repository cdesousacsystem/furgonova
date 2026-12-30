<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_POST['id_tipo_mantenimiento'] ?? 0);
requerirPermiso($id > 0 ? 'editar_tipo-mantenimiento' : 'crear_tipo-mantenimiento');

$nombre = mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 100, 'UTF-8');
$descripcion = mb_substr(trim((string)($_POST['descripcion'] ?? '')), 0, 255, 'UTF-8');
$intervaloKm = enteroONull($_POST['intervalo_km'] ?? '');
$intervaloMeses = enteroONull($_POST['intervalo_meses'] ?? '');
$esItv = !empty($_POST['es_itv']) ? 1 : 0;

if ($nombre === '') {
    echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
    exit;
}
if ($intervaloKm === false || $intervaloKm === 0 || ($intervaloKm !== null && $intervaloKm > 1000000)) {
    echo json_encode(['success' => false, 'message' => 'El intervalo en km debe ser un número entero mayor que cero.']);
    exit;
}
if ($intervaloMeses === false || $intervaloMeses === 0 || ($intervaloMeses !== null && $intervaloMeses > 120)) {
    echo json_encode(['success' => false, 'message' => 'El intervalo en meses debe estar entre 1 y 120.']);
    exit;
}

$stmt = $conex->prepare("SELECT 1 FROM tipos_mantenimiento WHERE nombre = ? AND id_tipo_mantenimiento <> ?");
$stmt->bind_param('si', $nombre, $id);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
    echo json_encode(['success' => false, 'message' => 'Ya existe un tipo de mantenimiento con ese nombre.']);
    exit;
}

if ($id > 0) {
    $stmt = $conex->prepare("UPDATE tipos_mantenimiento SET nombre = ?, descripcion = ?, intervalo_km = ?, intervalo_meses = ?, es_itv = ? WHERE id_tipo_mantenimiento = ?");
    $stmt->bind_param('ssiiii', $nombre, $descripcion, $intervaloKm, $intervaloMeses, $esItv, $id);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Tipo de mantenimiento actualizado correctamente.', 'id' => $id]);
} else {
    $stmt = $conex->prepare("INSERT INTO tipos_mantenimiento (nombre, descripcion, intervalo_km, intervalo_meses, es_itv) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('ssiii', $nombre, $descripcion, $intervaloKm, $intervaloMeses, $esItv);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Tipo de mantenimiento creado correctamente.', 'id' => (int)$conex->insert_id]);
}
