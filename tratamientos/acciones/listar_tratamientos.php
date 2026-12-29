<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

if (isset($_GET['filtro_especialidad']) && !empty($_GET['filtro_especialidad'])) {
    $filtro_especialidad = intval($_GET['filtro_especialidad']);
    $where_especialidad = " WHERE especialidad = $filtro_especialidad ";
} else {
    $where_especialidad = "";
}

// Usar una consulta JOIN para obtener los datos necesarios en una sola consulta
$sql = "SELECT * FROM articulos" . $where_especialidad;

$resultado = $conexion->query($sql);

$data = array();

if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {

        // Forzar conversiones a float antes del cálculo
        //cogemos el id_especialidad y buscamos su nombre en la tabla especialidades
        $sql_especialidad = "SELECT nombre FROM especialidades WHERE id = " . intval($row['especialidad']);
        $resultado_especialidad = $conexion->query($sql_especialidad);
        if ($resultado_especialidad->num_rows > 0) {
            $especialidad_row = $resultado_especialidad->fetch_assoc();
            $row['especialidad'] = $especialidad_row['nombre'];
        } else {
            $row['especialidad'] = "Desconocida";
        }

        $pvp1_float = isset($row['pvp1']) ? floatval($row['pvp1']) : 0.0;

        // Formatear pvp1 y pvpiva explícitamente como strings con punto decimal
        $row['pvp1'] = number_format($pvp1_float, 2, '.', '');

        $data[] = $row;
    }
}

$conexion->close();

echo json_encode(array("data" => $data));
?>
