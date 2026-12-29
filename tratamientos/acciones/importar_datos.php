<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Error de conexión']));
}
mysqli_set_charset($conexion, "utf8");

$response = [
    'success' => true,
    'insertados' => 0,
    'actualizados' => 0,
    'errores' => 0,
    'detalle_errores' => []
];

if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != 0) {
    echo json_encode(['success' => false, 'message' => 'Error al subir el archivo']);
    exit;
}

$archivo = $_FILES['archivo']['tmp_name'];

if (($handle = fopen($archivo, "r")) === false) {
    echo json_encode(['success' => false, 'message' => 'No se pudo leer el archivo']);
    exit;
}

$cabecera = fgetcsv($handle, 0, ';'); // saltar cabecera

while (($data = fgetcsv($handle, 0, ';')) !== false) {

    try {
        // Normalizar encoding
        $data = array_map('limpiarTexto', $data);

        // Mapear columnas
        list(
            $id_articulo, $codigo_articulo, $descripcion, $duracion, $especialidad, $pvp, $color
            ) = $data;

        $id_articulo = trim($id_articulo);
        $codigo_articulo = trim($codigo_articulo);
        $descripcion = mb_strtoupper(trim($descripcion), 'UTF-8');
        $duracion = trim($duracion);
        $especialidad = trim($especialidad);
        $pvp = str_replace(',', '.', trim($pvp));
        $color = trim($color);

        $existe = false;

        if (!empty($id_articulo)) {
            $sql_check = "SELECT id_articulo FROM articulos WHERE id_articulo = '" . $conexion->real_escape_string($id_articulo) . "'";
            $res_check = $conexion->query($sql_check);
            $existe = $res_check->num_rows > 0;
        }

        if (empty($id_articulo) || !$existe) {

            $sql = "INSERT INTO articulos (
                        id_articulo, codigo_articulo, descripcion1, duracion, especialidad, pvp1, color
                    ) VALUES (
                        " . (!empty($id_articulo) ? "'" . $conexion->real_escape_string($id_articulo) . "'" : "NULL") . ",
                        '" . $conexion->real_escape_string($codigo_articulo) . "',
                        '" . $conexion->real_escape_string($descripcion) . "',
                        '" . $conexion->real_escape_string($duracion) . "',
                        '" . $conexion->real_escape_string($especialidad) . "',
                        '" . $conexion->real_escape_string($pvp) . "',
                        '" . $conexion->real_escape_string($color) . "'
            )";

            if ($conexion->query($sql)) {
                $response['insertados']++;
            } else {
                throw new Exception($conexion->error);
            }
        } else {

            $sql = "UPDATE articulos SET
                codigo_articulo='" . $conexion->real_escape_string($codigo_articulo) . "',
                descripcion1='" . $conexion->real_escape_string($descripcion) . "',
                duracion='" . $conexion->real_escape_string($duracion) . "',
                especialidad='" . $conexion->real_escape_string($especialidad) . "',
                pvp1='" . $conexion->real_escape_string($pvp) . "',
                color='" . $conexion->real_escape_string($color) . "'
                WHERE id_articulo = '" . $conexion->real_escape_string($id_articulo) . "'";

            if ($conexion->query($sql)) {
                $response['actualizados']++;
            } else {
                throw new Exception($conexion->error);
            }
        }
    } catch (Exception $e) {
        $response['errores']++;
        $response['detalle_errores'][] = $e->getMessage();
    }
}

fclose($handle);

echo json_encode($response);
exit;