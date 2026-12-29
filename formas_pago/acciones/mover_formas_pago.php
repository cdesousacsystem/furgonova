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
$direccion = isset($_POST['direccion']) ? $_POST['direccion'] : '';

if ($idFormaPago <= 0 || !in_array($direccion, ['arriba', 'abajo'])) {
    echo json_encode(['success' => false, 'message' => 'Datos no validos.']);
    exit;
}

$stmtActual = $conexion->prepare("SELECT forma_pago, orden FROM formas_pago WHERE forma_pago = ?");
$stmtActual->bind_param("i", $idFormaPago);
$stmtActual->execute();
$actual = $stmtActual->get_result()->fetch_assoc();

if (!$actual) {
    echo json_encode(['success' => false, 'message' => 'Forma de pago no encontrada.']);
    exit;
}

if ($direccion === 'arriba') {
    $sqlCercano = "SELECT forma_pago, orden FROM formas_pago WHERE orden < ? OR (orden = ? AND forma_pago < ?) ORDER BY orden DESC, forma_pago DESC LIMIT 1";
} else {
    $sqlCercano = "SELECT forma_pago, orden FROM formas_pago WHERE orden > ? OR (orden = ? AND forma_pago > ?) ORDER BY orden ASC, forma_pago ASC LIMIT 1";
}

$stmtCercano = $conexion->prepare($sqlCercano);
$stmtCercano->bind_param("iii", $actual['orden'], $actual['orden'], $idFormaPago);
$stmtCercano->execute();
$cercano = $stmtCercano->get_result()->fetch_assoc();

if (!$cercano) {
    echo json_encode(['success' => true, 'message' => 'La forma de pago ya esta en el limite.']);
    exit;
}

$stmtUpdateActual = $conexion->prepare("UPDATE formas_pago SET orden = ? WHERE forma_pago = ?");
$stmtUpdateActual->bind_param("ii", $cercano['orden'], $actual['forma_pago']);
$stmtUpdateActual->execute();

$stmtUpdateCercano = $conexion->prepare("UPDATE formas_pago SET orden = ? WHERE forma_pago = ?");
$stmtUpdateCercano->bind_param("ii", $actual['orden'], $cercano['forma_pago']);
$stmtUpdateCercano->execute();

echo json_encode(['success' => true, 'message' => 'Orden actualizado correctamente.']);
?>
