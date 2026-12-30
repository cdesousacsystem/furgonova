<?php
// Modales de alta y de edición de mantenimientos, con mantenimientos.js. Lo incluyen
// mantenimientos/listado.php y vehiculos/listado.php (pestaña MANTENIMIENTOS de la
// ficha); los dos abren los mismos modales. La página define MANTENIMIENTO_CONFIG.alGuardar(resp).
require_once __DIR__ . '/../includes/mantenimientos.php';
?>
<div class="modal" id="modal_nuevo_mantenimiento" tabindex="-1" aria-labelledby="titulo_modal_nuevo_mantenimiento" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_nuevo_mantenimiento">Nuevo mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_mantenimiento"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_nuevo_mantenimiento" onclick="guardarMantenimiento()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal" id="modal_editar_mantenimiento" tabindex="-1" aria-labelledby="titulo_modal_editar_mantenimiento" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_mantenimiento">Mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_mantenimiento"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_editar_mantenimiento" onclick="editarMantenimiento()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var ESTADOS_MANTENIMIENTO = <?= json_encode(ESTADOS_MANTENIMIENTO, JSON_UNESCAPED_UNICODE) ?>;
    var MANTENIMIENTO_CONFIG = {
        puedeCrear: <?= comprobarPermiso('crear_mantenimiento') ? 'true' : 'false' ?>,
        puedeEditar: <?= comprobarPermiso('editar_mantenimiento') ? 'true' : 'false' ?>,
        puedeBorrar: <?= comprobarPermiso('borrar_mantenimiento') ? 'true' : 'false' ?>,
        alGuardar: function () {}
    };
</script>
<script src="mantenimientos/mantenimientos.js?v=<?= filemtime(__DIR__ . '/mantenimientos.js') ?>"></script>
