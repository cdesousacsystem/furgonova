<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

// Obtener el ID de la almacen
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Consulta para obtener la almacen por ID
$sql = "SELECT id_usuario, nombre FROM usuarios WHERE id_usuario = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$usuario = array();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $usuario = array("id" => $row["id_usuario"], "text" => $row["nombre"]);
}

$stmt->close();
$conex->close();

// Devolver los datos en formato JSON
echo json_encode($usuario);
?>