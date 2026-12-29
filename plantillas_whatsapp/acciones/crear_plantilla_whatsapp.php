<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$mensaje = $_REQUEST["mensaje"];
$nombre = $_REQUEST["nombre"];
$sqlInsertar = "INSERT INTO plantillas_whatsapp (nombre, mensaje) VALUES ('$nombre', '$mensaje')";

$resultInsertar = mysqli_query($conex, $sqlInsertar);

if ($resultInsertar) {
    // Obtener el ID del último registro insertado
    $ultimoId = strval(mysqli_insert_id($conex));
    // Enviar la respuesta como JSON
    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al insertar preferencia de contacto.']);
}