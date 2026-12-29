<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$sqlFp = "SELECT * FROM formas_pago";
$resultadoFp = $conexion->query($sqlFp);
?>
<form enctype="multipart/form-data" id="form_crear_cliente">
    <input type="hidden" name="contactos">
    <!-- Nav tabs -->
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-generales-tab" data-bs-toggle="tab"
                    data-bs-target="#datos-generales" type="button" role="tab" aria-controls="datos-generales"
                    aria-selected="true">GENERAL
            </button>
        </li>
    </ul>
    <!-- Tab panes -->
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active p-3" id="datos-generales" role="tabpanel"
             aria-labelledby="datos-generales-tab">
           <div class="row mb-3">
                <div class="col-md-4 mb-1">
                    <label for="nombre" class="form-label">Nombre<span
                            class="required">* </span>:</label>
                    <input type="text" class="form-control form-control-sm" id="nombre" name="nombre">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="apellidos" class="form-label">Apellidos:</label>
                    <input type="text" class="form-control form-control-sm" id="apellidos" name="apellidos">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="nif" class="form-label">NIF:</label>
                    <input type="text" class="form-control form-control-sm" id="nif" name="nif">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-tipo" class="form-label">Tipo:</label>
                    <select class="form-select form-select-sm" id="select-tipo" name="tipo_cliente" data-placeholder="Elija un tipo">
                    </select>
                </div>
                <div class="col-md-1 mb-1">
                    <label for="cp" class="form-label">CP:</label>
                    <input type="text" class="form-control form-control-sm" id="cp" name="cp">
                </div>
                <div class="col-md-3 mb-1">
                    <label for="provincia" class="form-label">Provincia:</label>
                    <input type="text" class="form-control form-control-sm" id="provincia" name="provincia">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="poblacion" class="form-label">Población:</label>
                    <input type="text" class="form-control form-control-sm" id="poblacion" name="poblacion">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="direccion" class="form-label">Dirección:</label>
                    <input type="text" class="form-control form-control-sm" id="direccion" name="direccion">
                </div>
                
                
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Teléfono:</label>
                    <input type="text" class="form-control form-control-sm" id="telefono" name="telefono">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="movil" class="form-label">Móvil:</label>
                    <input type="text" class="form-control form-control-sm" id="movil" name="movil">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="email" class="form-label">Email:</label>
                    <input type="text" class="form-control form-control-sm" id="email" name="email" value="<?php echo $row['email']; ?>">
                </div>
                <div class="col-md-2 mb-1" style=" padding-right: 2px;">
                    <label for="fecha_alta" class="form-label">Fecha alta:</label>
                    <input type="date" class="form-control form-control-sm" id="fecha_alta" name="fecha_alta"
                        value="<?php echo Date('Y-m-d'); ?>">
                </div>
                <div class="col-md-2 mb-1 mt-4">
                    <input class="form-check-input" type="checkbox" id="bloquear_ventas" name="bloquear_ventas" value="s">
                    <label class="form-check-label" for="bloquear_ventas">
                        Bloq. ventas
                    </label>
                </div>
                <div class="col-md-4 mb-1">
                    <label for="select_preferencia_contacto" class="form-label">Preferencia de contacto:</label>
                    <select class="form-select form-select-sm" id="select_preferencia_contacto" name="preferencia_contacto" data-placeholder="Seleccione una preferencia de contacto">
                    </select>
                </div>
                <div class="col-md-4 mb-1">
                    <label for="select_fuente_captacion" class="form-label">Fuente de captación:</label>
                    <select class="form-select form-select-sm" id="select_fuente_captacion" name="fuente_captacion" data-placeholder="Seleccione una fuente de captación">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento:</label>
                    <input type="date" class="form-control form-control-sm" id="fecha_nacimiento" name="fecha_nacimiento" onchange="calcularEdad(this.value, true)">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="edad" class="form-label">Edad:</label>
                    <input type="number" class="form-control form-control-sm" id="edad" name="edad" min="0" >
                </div>
                <div class="col-md-6 mb-1">
                    <label for="avisos" class="form-label">Aviso:</label>
                    <textarea class="form-control form-control-sm" id="avisos" name="avisos" rows="3"></textarea>
                </div>
                <div class="col-md-6 mb-1">
                    <label for="obs" class="form-label">Observaciones:</label>
                    <textarea class="form-control form-control-sm" id="obs" name="obs" rows="3"></textarea>
                </div>
            </div>
        </div>
        <div class="tab-pane fade p-3" id="financieros" role="tabpanel"
            aria-labelledby="financieros-tab">
            <div class="row mb-3">
                <div class="col-md-4 mb-3">
                    <label for="forma_pago" class="form-label">Forma de pago:</label>
                    <select class="form-select" id="forma_pago" name="forma_pago">
                        <option value="">SIN ASIGNAR</option>
                        <?php
                        while ($fila = $resultadoFp->fetch_assoc()) {
                            echo "<option value='" . $fila["forma_pago"] . "'>" . $fila["nombre"] . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="n_cuenta" class="form-label">Nº de cuenta:</label>
                    <div style="display: flex; gap: 5px">
                        <input type="text" class="form-control" name="banco1" size="4" maxlength="4"
                                style="width: 60px;" id="n_cuenta">
                        <input type="text" class="form-control" name="banco2" size="4" maxlength="4"
                                style="width: 60px;">
                        <input type="text" class="form-control" name="banco3" size="2" maxlength="2"
                                style="width: 45px;">
                        <input type="text" class="form-control" name="banco4" size="10" maxlength="10">
                    </div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="nom_banco" class="form-label">Banco:</label>
                    <input type="text" class="form-control" id="nom_banco" name="nom_banco">
                </div>
            </div>
        </div>
    </div>
</form>