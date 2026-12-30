<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php. Lo rellena listarReservasFicha() (reservas/reservas.js).
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="m-0">Reservas del cliente</h6>
    <?php if (comprobarPermiso('crear_reserva')): ?>
        <button type="button" class="btn btn-success btn-sm" onclick="modalNuevaReserva({codigo_cliente: $('#id_cliente').val(), fijar_cliente: true})">
            <i class="fa-solid fa-plus"></i>&nbsp;Nueva reserva
        </button>
    <?php endif; ?>
</div>
<div id="reservas_ficha_cliente"></div>
