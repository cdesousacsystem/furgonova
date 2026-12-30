<?php require_once __DIR__ . '/../includes/auth_ajax.php';
requerirPermiso('crear_tipo-vehiculo');
?>
<form id="form_crear_tipo_vehiculo" onsubmit="return false;">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="tipo_nombre" class="form-label">Nombre<span class="required">*</span>:</label>
                <input type="text" class="form-control" id="tipo_nombre" name="nombre" maxlength="100">
            </div>
            <div class="col-md-12 mb-3">
                <label for="tipo_descripcion" class="form-label">Descripción:</label>
                <textarea class="form-control" id="tipo_descripcion" name="descripcion" rows="2" maxlength="255"></textarea>
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio" class="form-label">Precio por día base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio" name="precio_dia_base">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_fianza" class="form-label">Fianza base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_fianza" name="fianza_base">
            </div>
            <div class="col-12 small text-muted">
                Se aplican a los vehículos de este tipo que no tengan tarifa o fianza propias.
            </div>
        </div>
    </div>
</form>
