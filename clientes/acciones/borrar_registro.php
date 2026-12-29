<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";
require_once "../../includes/deudas_clientes.php";

mysqli_set_charset($conex, "utf8");

$id_registro = $_POST['id_registro'];
$idCliente = 0;
$sqlCliente = "SELECT codigo_cliente FROM clientes_bonos WHERE id = '$id_registro' LIMIT 1";
$resultadoCliente = mysqli_query($conex, $sqlCliente);
if ($resultadoCliente && $filaCliente = mysqli_fetch_assoc($resultadoCliente)) {
    $idCliente = (int)$filaCliente['codigo_cliente'];
}

$sql = "DELETE FROM clientes_bonos WHERE id = '$id_registro'";
$resultado = mysqli_query($conex, $sql);

if ($resultado) {
    if ($idCliente > 0) {
        recalcularDeudaPaciente($conex, $idCliente);
    }
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => $conex->error]);
}
