<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = $_REQUEST["id"];
$sql = "SELECT * FROM festivos WHERE id = $id";
$resultado = mysqli_query($conexion, $sql);
$row = mysqli_fetch_array($resultado);
?>
<form enctype="multipart/form-data" id="form_editar_festivo">
    <input type="hidden" name="id" value="<?= $id; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-4">
                <label for="nombre_e" class="form-label">Nombre:</label>
                <input type="text" class="form-control" id="nombre_e" name="nombre" value="<?= $row['nombre']; ?>">
            </div>
            <div class="col-md-4">
                <label for="fecha_e" class="form-label">Fecha <span class="required">* </span>:</label>
                <input type="date" class="form-control" id="fecha_e" name="fecha" value="<?= $row['fecha']; ?>">
            </div>
            <div class="col-md-4">
                <label for="select-tipo_e" class="form-label">Tipo:</label>
                <select class="form-select" id="select-tipo_e" name="tipo">
                    <option value="nacional" <?php if ($row['tipo'] == "nacional") { echo "selected"; }?>>Nacional</option>
                    <option value="local" <?php if ($row['tipo'] == "local") { echo "selected"; }?>>Local</option>
                    <option value="autonomico" <?php if ($row['tipo'] == "autonomico") { echo "selected"; }?>>Autonómico</option>
                </select>
            </div>
        </div>
    </div>
</form>