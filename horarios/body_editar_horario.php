<?php require_once __DIR__ . '/../includes/auth_ajax.php';
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../includes/conex.php";
require_once "../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$diasSemana = [
    "L" => "lunes",
    "M" => "martes",
    "X" => "miercoles",
    "J" => "jueves",
    "V" => "viernes",
    "S" => "sabado",
    "D" => "domingo"
];

$id = $_REQUEST["id_horario"];
$sql = "SELECT * FROM horarios WHERE id = $id";
$resultado = mysqli_query($conexion, $sql);
$row = mysqli_fetch_array($resultado);
?>
<form enctype="multipart/form-data" id="form_editar_horario">
    <input type="hidden" name="id_horario" value="<?php echo $id; ?>">
    <div class="card p-3">
        <div class="row mb-3">
            <div class="col-md-4">
                <h6>Nombre <span class="required">*</span> :</h6>
                <input type="text" class="form-control" id="nombre_e" name="nombre" value="<?php echo $row['nombre']; ?>">
            </div>
            <div class="col-md-4">
                <h6>Horas totales:</h6>
                <input type="number" step="0.01" class="form-control" id="total_horas_e" name="horas_totales"
                       value="<?php echo $row['horas_totales']; ?>"
                       readonly>
            </div>
            <div class="col-md-4">
                <h6>Días:</h6>
                <div class="btn-group" role="group">
                    <?php foreach ($diasSemana as $index => $dia):
                        $hora = 'horas_' . $dia;

                        if ($row[$hora] > 0) {
                            $boton = 'btn-primary';
                        } else {
                            $boton = 'btn-outline-primary';
                        }

                        $id = "btn_" . $index . "_e";

                        echo "<a class='btn btn-icon $boton' id='$id' onclick='toggleDay(\"$index\", false)'>$index</a>";
                    endforeach; ?>
                </div>
            </div>
        </div>
        <hr>
        <?php foreach ($diasSemana as $index => $dia):
            $inicioM = substr($dia, 0, 2) . '_m_e';
            $finM = substr($dia, 0, 2) . '_m_s';

            $horaInicioM = substr($row[$inicioM], 0, 5);
            $horaFinM = substr($row[$finM], 0, 5);

            $hora = 'horas_' . $dia;

            if ($row[$hora] > 0) {
                $display = '';
            } else {
                $display = 'display:none';
            }

            $inicioT = substr($dia, 0, 2) . '_t_e';
            $finT = substr($dia, 0, 2) . '_t_s';

            $horaInicioT = substr($row[$inicioT], 0, 5);
            $horaFinT = substr($row[$finT], 0, 5);
            ?>
            <div id="<?php echo $index; ?>_e" class="row" style="<?php echo $display; ?>">
                <div class="col-md-12 mt-4 mb-3">
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <h6><?php echo ucfirst($dia); ?>:</h6>
                        <button type="button" class="btn btn-sm btn-icon btn-success"
                                id="btn_add_<?php echo $index; ?>_e"
                                onclick="addTurno('<?php echo $dia; ?>','<?php echo $index; ?>_e')">
                            <i class="fa fa-plus"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Primer turno:</label>
                    <div style="display: flex; gap: 5px; align-items: center;">
                        <input type="time" class="form-control" name="turno[<?php echo $dia; ?>_1][inicio]"
                               value="<?php echo $horaInicioM; ?>"
                               onchange="recalcularHorasEditar('<?php echo $dia; ?>', '<?php echo $index; ?>_e')">
                        <input type="time" class="form-control" name="turno[<?php echo $dia; ?>_1][fin]"
                               value="<?php echo $horaFinM; ?>"
                               onchange="recalcularHorasEditar('<?php echo $dia; ?>', '<?php echo $index; ?>_e')">
                        <?php if (comprobarPermiso('borrar_horario')): ?>
                            <button type="button" class="btn btn-danger"
                                    onclick="borrarTurno(this, '<?php echo $dia ?>', false)">
                                <i class="fa fa-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" id="turno_<?php echo $dia; ?>_1">
                </div>
                <?php if ($horaInicioT != '00:00') { ?>
                    <div class="col-md-6">
                        <label class="form-label">Segundo turno:</label>
                        <div style="display: flex; gap: 5px; align-items: center;">
                            <input type="time" class="form-control" name="turno[<?php echo $dia; ?>_2][inicio]"
                                   value="<?php echo $horaInicioT; ?>"
                                   onchange="recalcularHorasEditar('<?php echo $dia; ?>', '<?php echo $index; ?>_e')">
                            <input type="time" class="form-control" name="turno[<?php echo $dia; ?>_2][fin]"
                                   value="<?php echo $horaFinT; ?>"
                                   onchange="recalcularHorasEditar('<?php echo $dia; ?>', '<?php echo $index; ?>_e')">
                            <?php if (comprobarPermiso('borrar_horario')): ?>
                                <button type="button" class="btn btn-danger"
                                        onclick="borrarTurno(this, '<?php echo $dia ?>', false)">
                                    <i class="fa fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <input type="hidden" id="turno_<?php echo $dia; ?>_2">
                    </div>
                <?php } ?>
            </div>
            <input type="hidden" id="horas_<?php echo $dia; ?>_e" name="horas_<?php echo $dia; ?>"
                   value="<?php echo $row['horas_' . $dia]; ?>">
        <?php endforeach; ?>
    </div>
</form>