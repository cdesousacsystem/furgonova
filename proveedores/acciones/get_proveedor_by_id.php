<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

// Obtener el ID de la ubicacion
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Consulta para obtener la ubicacion por ID
$sql = "SELECT id, nombre_fiscal FROM proveedores WHERE id = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$proveedor = array();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $proveedor = array("id" => $row["id"], "text" => $row["nombre_fiscal"]);
}

$stmt->close();
$conex->close();

// Devolver los datos en formato JSON
echo json_encode($proveedor);
?>