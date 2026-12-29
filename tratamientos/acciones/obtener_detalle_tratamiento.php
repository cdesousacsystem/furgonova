<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

// Establecer la conexión con la base de datos
$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}

// Obtener el ID del articulo desde la petición
$id = $_REQUEST['id'];

// Asegurarse de que el ID esté debidamente escapado para evitar inyecciones SQL
$id = $conexion->real_escape_string($id);


    // Si 'pedido' no es igual a 'si', dejamos la consulta original
    $sql = "SELECT codigo_articulo, descripcion1, pvp1, id_articulo
            FROM articulos 
            WHERE id_articulo = '$id'";

$resultado = $conexion->query($sql);

// Preparar el array para almacenar los datos del articulo
$articulo = array();

if ($resultado->num_rows > 0) {
    // Obtener los datos del articulo
    $articulo = $resultado->fetch_assoc();
        
} else {
    // Si no se encuentra el articulo, devolver un array vacío o un mensaje de error
    $articulo['error'] = "Articulo no encontrado";
}

// Devolver los datos del articulo como JSON
header('Content-Type: application/json');
echo json_encode($articulo);

// Cerrar la conexión con la base de datos
$conexion->close();
?>