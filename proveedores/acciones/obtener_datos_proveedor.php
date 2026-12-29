<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

$id = $_REQUEST["id"];
$fecha = $_REQUEST["fecha"];

// Obtener la forma de pago del proveedor
$sql = "SELECT * FROM proveedores WHERE codigo_proveedor = '$id'";
$result = $conex->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $nif_cif = $row["cif"];
    echo json_encode(["cif" => $nif_cif]);
} else {
    echo json_encode(["error" => "Proveedor no encontrado"]);
}