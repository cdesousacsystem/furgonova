<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=tratamientos_exportados.csv');
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$descripcion = isset($_REQUEST['descripcion']) ? $_REQUEST['descripcion'] : '';
$especialidad = isset($_REQUEST['especialidad']) ? $_REQUEST['especialidad'] : '';

$where = [];

if (!empty($descripcion)) {
    $where[] = "descripcion1 LIKE '%" . $conexion->real_escape_string($descripcion) . "%'";
}

if (!empty($especialidad)) {
    $where[] = "especialidad = '" . $conexion->real_escape_string($especialidad) . "'";
}

$sql = "SELECT 
    id_articulo, codigo_articulo, descripcion1, duracion, especialidad, pvp1, color
    FROM articulos";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$resultado = $conexion->query($sql);

$output = fopen('php://output', 'w');

// 👇 CLAVE
echo "\xEF\xBB\xBF";

// Cabecera del CSV
fputcsv($output, [
    'id', 'codigo', 'descripcion', 'duracion', 'especialidad', 'pvp', 'color'
], ';');

// Datos
while ($fila = $resultado->fetch_assoc()) {

    // Formatear el campo decimal
    if (isset($fila['pvp1'])) {
        $fila['pvp1'] = number_format((float)$fila['pvp1'], 2, ',', '');
    }

    fputcsv($output, $fila, ';');
}

fclose($output);
exit;