<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idCita = $_REQUEST["id"];
$id_motivo = $_REQUEST["id_motivo"];

$sqlInsertar = "UPDATE citas SET id_motivo_cancelacion='$id_motivo' WHERE id='$idCita'";
$resultInsertar = mysqli_query($conex, $sqlInsertar);


if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Motivo de cancelación editado con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar motivo de cancelación.']);
}