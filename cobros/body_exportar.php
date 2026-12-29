<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><form id="form_exportar_cobros" method="POST" action="cobros/acciones/exportar_datos.php">
    <input type="hidden" id="exportar_busqueda_cobros" name="busqueda">
    <input type="hidden" id="exportar_filtro_paciente_cobros" name="filtro_paciente">
    <input type="hidden" id="exportar_filtro_estado_cobros" name="filtro_estado">
    <input type="hidden" id="exportar_filtro_forma_pago_cobros" name="filtro_forma_pago">
    <input type="hidden" id="exportar_fecha_inicio_cobros" name="fecha_inicio">
    <input type="hidden" id="exportar_fecha_fin_cobros" name="fecha_fin">

    <div class="card p-3">
        <h6>Se exportaran los cobros con los filtros actuales.</h6>
        <div class="alert alert-info mb-0">
            Campos incluidos: numero, codigo cliente, nombre cliente, valor, fecha, estado y forma de pago.
        </div>
    </div>
</form>
