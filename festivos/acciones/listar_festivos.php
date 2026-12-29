<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
include '../../includes/conex.php';
include '../../includes/funciones.php';

$conex = mysqli_connect(BD_HOST, BD_USER, BD_PSW, BD_NAME);

if (!$conex) {
    die("Error de conexión: " . mysqli_connect_error());
}
mysqli_set_charset($conex, "utf8");

$fecha_inicio = $_POST["fecha_inicio"];
$fecha_fin = $_POST["fecha_fin"];
$tipo = $_POST["tipo"];
$criterios = "";

if ($tipo != '' && $tipo != null) {
    $criterios .= "AND tipo = '$tipo'";
}

$sql = "SELECT * FROM festivos 
        WHERE (fecha BETWEEN '$fecha_inicio' AND '$fecha_fin')
        $criterios";
$resultado = $conex->query($sql);

$data = array();

if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $data[] = $row;
    }
}

foreach ($data as $key => $value) {
    $data[$key]['fecha_formateada'] = "<div><span style='display: none'>" . $value['fecha'] . "</span>" . formatearFechaDmy($value['fecha']) . "</div>";
    $data[$key]['tipo'] = ucwords($value['tipo']);
}

$conex->close();

echo json_encode(array("data" => $data));
?>