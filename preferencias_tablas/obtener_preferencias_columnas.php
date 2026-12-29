<?php require_once __DIR__ . '/../includes/auth_ajax.php';
    require_once "../includes/conex.php";
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

   $id_usuario = $_SESSION['login_id'];
   $tabla = $_GET['tabla'];

$sql = "SELECT orden_columnas, visibilidad_columnas
        FROM preferencias_datatable
        WHERE id_usuario = $id_usuario AND tabla = '$tabla'";
$res = $conex->query($sql);

if ($row = $res->fetch_assoc()) {
    $orden = $row['orden_columnas'];
    $visibilidad = $row['visibilidad_columnas'];
}else{
    $orden = "null";
    $visibilidad = "null";
}
if($orden !== "null" && $visibilidad !== "null"){
    echo json_encode([
        "success" => true,
        "orden" => $orden,
        "visibilidad" => $visibilidad
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "No se encontraron preferencias para el usuario."
    ]);
}

?>