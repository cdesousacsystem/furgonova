<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$idUsuario = $_REQUEST["id_usuario"];

$sqlUsuario = "SELECT * FROM usuarios WHERE id_usuario = '$idUsuario'";
$resultadoUsuario = $conexion->query($sqlUsuario);
$row = $resultadoUsuario->fetch_array();

$imagePath = "img_usu/" . $idUsuario . ".jpg";
$imageExists = file_exists($imagePath) ? true : false;

//traemos los roles de la tabla roles
$sql = "SELECT * FROM roles";
$result = mysqli_query($conex, $sql);


?>

<form enctype="multipart/form-data" id="form_editar_usuario">
    <input type="hidden" name="id_usuario" id="id_usuario" value="<?php echo $idUsuario; ?>">
    <input type="hidden" id="horario" value="<?php echo $row['id_horario']; ?>">
    <input type="hidden" id="id-especialidad" value="<?php echo $row['id_especialidad']; ?>">
    <!-- Nav tabs -->
    <ul class="nav nav-tabs" id="myTabUsuario" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-generales-tab-e" data-bs-toggle="tab"
                data-bs-target="#datos-generales-e" type="button" role="tab" aria-controls="datos-generales-e"
                aria-selected="true">GENERAL
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="documentacion-usuario-tab" data-bs-toggle="tab"
                data-bs-target="#documentacion-usuario" type="button" role="tab" aria-controls="documentacion-usuario"
                aria-selected="false">DOCUMENTACIÓN
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="liquidaciones-usuario-tab" data-bs-toggle="tab"
                data-bs-target="#liquidaciones-usuario" type="button" role="tab" aria-controls="liquidaciones-usuario"
                aria-selected="false">LIQUIDACIONES
            </button>
        </li>
    </ul>
    <!-- Tab panes -->
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active p-3" id="datos-generales-e" role="tabpanel"
            aria-labelledby="datos-generales-tab-e">
            <!-- Contenido de DATOS GENERALES -->
            <?php include 'tabs_editar/tab_datos_generales.php' ?>
        </div>
        <div class="tab-pane fade p-3" id="documentacion-usuario" role="tabpanel" aria-labelledby="documentacion-usuario-tab">
            <?php include 'tabs_editar/tab_documentacion.php' ?>
        </div>
        <div class="tab-pane fade p-3" id="liquidaciones-usuario" role="tabpanel" aria-labelledby="liquidaciones-usuario-tab">
            <?php include 'tabs_editar/tab_liquidaciones.php' ?>
        </div>
    </div>
</form>
