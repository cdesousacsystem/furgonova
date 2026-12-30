<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde vehiculos/body_editar_vehiculo.php. Lo rellena listarReservasFicha() (reservas/reservas.js).
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="m-0">Reservas del vehículo</h6>
    <?php if (comprobarPermiso('crear_reserva')): ?>
        <button type="button" class="btn btn-success btn-sm" onclick="modalNuevaReserva({id_vehiculo: $('#id_vehiculo').val(), fijar_vehiculo: true})">
            <i class="fa-solid fa-plus"></i>&nbsp;Nueva reserva
        </button>
    <?php endif; ?>
</div>
<div id="reservas_ficha_vehiculo"></div>
