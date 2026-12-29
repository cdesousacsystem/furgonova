<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$idMotivoCancelacion = $_REQUEST["id_motivo_cancelacion"];
$sql = "SELECT * FROM motivos_cancelacion WHERE id = '$idMotivoCancelacion'";
$result = $conex->query($sql);
$row = $result->fetch_array();
?>
<form enctype="multipart/form-data" id="form_editar_motivo_cancelacion">
    <input type="hidden" id="id_motivo_cancelacion" name="id_motivo_cancelacion" value="<?php echo $idMotivoCancelacion; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12">
                <label for="descripcion_e" class="form-label">Descripción:</label>
                <textarea class="form-control" id="descripcion_e" name="descripcion" rows="3"><?php echo $row['descripcion']; ?></textarea>
            </div>
        </div>
    </div>
</form>