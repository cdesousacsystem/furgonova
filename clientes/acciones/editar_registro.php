<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$registro = json_decode($_POST['registro'], true);
$id_registro = isset($_POST['id_registro']) ? (int) $_POST['id_registro'] : 0;
$sesionesTotales = isset($registro['sesiones_totales']) ? (int) $registro['sesiones_totales'] : -1;
$sesionesGastadas = isset($registro['sesiones_gastadas']) ? (int) $registro['sesiones_gastadas'] : -1;

if ($id_registro <= 0 || $sesionesTotales < 0 || $sesionesGastadas < 0 || $sesionesGastadas > $sesionesTotales) {
    echo json_encode([
        'success' => false,
        'message' => 'Las sesiones gastadas no pueden superar las sesiones totales.'
    ]);
    exit;
}

$sesionesRestantes = $sesionesTotales - $sesionesGastadas;

$sql = "UPDATE clientes_bonos SET sesiones_totales = '$sesionesTotales',
        sesiones_gastadas = '$sesionesGastadas',
        sesiones_restantes = '$sesionesRestantes' WHERE id = '$id_registro'";
$resultado = mysqli_query($conex, $sql);
$mensajeError = $conex->error;
mysqli_close($conex);

if ($resultado) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $mensajeError]);
}
