<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexion: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$sql = "SELECT forma_pago, nombre FROM formas_pago WHERE forma_pago = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$formaPago = array();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $formaPago = array("id" => $row["forma_pago"], "text" => $row["nombre"]);
}

$stmt->close();
$conexion->close();

echo json_encode($formaPago);
?>
