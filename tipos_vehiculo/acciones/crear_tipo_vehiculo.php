<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/vehiculos.php";
requerirPermiso('crear_tipo-vehiculo');

header('Content-Type: application/json; charset=utf-8');

[$c, $error] = tipoVehiculoLeerFormulario($conex, $_POST);
if ($error !== null) {
    echo json_encode(['success' => false, 'message' => $error]);
    exit;
}

$columnas = array_merge(['nombre', 'descripcion', 'precio_dia_base', 'fianza_base'], COLUMNAS_CONDICIONES_ALQUILER);
$stmt = $conex->prepare("INSERT INTO tipos_vehiculo (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
bindTodoTexto($stmt, array_map(fn($col) => $c[$col], $columnas));
$stmt->execute();
echo json_encode(['success' => true, 'message' => 'Tipo de vehículo creado correctamente.', 'ultimoId' => (int)$conex->insert_id]);
