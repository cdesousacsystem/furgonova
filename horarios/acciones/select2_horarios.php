<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// Obtener el término de búsqueda si existe
$searchTerm = isset($_GET['q']) ? $_GET['q'] : '';

// Consulta para obtener los horarios
if ($searchTerm != '') {
    $sql = "SELECT id, nombre FROM horarios WHERE nombre LIKE ? ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
    $searchTerm = "%$searchTerm%";
    $stmt->bind_param("s", $searchTerm);
} else {
    $sql = "SELECT id, nombre FROM horarios ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
}

// Ejecutar la consulta
$stmt->execute();

// Almacenar el resultado
$stmt->store_result();

// Vincular las columnas de resultados a variables
$stmt->bind_result($id_horario, $nombre_horario);

$horarios = array();

// Verificar si se encontraron resultados
if ($stmt->num_rows > 0) {
    // Obtener los datos de cada fila
    while ($stmt->fetch()) {
        $horarios[] = array("id" => $id_horario, "text" => $nombre_horario);
    }
}

// Cerrar el statement y la conexión
$stmt->close();
$conexion->close();

// Devolver los datos en formato JSON
echo json_encode($horarios);
?>