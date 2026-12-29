<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
//traemos las citas de la tabla citas
$idTratamiento = $_POST['id_tratamiento'];
$sql = "SELECT * FROM articulos where id_articulo='$idTratamiento'";
$result = mysqli_query($conex, $sql);
$tratamiento = mysqli_fetch_assoc($result);
?>
<form enctype="multipart/form-data" id="form_editar_tratamiento">
    <input type="hidden" name="id_tratamiento" id="id_tratamiento" value="<?php echo $tratamiento['id_articulo']; ?>">
    <input type="hidden" name="codigo_especialidad" id="codigo_especialidad" value="<?php echo $tratamiento['especialidad']; ?>">
    <!-- Nav tabs -->
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-generales-tab-e" data-bs-toggle="tab"
                    data-bs-target="#datos-generales-e" type="button" role="tab" aria-controls="datos-generales-e"
                    aria-selected="true">Tratamiento
            </button>
        </li>
    </ul>
    <!-- Tab panes -->
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active p-3" id="datos-generales-e" role="tabpanel"
            aria-labelledby="datos-generales-tab-e">
            <!-- Contenido de DATOS GENERALES -->
            <?php include "tabs_editar/tab_datos_generales.php"; ?>
            
        </div>
    </div>
</form>