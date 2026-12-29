<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idFuenteCaptacion = $_POST["id_fuente_captacion"];
$descripcion = $_POST["descripcion"];

$sqlInsertar = "UPDATE fuentes_captacion SET descripcion='$descripcion' WHERE id='$idFuenteCaptacion'";

$resultInsertar = mysqli_query($conex, $sqlInsertar);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Fuente de captación editada con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar fuente de captación.']);
}