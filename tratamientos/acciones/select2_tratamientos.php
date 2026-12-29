<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?>
<?php
require_once "../../includes/conex.php";

mysqli_set_charset($conex, "utf8");

// Obtener el término de búsqueda si existe
$searchTerm = isset($_GET['q']) ? $_GET['q'] : '';
$id_especialidad = isset($_GET['id_especialidad']) ? $_GET['id_especialidad'] : '';

// Consulta para obtener los horarios
if ($searchTerm != '') {
    if ($id_especialidad != '') {
    $sql = "SELECT id_articulo, descripcion1, color FROM articulos WHERE (descripcion1 LIKE ? OR codigo_articulo LIKE ?)  AND especialidad = ?";
    $stmt = $conex->prepare($sql);
    $searchTerm = "%$searchTerm%";
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $id_especialidad);
    } else {
    $sql = "SELECT id_articulo, descripcion1, color FROM articulos WHERE (descripcion1 LIKE ? OR codigo_articulo LIKE ?)";
    $stmt = $conex->prepare($sql);
    $searchTerm = "%$searchTerm%";
    $stmt->bind_param("ss", $searchTerm, $searchTerm);
    }
} else {
    if ($id_especialidad != '') {
        
    $sql = "SELECT id_articulo, descripcion1, color FROM articulos WHERE especialidad = ?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("s", $id_especialidad);
    } else {
    $sql = "SELECT id_articulo, descripcion1, color FROM articulos";
    $stmt = $conex->prepare($sql);
    }
    
}

// Ejecutar la consulta
$stmt->execute();

// Almacenar el resultado
$stmt->store_result();

// Vincular las columnas de resultados a variables
$stmt->bind_result($id_articulo, $descripcion1, $color);

$articulos = array();

// Verificar si se encontraron resultados
if ($stmt->num_rows > 0) {
    // Obtener los datos de cada fila
    while ($stmt->fetch()) {
        $articulos[] = array("id" => $id_articulo, "text" => $descripcion1, "color" => $color);
    }
}

// Cerrar el statement y la conexión
$stmt->close();
$conex->close();

// Devolver los datos en formato JSON
echo json_encode($articulos);
?>