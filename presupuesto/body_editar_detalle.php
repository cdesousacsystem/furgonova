<?php require_once __DIR__ . '/../includes/auth_ajax.php';
$detalle_id = $_REQUEST['detalle_id'];
$index = $_REQUEST['index'];
//obtenemos los datos del detalle mediante su id
include_once '../includes/conex.php';
$sql = "SELECT * FROM presupuestos_det WHERE id_presupuesto_det = $detalle_id";
$result = mysqli_query($conex, $sql);
$detalle = mysqli_fetch_assoc($result);
mysqli_close($conex);


//poner el valor por defecto de la unidad
$unidades = [
    'vunidad' => 'Unidad',
    'vcaja' => 'Caja',
    'vpalet' => 'Palet'
];
?>

<form enctype="multipart/form-data" id="form_editar_detalle">
    <input type="hidden" name="detalle_id" id="detalle_id" value="<?php echo $detalle_id; ?>">
    <input type="hidden" name="index" id="index" value="<?php echo $index; ?>">
    <div class="row">
        <div class="col-md-12 mb-3">
            <label for="descripcion" class="form-label">Desc.:</label>
            <input type="text" class="form-control" id="descripcion" name="descripcion" value="<?php echo $detalle['descripcion']; ?>">
        </div>
        <div class="col-md-12 mb-3">
            <label for="unidad_venta" class="form-label">U.venta:</label>
            <select class="form-control" id="unidad_venta" name="unidad_venta">
                <?php foreach ($unidades as $key => $value): ?>
                    <option value="<?php echo $key; ?>" <?php echo ($detalle['univen'] == $key) ? 'selected' : ''; ?>>
                        <?php echo $value; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-12 mb-3">
            <label for="cantidad" class="form-label">Cant.:</label>
            <input type="number" class="form-control" id="cantidad" name="cantidad" value="<?php echo $detalle['cantidad']; ?>">
        </div>
        <div class="col-md-12 mb-3">
            <label for="coste" class="form-label">Coste:</label>
            <input type="number" step="0.01" class="form-control" id="coste" name="coste" value="<?php echo $detalle['coste']; ?>">
        </div>
        <div class="col-md-12 mb-3">
            <label for="precio" class="form-label">Precio:</label>
            <input type="number" step="0.01" class="form-control" id="precio" name="precio" value="<?php echo $detalle['precio_uni']; ?>">
        </div>
        <div class="col-md-12 mb-3">
            <label for="descuento" class="form-label">% dto.:</label>
            <input type="number" step="0.01" class="form-control" id="descuento" name="descuento" value="<?php echo $detalle['dto']; ?>">
        </div>
        <div class="col-md-12 mb-3">
            <label for="importe" class="form-label">Importe:</label>
            <input type="number" step="0.01" class="form-control" id="importe" name="importe" value="<?php echo $detalle['importe']; ?>">
        </div>
    </div>
</form>