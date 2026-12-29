<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idPlantillaWhatsapp = $_REQUEST["id_plantilla_whatsapp"];
$nombre = $_REQUEST["nombre"];
$mensaje = $_REQUEST["mensaje"];

$sqlInsertar = "UPDATE plantillas_whatsapp SET nombre='$nombre', mensaje='$mensaje' WHERE id='$idPlantillaWhatsapp'";
$resultInsertar = mysqli_query($conex, $sqlInsertar);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Plantilla de whatsapp editada con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar plantilla de whatsapp.']);
}