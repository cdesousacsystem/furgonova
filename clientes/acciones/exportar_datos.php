<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
requerirPermiso('crear_cliente');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=clientes_exportados.csv');
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$nombre = isset($_REQUEST['nombre']) ? $_REQUEST['nombre'] : '';
$apellidos = isset($_REQUEST['apellidos']) ? $_REQUEST['apellidos'] : '';
$poblacion = isset($_REQUEST['poblacion']) ? $_REQUEST['poblacion'] : '';
$provincia = isset($_REQUEST['provincia']) ? $_REQUEST['provincia'] : '';
$preferencia_contacto = isset($_REQUEST['preferencia_contacto']) ? $_REQUEST['preferencia_contacto'] : '';
$fuente_captacion = isset($_REQUEST['fuente_captacion']) ? $_REQUEST['fuente_captacion'] : '';

$where = [];

if (!empty($nombre)) {
    $where[] = "nombre LIKE '%" . $conexion->real_escape_string($nombre) . "%'";
}

if (!empty($apellidos)) {
    $where[] = "apellidos LIKE '%" . $conexion->real_escape_string($apellidos) . "%'";
}

if (!empty($poblacion)) {
    $where[] = "poblacion LIKE '%" . $conexion->real_escape_string($poblacion) . "%'";
}

if (!empty($provincia)) {
    $where[] = "provincia LIKE '%" . $conexion->real_escape_string($provincia) . "%'";
}

if (!empty($preferencia_contacto)) {
    $where[] = "preferencia_contacto = '" . $conexion->real_escape_string($preferencia_contacto) . "'";
}

if (!empty($fuente_captacion)) {
    $where[] = "fuente_captacion = '" . $conexion->real_escape_string($fuente_captacion) . "'";
}

$sql = "SELECT 
    codigo_cliente,nombre,apellidos,cif,direccion,cp,poblacion,provincia,
    telefono,movil,email,fecha,bloquear_ventas,preferencia_contacto,
    fuente_captacion,fecha_nacimiento,edad
    FROM clientes";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$resultado = $conexion->query($sql);

$output = fopen('php://output', 'w');

// 👇 CLAVE
echo "\xEF\xBB\xBF";

// Cabecera del CSV
fputcsv($output, [
    'codigo_cliente','nombre','apellidos','cif','direccion','cp','poblacion',
    'provincia','telefono','movil','email','fecha','bloquear_ventas',
    'preferencia_contacto','fuente_captacion','fecha_nacimiento','edad'
], ';');

// Datos
while ($fila = $resultado->fetch_assoc()) {
    fputcsv($output, $fila, ';');
}

fclose($output);
exit;