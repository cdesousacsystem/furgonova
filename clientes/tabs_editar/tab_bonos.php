<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="d-flex justify-content-end mb-2">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('bonos', this)">
        <i class="fa-solid fa-rotate"></i> Actualizar
    </button>
</div>
<div class="row">
    <?php if (comprobarPermiso('crear_bono-paciente')): ?>
    <div class="col-md-5 mb-1">
        <label for="select-bono_e" class="form-label">Bono:</label>
        <select class="form-select form-select-sm" id="select-bono_e"
                data-placeholder="Seleccione bono">
        </select>
    </div>
    <div class="col-md-2 mb-1" style="margin-top: 1.6rem !important;">
        <button class="btn btn-primary btn-sm" onclick="addBono(event, '<?= $idCliente; ?>')"><i class="fa-solid fa-plus"></i>&nbsp;Añadir
            bono
        </button>
    </div>
    <?php endif; ?>
    <div class="col-md-12">
        <div style="overflow: auto;max-height: 300px;">
            <table class="table">
                <!-- ponemos el head flotante para que siga con el scrooll -->
                <thead style="position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;">
                <tr>
                    <th scope="col" style="background-color: #bdbdbdce;">Bono</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Caducidad</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Tratamiento</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Totales</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Gastadas</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Restantes</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Fecha Cobrado</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Acciones</th>
                </tr>
                </thead>
                <tbody id="div_bonos" style="border: 1px solid #afafafff;"></tbody>
            </table>
        </div>
    </div>
</div>
