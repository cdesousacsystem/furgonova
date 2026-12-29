<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$idPreferenciaContacto = $_REQUEST["id_preferencia_contacto"];
$descripcion = $_REQUEST["descripcion"];

$sqlInsertar = "UPDATE preferencias_contacto SET descripcion='$descripcion' WHERE id='$idPreferenciaContacto'";
$resultInsertar = mysqli_query($conex, $sqlInsertar);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Preferencia de contacto editada con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar preferencia de contacto.']);
}