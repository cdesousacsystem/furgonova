<?php
// Modal de alta / edición de reservas y cambios de estado. Lo incluyen reservas/listado.php,
// reservas/cronograma.php y las fichas de cliente y de vehículo, junto con assets/js/reservas.js.
// La página define RESERVA_CONFIG.alGuardar(resp) para refrescar lo suyo.
require_once __DIR__ . '/../includes/reservas.php';
$motivosCancelacion = $conex->query("SELECT id, descripcion FROM motivos_cancelacion ORDER BY descripcion")->fetch_all(MYSQLI_ASSOC);
?>
<div class="modal" id="modal_reserva" tabindex="-1" aria-labelledby="titulo_reserva" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_reserva">Reserva</h5>
                <span class="ms-3" id="estado_reserva"></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_reserva"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cerrar</button>
                    <div class="d-flex gap-2" id="acciones_estado_reserva"></div>
                    <button type="button" class="btn btn-success" id="btn_guardar_reserva" onclick="guardarReserva()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var ESTADOS_RESERVA = <?= json_encode(ESTADOS_RESERVA, JSON_UNESCAPED_UNICODE) ?>;
    var NIVELES_COMBUSTIBLE = <?= json_encode(NIVELES_COMBUSTIBLE, JSON_UNESCAPED_UNICODE) ?>;
    var MOTIVOS_CANCELACION = <?= json_encode($motivosCancelacion, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    var MINUTOS_CORTESIA_RESERVA = <?= MINUTOS_CORTESIA_RESERVA ?>;
    var RESERVA_CONFIG = {
        puedeCrear: <?= comprobarPermiso('crear_reserva') ? 'true' : 'false' ?>,
        puedeEditar: <?= comprobarPermiso('editar_reserva') ? 'true' : 'false' ?>,
        puedeBorrar: <?= comprobarPermiso('borrar_reserva') ? 'true' : 'false' ?>,
        alGuardar: function () {}
    };
</script>
<script src="assets/js/reservas.js?v=<?= filemtime(__DIR__ . '/../assets/js/reservas.js') ?>"></script>
