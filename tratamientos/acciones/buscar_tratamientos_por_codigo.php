<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
$codigo=$_POST['codigo'];

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
    // No filtrar por stock
    $sql = "SELECT a.*
            FROM articulos a
            WHERE a.codigo_articulo LIKE '$codigo%'
            LIMIT 20";

    
$resultado = $conexion->query($sql);

$data = array();

if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        // Formatear el pvp1
        $row['pvp1'] = number_format($row['pvp1'], 2);
        $data[] = $row;
    }
}

$conexion->close();

echo json_encode(array("data" => $data));
?>
