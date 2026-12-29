<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
//si el usuario no es admin, solo puede ver su usuario
//capturamos el ID del usuario
$idUsuario = isset($_SESSION['login_id']) ? $_SESSION['login_id'] : null;
//vemos que permiso tiene el usuario
$sqlPermiso = "SELECT u.id_rol, rp.permiso_id FROM usuarios u 
                JOIN roles_permisos rp ON u.id_rol = rp.rol_id 
                WHERE u.id_usuario = ?";
//SI TIENE EL PERMISO CON ID 1 ES ADMINISTRADOR, SI NO LO TIENE, SOLO PUEDE VER SU USUARIO
$stmtPermiso = $conexion->prepare($sqlPermiso);
$stmtPermiso->bind_param("i", $idUsuario);
$stmtPermiso->execute();
$resultadoPermiso = $stmtPermiso->get_result();

$esAdmin = false;
if ($resultadoPermiso->num_rows > 0) {
    while ($row = $resultadoPermiso->fetch_assoc()) {
        if ($row['permiso_id'] == 1) {
            $esAdmin = true;
            break;
        }
    }
}
if (!$esAdmin) {
    $sql = "SELECT * FROM usuarios WHERE id_usuario = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
} else {
    $sql = "SELECT * FROM usuarios";
    $resultado = $conexion->query($sql);
}

$data = array();


if ($resultado->num_rows > 0) {
    while ($row2 = $resultado->fetch_assoc()) {
        $data[] = $row2;
    }
}

foreach ($data as $key => $value) {
    $data[$key]['fecha_nac'] = formatearFechaDmy($value['fecha_nac']);
    $data[$key]['n_telefonos'] = $value['telefonos'] . '-' . $value['movil'];
    if ($data[$key]['admin'] == 's') {
        $data[$key]['admin'] = 'Si';
    } else {
        $data[$key]['admin'] = 'No';
    }
}
$conexion->close();

echo json_encode(array("data" => $data));
?>