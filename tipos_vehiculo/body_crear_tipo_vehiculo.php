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
            <div class="col-12 small text-muted mb-3">
                Se aplican a los vehículos de este tipo que no tengan tarifa o fianza propias.
            </div>
            <div class="col-12"><h6 class="border-bottom pb-1">Km y combustible</h6></div>
            <div class="col-md-6 mb-3">
                <label for="tipo_km_dia" class="form-label">Km incluidos por día:</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_km_dia" name="km_dia_incluidos" placeholder="Sin límite">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio_km" class="form-label">Precio por km de más (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio_km" name="precio_km_extra">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_deposito" class="form-label">Capacidad del depósito (litros):</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_deposito" name="deposito_litros">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio_litro" class="form-label">Precio por litro de combustible que falte (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio_litro" name="precio_litro_combustible">
            </div>
            <div class="col-12 small text-muted">
                Se copian a cada reserva al crearla, y en la reserva se pueden cambiar. Al devolver el vehículo se cobran
                los km por encima de los incluidos (km por día × días) y el combustible que falte respecto a la salida.
            </div>
        </div>
    </div>
</form>
