<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?>
<?php

include "../includes/conex.php";
require_once __DIR__ . '/../includes/colores_odontograma.php';
$id_detalle = $_POST['id_detalle'];
$tabla = $_POST['tabla'];
// obtenemos las piezas ya guardadas para marcar las que correspondan
$sql = "SELECT * FROM $tabla WHERE id_presupuesto_det = $id_detalle";
$result = mysqli_query($conex, $sql);
$piezas_guardadas = [];
if (mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    for ($i = 11; $i <= 48; $i++) {
        if (isset($row[$i]) && $row[$i] == 1) {
            $piezas_guardadas[] = $i;
        }
    }
}
$tratamiento = tratamientoOdontograma($conex, $row['id_articulo'] ?? 0, $row['descripcion'] ?? '');
?>
<form enctype="multipart/form-data" id="form_odontograma">
    <input type="hidden" name="id_presupuesto_det" value="<?php echo $id_detalle; ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <?php echo leyendaOdontograma([$tratamiento]); ?>
                <div id="odontograma_container" style="width: 100%; min-height: 220px; display: flex; flex-direction: column; align-items: center; gap: 20px;">
                    <div class="fila-odontograma" style="display: flex; flex-direction: row; gap: 6px; justify-content: center;">
                        <!-- Fila superior: piezas 18 a 11 -->
                        <?php for($i=18; $i>=11; $i--):
                            $pieza_guardada = in_array($i, $piezas_guardadas) ? 'border: 2px solid ' . $tratamiento['color'] . ';' : '';
                            ?>
                        <div class="pieza-odontograma" style="width: 40px; height: 110px; display: flex; align-items: center; justify-content: center; <?php echo $pieza_guardada; ?>" onclick="guardarPiezaOdontograma(event,'<?php echo $i ?>','<?php echo $id_detalle; ?>', '<?php echo $tabla; ?>')">
                            <img src="img/piezas/<?php echo $i; ?>.png" alt="<?php echo $i; ?>" style="width: 38px; height: 100%; cursor:pointer;">
                        </div>
                        <?php endfor; ?>
                        <!-- Fila superior: piezas 21 a 28 -->
                        <?php for($i=21; $i<=28; $i++):
                        $pieza_guardada = in_array($i, $piezas_guardadas) ? 'border: 2px solid ' . $tratamiento['color'] . ';' : '';
                        ?>
                        <div class="pieza-odontograma" style="width: 40px; height: 110px; display: flex; align-items: center; justify-content: center;<?php echo $pieza_guardada; ?>" onclick="guardarPiezaOdontograma(event,'<?php echo $i ?>','<?php echo $id_detalle; ?>','<?php echo $tabla;?>')">
                            <img src="img/piezas/<?php echo $i; ?>.png" alt="<?php echo $i; ?>" style="width: 38px; height: 100%; cursor:pointer;">
                        </div>
                        <?php endfor; ?>
                    </div>
                    <div class="fila-odontograma" style="display: flex; flex-direction: row; gap: 6px; justify-content: center;">
                        <!-- Fila inferior: piezas 48 a 41 -->
                        <?php for($i=48; $i>=41; $i--):
                            $pieza_guardada = in_array($i, $piezas_guardadas) ? 'border: 2px solid ' . $tratamiento['color'] . ';' : '';
                            ?>
                        <div class="pieza-odontograma" style="width: 40px; height: 110px; display: flex; align-items: center; justify-content: center; <?php echo $pieza_guardada; ?>" onclick="guardarPiezaOdontograma(event,'<?php echo $i ?>','<?php echo $id_detalle; ?>','<?php echo $tabla;?>')">
                            <img src="img/piezas/<?php echo $i; ?>.png" alt="<?php echo $i; ?>" style="width: 38px; height: 100%; cursor:pointer;">
                        </div>
                        <?php endfor; ?>
                        <!-- Fila inferior: piezas 31 a 38 -->
                        <?php for($i=31; $i<=38; $i++):
                            $pieza_guardada = in_array($i, $piezas_guardadas) ? 'border: 2px solid ' . $tratamiento['color'] . ';' : '';
                            ?>
                        <div class="pieza-odontograma" style="width: 40px; height: 110px; display: flex; align-items: center; justify-content: center; <?php echo $pieza_guardada; ?>" onclick="guardarPiezaOdontograma(event,'<?php echo $i ?>','<?php echo $id_detalle; ?>','<?php echo $tabla;?>')">
                            <img src="img/piezas/<?php echo $i; ?>.png" alt="<?php echo $i; ?>" style="width: 38px; height: 100%; cursor:pointer;">
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
