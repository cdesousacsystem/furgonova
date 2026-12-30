<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirPermiso('crear_tipo-mantenimiento');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = tipoMantenimientoLeerFormulario($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$stmt = $conex->prepare("INSERT INTO tipos_mantenimiento (nombre, descripcion, intervalo_km, intervalo_meses, es_itv) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param('ssiii', $c['nombre'], $c['descripcion'], $c['intervalo_km'], $c['intervalo_meses'], $c['es_itv']);
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de mantenimiento creado correctamente.', 'ultimoId' => (int)$conex->insert_id]);
