<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// Obtener el término de búsqueda si existe
$searchTerm = isset($_GET['q']) ? $_GET['q'] : '';

// Consulta para obtener los clientes
if ($searchTerm != '') {
    $sql = "SELECT codigo_cliente, nombre, apellidos, bloquear_ventas, avisos , cif
            FROM clientes 
            WHERE nombre LIKE ? 
               OR apellidos LIKE ?
               OR CONCAT(nombre, ' ', apellidos) LIKE ?
            ORDER BY nombre";

    $stmt = $conexion->prepare($sql);
    $searchTerm = "%$searchTerm%";
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
} else {
    $sql = "SELECT * FROM clientes ORDER BY nombre";
    $stmt = $conexion->prepare($sql);
}

$stmt->execute();
$resultado = $stmt->get_result();

$clientes = array();

if ($resultado->num_rows > 0) {
    // Obtener datos de cada fila
    while($row = $resultado->fetch_assoc()) {
        $clientes[] = array("id" => $row["codigo_cliente"], "text" => $row["nombre"] . " " . $row["apellidos"], "cif" => $row["cif"], "bloquear_ventas" => $row["bloquear_ventas"], "avisos" => $row["avisos"]);
    }
}

$conexion->close();

// Devolver los datos en formato JSON
echo json_encode($clientes);