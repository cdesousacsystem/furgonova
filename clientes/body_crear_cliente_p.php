<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$sqlTc = "SELECT * FROM tipos_cliente";
$resultadoTc = $conexion->query($sqlTc);
?>
<form enctype="multipart/form-data" id="form_crear_cliente">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="nombre" class="form-label">Nombre <span
                            class="required">* </span>:</label>
                <input type="text" class="form-control" id="nombre" name="nombre">
            </div>
            <div class="col-md-6 mb-3">
                <label for="apellidos" class="form-label">Apellidos:</label>
                <input type="text" class="form-control" id="apellidos" name="apellidos">
            </div>
            <div class="col-md-4 mb-3">
                <label for="cif" class="form-label">CIF:</label>
                <input type="text" class="form-control" id="cif_cliente" name="cif">
            </div>
            <div class="col-md-4 mb-3">
                <label for="tipo_cliente" class="form-label">Tipo:</label>
                <select class="form-select" id="tipo_cliente" name="tipo_cliente">
                    <option value="">SIN ASIGNAR</option>
                    <?php
                    while ($fila = $resultadoTc->fetch_assoc()) {
                        echo "<option value='" . $fila["id_tipo_cliente"] . "'>" . $fila["nombre"] . "</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4 mb-4">
                <label for="telefono" class="form-label">Teléfono:</label>
                <input type="text" class="form-control" id="telefono" name="telefono">
            </div>
        </div>
    </div>
</form>