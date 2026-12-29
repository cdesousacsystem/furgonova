<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

mysqli_set_charset($conex, "utf8");

// Obtener el ID de la almacen
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Consulta para obtener la almacen por ID
$sql = "SELECT id_articulo, descripcion1, codigo_articulo FROM articulos WHERE id_articulo = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$tratamiento = array();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $tratamiento = array("id" => $row["id_articulo"], "text" => $row["descripcion1"]);
}

$stmt->close();
$conex->close();

// Devolver los datos en formato JSON
echo json_encode($tratamiento);
?>