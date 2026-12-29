<div class="d-flex justify-content-end mb-2">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('consentimientos', this)">
        <i class="fa-solid fa-rotate"></i> Actualizar
    </button>
</div>
<div class="row mb-1">
    <?php if (comprobarPermiso('crear_consentimiento-cliente')): ?>
    <div class="col-md-4 mb-1">
        <label for="select-especilidad_consentimientos_e" class="form-label">Especialidad:</label>
        <select class="form-select form-select-sm" id="select-especilidad_consentimientos_e" name="especialidad_consentimientos" onchange="cargarConsentimientos()" data-placeholder="Selecciona una especialidad">
        </select>
    </div>
    <div class="col-md-4 mb-1">
        <label for="select-consentimiento_e" class="form-label">Consentimiento:</label>
        <select class="form-select form-select-sm" id="select-consentimiento_e" name="consentimiento_consentimientos" onchange="cargarConsentimientos()" data-placeholder="Selecciona un consentimiento">
        </select>
    </div>
    <div class="col-md-3 mb-1">
        <label for="select-tecnico_consentimientos_e" class="form-label">Técnico:</label>
        <select class="form-select form-select-sm" id="select-tecnico_consentimientos_e" name="tecnico_consentimientos" onchange="cargarConsentimientos()" data-placeholder="Selecciona un técnico">
        </select>
    </div>
    <div class="col-md-1 mb-1">
        <button type="button" class="btn btn-primary btn-sm mt-4" id="btn_añadir_consentimiento_e" onclick="añadirConsentimiento(<?php echo $idCliente; ?>)"><i class="fas fa-plus"></i> </button>
    </div>
    <?php endif; ?>
</div>
<div class="row mb-1">
    <div class="col-md-12 mb-1" id="div_cargar_consentimientos_clientes">
    </div>
</div>
