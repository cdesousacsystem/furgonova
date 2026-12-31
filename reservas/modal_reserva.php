<?php
// Modales de alta y de edición de reservas (con los cambios de estado), con reservas.js.
// Lo incluyen reservas/listado.php, reservas/cronograma.php y los listados de clientes y
// de vehículos (pestaña RESERVAS de la ficha); todos abren los mismos modales.
// La página define RESERVA_CONFIG.alGuardar(resp) para refrescar lo suyo.
require_once __DIR__ . '/../includes/reservas.php';
$motivosCancelacion = $conex->query("SELECT id, descripcion FROM motivos_cancelacion ORDER BY descripcion")->fetch_all(MYSQLI_ASSOC);
?>
<div class="modal" id="modal_nueva_reserva" tabindex="-1" aria-labelledby="titulo_modal_nueva_reserva" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_nueva_reserva">Nueva reserva</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_reserva"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cerrar</button>
                    <div class="d-flex gap-2">
                        <?php if (comprobarPermiso('crear_presupuesto')): ?>
                            <button type="button" class="btn btn-outline-primary" onclick="presupuestoDesdeReserva()"
                                    title="En lugar de reservar, hace un presupuesto con estos datos (no ocupa el vehículo)">
                                <i class="fa-solid fa-file-signature"></i>&nbsp;Hacer presupuesto
                            </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-success" id="btn_modal_nueva_reserva" onclick="guardarReserva()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal" id="modal_editar_reserva" tabindex="-1" aria-labelledby="titulo_modal_editar_reserva" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_reserva">Reserva</h5>
                <span class="ms-3" id="estado_reserva"></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_reserva"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cerrar</button>
                    <div class="d-flex gap-2" id="acciones_estado_reserva"></div>
                    <button type="button" class="btn btn-success" id="btn_modal_editar_reserva" onclick="editarReserva()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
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
    var MODOS_EXTRA_ALQUILER = <?= json_encode(MODOS_EXTRA_ALQUILER, JSON_UNESCAPED_UNICODE) ?>;
    var CANTIDAD_MAXIMA_EXTRA = <?= CANTIDAD_MAXIMA_EXTRA ?>;
    var RESERVA_CONFIG = {
        puedeCrear: <?= comprobarPermiso('crear_reserva') ? 'true' : 'false' ?>,
        puedeEditar: <?= comprobarPermiso('editar_reserva') ? 'true' : 'false' ?>,
        puedeBorrar: <?= comprobarPermiso('borrar_reserva') ? 'true' : 'false' ?>,
        alGuardar: function () {}
    };
</script>
<script src="reservas/reservas.js?v=<?= filemtime(__DIR__ . '/reservas.js') ?>"></script>
