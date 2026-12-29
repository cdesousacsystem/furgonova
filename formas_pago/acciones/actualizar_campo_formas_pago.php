<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "asegurar_campos_formas_pago.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexion: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
asegurarCamposFormasPago($conexion);

$idFormaPago = isset($_POST['forma_pago']) ? (int) $_POST['forma_pago'] : 0;
$campo = isset($_POST['campo']) ? $_POST['campo'] : '';
$valor = isset($_POST['valor']) ? $_POST['valor'] : '';
$camposPermitidos = ['activo'];

if ($idFormaPago <= 0 || !in_array($campo, $camposPermitidos)) {
    echo json_encode(['success' => false, 'message' => 'Datos no validos.']);
    exit;
}

$valor = (int) $valor === 1 ? 1 : 0;
$stmt = $conexion->prepare("UPDATE formas_pago SET activo = ? WHERE forma_pago = ?");
$stmt->bind_param("ii", $valor, $idFormaPago);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Forma de pago actualizada correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la forma de pago.']);
}
?>
