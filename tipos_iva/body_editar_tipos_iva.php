<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$idTipoIva = $_REQUEST["id_iva"];
$sql = "SELECT * FROM tipos_iva WHERE id_iva = '$idTipoIva'";
$result = $conex->query($sql);
$row = $result->fetch_array();
?>
<form enctype="multipart/form-data" id="form_editar_tipo_iva">
    <input type="hidden" id="id_iva" name="id_iva" value="<?php echo $idTipoIva; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12">
                <label for="descripcion_e" class="form-label">Descripción:</label>
                <textarea class="form-control" id="descripcion_e" name="descripcion" rows="3"><?php echo $row['descripcion']; ?></textarea>
            </div>
            <div class="col-md-12 mb-3">
                <label for="valor_e" class="form-label">Valor <span class="required">* </span>:</label>
                <input type="number" class="form-control" id="valor_e" name="valor" step=0.01 min="0" value="<?php echo $row['valor'] ?>">
            </div>
        </div>
    </div>
</form>