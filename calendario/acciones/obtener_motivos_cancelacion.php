<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
mysqli_set_charset($conex, "utf8");

$sql = "SELECT * FROM motivos_cancelacion";
$resultado = $conex->query($sql);

$data = array();
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = $row;
    }
}

$conex->close();

echo json_encode($data);
?>