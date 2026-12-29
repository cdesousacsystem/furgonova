<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";

mysqli_set_charset($conex, "utf8");

$id_cliente = $_POST['id_cliente'];
$id_bono = $_POST['id_bono'];

//Buscamos los tratamientos pertenecientes a ese bono
$sql_bono = "SELECT * FROM bonos_det WHERE id_bono='$id_bono'";
$resultado_bono = mysqli_query($conex, $sql_bono);
while ($row_bono = mysqli_fetch_assoc($resultado_bono)) {
    $id_tratamiento = $row_bono['id_tratamiento'];
    $sesiones = $row_bono['sesiones'];

    $sql = "INSERT INTO clientes_bonos (codigo_cliente, id_bono, id_tratamiento, sesiones_totales, sesiones_gastadas, sesiones_restantes, fecha_asignacion) 
        VALUES ('$id_cliente', '$id_bono', '$id_tratamiento', '$sesiones', '0', '$sesiones', CURDATE())";
    $resultado = mysqli_query($conex, $sql);
}

if ($resultado) {
    $resumenDeuda = recalcularDeudaPaciente($conex, $id_cliente);
    echo json_encode(['success' => true, 'deuda' => $resumenDeuda]);
} else {
    echo json_encode(['success' => false, 'message' => $conex->error]);
}
