<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
requerirPermiso('crear_cliente');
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
            $codigo_cliente,$nombre,$apellidos,$cif,$direccion,$cp,$poblacion,
            $provincia,$telefono,$movil,$email,$fecha,$bloquear_ventas,
            $preferencia_contacto,$fuente_captacion,$fecha_nacimiento,$edad
            ) = $data;

        $codigo_cliente = trim($codigo_cliente);
        $nombre = mb_strtoupper(trim($nombre), 'UTF-8');
        $apellidos = mb_strtoupper(trim($apellidos), 'UTF-8');
        $email = strtolower(trim($email));
        $telefono = preg_replace('/\D/', '', $telefono);
        $movil = preg_replace('/\D/', '', $movil);
        // Fecha de nacimiento vacía o no válida => NULL (la columna admite nulos desde 05_clientes.sql)
        $fechaNacimientoSql = preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string)$fecha_nacimiento)) && trim($fecha_nacimiento) !== '0000-00-00'
            ? "'" . $conexion->real_escape_string(trim($fecha_nacimiento)) . "'"
            : 'NULL';

        $existe = false;

        if (!empty($codigo_cliente)) {
            $sql_check = "SELECT codigo_cliente FROM clientes WHERE codigo_cliente = '" . $conexion->real_escape_string($codigo_cliente) . "'";
            $res_check = $conexion->query($sql_check);
            $existe = $res_check->num_rows > 0;
        }

        if (empty($codigo_cliente) || !$existe) {

            $sql = "INSERT INTO clientes (
                codigo_cliente,nombre,apellidos,cif,direccion,cp,poblacion,provincia,
                telefono,movil,email,fecha,bloquear_ventas,preferencia_contacto,
                fuente_captacion,fecha_nacimiento,edad
            ) VALUES (
                " . (!empty($codigo_cliente) ? "'".$conexion->real_escape_string($codigo_cliente)."'" : "NULL") . ",
                '".$conexion->real_escape_string($nombre)."',
                '".$conexion->real_escape_string($apellidos)."',
                '".$conexion->real_escape_string($cif)."',
                '".$conexion->real_escape_string($direccion)."',
                '".$conexion->real_escape_string($cp)."',
                '".$conexion->real_escape_string($poblacion)."',
                '".$conexion->real_escape_string($provincia)."',
                '".$conexion->real_escape_string($telefono)."',
                '".$conexion->real_escape_string($movil)."',
                '".$conexion->real_escape_string($email)."',
                '".$conexion->real_escape_string($fecha)."',
                '".$conexion->real_escape_string($bloquear_ventas)."',
                '".$conexion->real_escape_string($preferencia_contacto)."',
                '".$conexion->real_escape_string($fuente_captacion)."',
                $fechaNacimientoSql,
                '".$conexion->real_escape_string($edad)."'
            )";

            if ($conexion->query($sql)) {
                $response['insertados']++;
            } else {
                throw new Exception($conexion->error);
            }
        } else {

            $sql = "UPDATE clientes SET
                nombre='".$conexion->real_escape_string($nombre)."',
                apellidos='".$conexion->real_escape_string($apellidos)."',
                cif='".$conexion->real_escape_string($cif)."',
                direccion='".$conexion->real_escape_string($direccion)."',
                cp='".$conexion->real_escape_string($cp)."',
                poblacion='".$conexion->real_escape_string($poblacion)."',
                provincia='".$conexion->real_escape_string($provincia)."',
                telefono='".$conexion->real_escape_string($telefono)."',
                movil='".$conexion->real_escape_string($movil)."',
                email='".$conexion->real_escape_string($email)."',
                fecha='".$conexion->real_escape_string($fecha)."',
                bloquear_ventas='".$conexion->real_escape_string($bloquear_ventas)."',
                preferencia_contacto='".$conexion->real_escape_string($preferencia_contacto)."',
                fuente_captacion='".$conexion->real_escape_string($fuente_captacion)."',
                fecha_nacimiento=$fechaNacimientoSql,
                edad='".$conexion->real_escape_string($edad)."'
                WHERE codigo_cliente='".$conexion->real_escape_string($codigo_cliente)."'";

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