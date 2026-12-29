<?php require_once __DIR__ . '/../includes/auth_ajax.php';
$diasSemana = [
    "L" => "lunes",
    "M" => "martes",
    "X" => "miercoles",
    "J" => "jueves",
    "V" => "viernes",
    "S" => "sabado",
    "D" => "domingo"
];
?>
<form enctype="multipart/form-data" id="form_crear_horario">
    <div class="card p-3">
        <div class="row mb-3">
            <div class="col-md-4">
                <h6>Nombre <span class="required">*</span> :</h6>
                <input type="text" class="form-control" id="nombre" name="nombre">
            </div>
            <div class="col-md-4">
                <h6>Horas Totales:</h6>
                <input type="number" step="0.01" class="form-control" id="total_horas" name="horas_totales" value="0"
                       readonly>
            </div>
            <div class="col-md-4">
                <h6>Días:</h6>
                <div class="btn-group" role="group">
                    <?php foreach ($diasSemana as $index => $dia): ?>
                        <a class="btn btn-icon btn-outline-primary" id="btn_<?php echo $index; ?>"
                           onclick="toggleDay('<?php echo $index; ?>', true)"><?php echo $index; ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <hr>
        <!-- Inputs de horas -->
        <div class="row">
            <div class="col-md-6">
                <h6>Primer Turno:</h6>
                <input type="time" class="form-control mb-2" id="inicio_manana" placeholder="Hora inicio">
                <input type="time" class="form-control" id="fin_manana" placeholder="Hora fin">
            </div>
            <div class="col-md-6">
                <h6>Segundo Turno (Opcional):</h6>
                <input type="time" class="form-control mb-2" id="inicio_tarde" placeholder="Hora inicio">
                <input type="time" class="form-control" id="fin_tarde" placeholder="Hora fin">
            </div>
        </div>
        <!-- Botón para asignar turnos -->
        <div class="row mt-3">
            <div class="col-md-12 text-right">
                <button type="button" class="btn btn-success" onclick="asignarTurno()">Asignar Turno</button>
            </div>
        </div>
        <hr>
        <!-- Contenedor de días -->
        <div class="row">
            <?php foreach ($diasSemana as $index => $dia): ?>
                <div id="<?php echo $index; ?>" class="col-md-12 mb-4" style="display: none;">
                    <h6><?php echo ucfirst($dia); ?></h6>
                    <div id="contenedor_turnos_<?php echo $dia; ?>_crear"></div>
                    <input type="hidden" id="horas_<?php echo $dia; ?>" name="horas_<?php echo $dia; ?>" value="0">
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</form>