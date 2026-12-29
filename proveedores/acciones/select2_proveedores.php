<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

// Obtener el término de búsqueda si existe
$searchTerm = isset($_GET['q']) ? $_GET['q'] : '';

// Consulta para obtener los proveedores
if ($searchTerm != '') {
    $sql = "SELECT id, nombre_fiscal FROM proveedores WHERE nombre_fiscal LIKE ? ORDER BY nombre_fiscal";
    $stmt = $conex->prepare($sql);
    $searchTerm = "%$searchTerm%";
    $stmt->bind_param("s", $searchTerm);
} else {
    $sql = "SELECT id, nombre_fiscal FROM proveedores ORDER BY nombre_fiscal ASC";
    $stmt = $conex->prepare($sql);
}

$stmt->execute();
$resultado = $stmt->get_result();

$proveedores = array();

if ($resultado->num_rows > 0) {
    // Obtener datos de cada fila
    while($row = $resultado->fetch_assoc()) {
        $proveedores[] = array("id" => $row["id"], "text" => $row["nombre_fiscal"]);
    }
}

$conex->close();

// Devolver los datos en formato JSON
echo json_encode($proveedores);