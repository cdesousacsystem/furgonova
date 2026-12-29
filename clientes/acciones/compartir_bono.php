<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";



$id_bono_compartir = $_POST["id_bono_compartir"];
$cliente_compartir = $_POST["select_cliente_compartir"];
$id_cliente = $_POST["id_cliente"];

$sqlCompartir = "UPDATE clientes_bonos SET compartido_con='$cliente_compartir' WHERE id ='$id_bono_compartir'";

$resultInsertar = mysqli_query($conex, $sqlCompartir);
if ($resultInsertar) {
    echo json_encode(['success' => true, 'message' => 'Bono compartido con éxito.', 'id_cliente' => $id_cliente]);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al compartir bono.', 'id_cliente' => $id_cliente]);
}