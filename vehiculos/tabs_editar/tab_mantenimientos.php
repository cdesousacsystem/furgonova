<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde vehiculos/body_editar_vehiculo.php. Lo rellena listarMantenimientosVehiculo()
// (vehiculos/listado.php). Está dentro de form_editar_vehiculo: sin campos con name.
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="m-0">Próximos vencimientos</h6>
    <?php if (comprobarPermiso('crear_mantenimiento')): ?>
        <button type="button" class="btn btn-success btn-sm" onclick="nuevoMantenimientoVehiculo()">
            <i class="fa-solid fa-plus"></i>&nbsp;Nuevo mantenimiento
        </button>
    <?php endif; ?>
</div>
<div id="avisos_mantenimiento_vehiculo" class="mb-3"></div>

<h6>Historial</h6>
<div class="table-responsive">
    <table class="table table-sm table-striped align-middle" id="tabla_mantenimientos_vehiculo">
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Mantenimiento</th>
            <th>Estado</th>
            <th class="text-end">Km</th>
            <th>Taller</th>
            <th class="text-end">Coste</th>
            <th>Próximo</th>
            <th></th>
        </tr>
        </thead>
        <tbody></tbody>
        <tfoot></tfoot>
    </table>
</div>
