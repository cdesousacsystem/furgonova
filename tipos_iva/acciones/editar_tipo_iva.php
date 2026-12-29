<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idTipoIva = $_REQUEST["id_iva"];
$descripcion = $_REQUEST["descripcion"];
$valor = $_REQUEST["valor"];

$sqlInsertar = "UPDATE tipos_iva SET descripcion='$descripcion', valor=$valor WHERE id_iva='$idTipoIva'";

$resultInsertar = mysqli_query($conex, $sqlInsertar);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'IVA editado con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar IVA.']);
}