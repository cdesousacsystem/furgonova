<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// Obtener el ID del horario
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Consulta para obtener el horario por ID
$sql = "SELECT id, nombre FROM horarios WHERE id = ?";
$stmt = $conexion->prepare($sql);

if ($stmt === false) {
    die('Error en la preparación de la consulta: ' . htmlspecialchars($conexion->error));
}

// Vincular el parámetro a la consulta
$stmt->bind_param("i", $id);

// Ejecutar la consulta
$stmt->execute();

// Almacenar el resultado
$stmt->store_result();

// Definir variables para vincular los resultados
$stmt->bind_result($id_horario, $nombre_horario);

$horario = array();

// Verificar si hay resultados
if ($stmt->num_rows > 0) {
    // Obtener los resultados
    while ($stmt->fetch()) {
        $horario = array("id" => $id_horario, "text" => $nombre_horario);
    }
}

// Cerrar el statement y la conexión
$stmt->close();
$conexion->close();

// Devolver los datos en formato JSON
echo json_encode($horario);
?>