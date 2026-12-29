<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idMotivoCancelacion = $_REQUEST["id_motivo_cancelacion"];
$descripcion = $_REQUEST["descripcion"];

$sqlInsertar = "UPDATE motivos_cancelacion SET descripcion='$descripcion' WHERE id='$idMotivoCancelacion'";
$resultInsertar = mysqli_query($conex, $sqlInsertar);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Motivo de cancelación editado con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar motivo de cancelación.']);
}