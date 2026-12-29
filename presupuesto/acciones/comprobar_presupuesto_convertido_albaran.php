<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
$id_presupuesto = isset($_POST['id_presupuesto']) ? intval($_POST['id_presupuesto']) : 0;

$sql = "SELECT id_albaran FROM convertidos WHERE id_presupuesto = $id_presupuesto";

$result = $conex->query($sql);
$row = $result->fetch_array();


if ($result->num_rows > 0 && $row['id_albaran'] != null) {
        echo 1;
        exit;
    }

echo 0;
while ($row = $result->fetch_array()) {
    if ($row['id_albaran'] != null) {
        echo 1;
        exit;
    }
}