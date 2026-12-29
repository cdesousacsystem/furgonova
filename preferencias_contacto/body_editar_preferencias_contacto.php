<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$idPreferenciaContacto = $_REQUEST["id_preferencia_contacto"];
$sql = "SELECT * FROM preferencias_contacto WHERE id = '$idPreferenciaContacto'";
$result = $conex->query($sql);
$row = $result->fetch_array();
?>
<form enctype="multipart/form-data" id="form_editar_preferencia_contacto">
    <input type="hidden" id="id_preferencia_contacto" name="id_preferencia_contacto" value="<?php echo $idPreferenciaContacto; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12">
                <label for="descripcion_e" class="form-label">Descripción:</label>
                <textarea class="form-control" id="descripcion_e" name="descripcion" rows="3"><?php echo $row['descripcion']; ?></textarea>
            </div>
        </div>
    </div>
</form>