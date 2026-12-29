<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$idPlantillaWhatsapp = $_REQUEST["id_plantilla_whatsapp"];
$sql = "SELECT * FROM plantillas_whatsapp WHERE id = '$idPlantillaWhatsapp'";
$result = $conex->query($sql);
$row = $result->fetch_array();
?>
<form enctype="multipart/form-data" id="form_editar_plantilla_whatsapp">
    <input type="hidden" id="id_plantilla_whatsapp" name="id_plantilla_whatsapp" value="<?php echo $idPlantillaWhatsapp; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12">
                <label for="nombre_e" class="form-label">Nombre:</label>
                <input type="text" class="form-control" id="nombre_e" name="nombre" value="<?php echo $row['nombre']; ?>">
            </div>
            <div class="col-md-12">
                <label for="mensaje_e" class="form-label">Mensaje:</label>
                <textarea class="form-control" id="mensaje_e" name="mensaje" rows="3"><?php echo $row['mensaje']; ?></textarea>
            </div>
        </div>
    </div>
</form>