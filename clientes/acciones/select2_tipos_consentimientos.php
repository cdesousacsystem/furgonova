<?php
require_once __DIR__ . "/../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");

$searchTerm = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$idEspecialidad = filter_input(INPUT_GET, 'idEspecialidad', FILTER_VALIDATE_INT);

$sql = "SELECT id, nombre
        FROM tipos_consentimiento
        WHERE 1=1";
$params = [];
$types = "";

if ($searchTerm !== '') {
    $sql .= " AND nombre LIKE ?";
    $params[] = "%$searchTerm%";
    $types .= "s";
}

if ($idEspecialidad !== null && $idEspecialidad !== false) {
    $sql .= " AND id_especialidad = ?";
    $params[] = $idEspecialidad;
    $types .= "i";
}

$sql .= " ORDER BY nombre ASC";
$stmt = $conex->prepare($sql);

if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$resultado = $stmt->get_result();
$tipos = [];

while ($fila = $resultado->fetch_assoc()) {
    $id = (int)$fila['id'];
    $tipo = (string)$fila['nombre'];
    $tipos[] = ["id" => $id, "text" => $tipo];
}

echo json_encode($tipos);
?>
