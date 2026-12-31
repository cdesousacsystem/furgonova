<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Extras de alquiler</h5>
            <?php if (comprobarPermiso('crear_extra-alquiler')): ?>
                <button class="btn btn-success" onclick="modalNuevoExtra()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo extra</button>
            <?php endif; ?>
        </div>
        <p class="small text-muted mb-2">
            Lo que se puede añadir a una reserva: segundo conductor, seguros, accesorios... Cada reserva guarda el precio
            que tenía el extra al añadirlo, así que cambiar un precio aquí no afecta a las reservas ya hechas.
        </p>
        <table id="tabla_extras_alquiler" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Precio</th>
                <th>Cobro</th>
                <th>Estado</th>
                <th>Reservas</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal" id="modal_nuevo_extra" tabindex="-1" aria-labelledby="titulo_modal_nuevo_extra" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_nuevo_extra">Nuevo extra de alquiler</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_extra"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_nuevo_extra" onclick="guardarExtra()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="modal_editar_extra" tabindex="-1" aria-labelledby="titulo_modal_editar_extra" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_extra">Editar extra de alquiler</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_extra"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_editar_extra" onclick="editarExtra()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var tablaExtras = $('#tabla_extras_alquiler');
    var PERMISOS_EXTRA = {
        crear: <?= comprobarPermiso('crear_extra-alquiler') ? 'true' : 'false' ?>,
        editar: <?= comprobarPermiso('editar_extra-alquiler') ? 'true' : 'false' ?>,
        borrar: <?= comprobarPermiso('borrar_extra-alquiler') ? 'true' : 'false' ?>
    };

    function formatoEuros(valor) {
        return parseFloat(valor || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }

    $(document).ready(function () {
        tablaExtras.DataTable({
            ajax: 'extras_alquiler/acciones/listar_extras_alquiler.php',
            order: [[0, 'asc']],
            columns: [
                {data: 'nombre', render: $.fn.dataTable.render.text()},
                {data: 'descripcion', render: $.fn.dataTable.render.text()},
                {data: 'precio', className: 'text-end', render: (d, type) => type === 'display' ? formatoEuros(d) : parseFloat(d)},
                {data: 'modo_texto', render: $.fn.dataTable.render.text()},
                {
                    data: 'activo',
                    render: (d, type) => type !== 'display' ? d
                        : (d == 1 ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">No se ofrece</span>')
                },
                {data: 'num_reservas', className: 'text-center'},
                {
                    data: 'id_extra', orderable: false, searchable: false,
                    render: function (id) {
                        id = parseInt(id, 10);
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning" onclick="modalEditarExtra(' + id + ')"><i class="fa-solid fa-pen-to-square"></i> ' + (PERMISOS_EXTRA.editar ? 'Editar' : 'Ver') + '</button>' +
                            (PERMISOS_EXTRA.borrar ? '<button class="btn btn-danger" onclick="borrarExtra(' + id + ')"><i class="fa-solid fa-trash-can"></i> Borrar</button>' : '') +
                            '</div>';
                    }
                }
            ],
            language: {url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'}
        });
    });

    function respuestaGuardado(resp, modal) {
        Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
        if (resp.success) {
            modal.modal('hide');
            tablaExtras.DataTable().ajax.reload(null, false);
        }
    }

    function errorGuardado(xhr) {
        Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo guardar.', icon: 'error'});
    }

    // CREAR
    function modalNuevoExtra() {
        $.ajax({
            url: 'extras_alquiler/body_crear_extra_alquiler.php',
            method: 'POST',
            success: function (html) {
                $('#body_modal_nuevo_extra').html(html);
                $('#modal_nuevo_extra').modal('show');
                setTimeout(() => $('#extra_nombre').trigger('focus'), 300);
            }
        });
    }

    function guardarExtra() {
        if ($.trim($('#extra_nombre').val()) === '') {
            Swal.fire({title: 'El nombre es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        $.ajax({
            url: 'extras_alquiler/acciones/crear_extra_alquiler.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_crear_extra_alquiler').serialize(),
            success: resp => respuestaGuardado(resp, $('#modal_nuevo_extra')),
            error: errorGuardado
        });
    }

    // EDITAR
    function modalEditarExtra(id) {
        $.ajax({
            url: 'extras_alquiler/body_editar_extra_alquiler.php',
            method: 'POST',
            data: {id_extra: id},
            success: function (html) {
                $('#body_modal_editar_extra').html(html);
                $('#btn_modal_editar_extra').toggle(PERMISOS_EXTRA.editar);
                $('#modal_editar_extra').modal('show');
            }
        });
    }

    function editarExtra() {
        if ($.trim($('#extra_nombre_e').val()) === '') {
            Swal.fire({title: 'El nombre es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        $.ajax({
            url: 'extras_alquiler/acciones/editar_extra_alquiler.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_editar_extra_alquiler').serialize(),
            success: resp => respuestaGuardado(resp, $('#modal_editar_extra')),
            error: errorGuardado
        });
    }

    // BORRAR
    function borrarExtra(id) {
        Swal.fire({
            title: '¿Borrar este extra?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'No'
        }).then(function (r) {
            if (!r.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'extras_alquiler/acciones/borrar_extra_alquiler.php',
                method: 'POST',
                dataType: 'json',
                data: {id_extra: id},
                success: function (resp) {
                    Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error'});
                    tablaExtras.DataTable().ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo borrar.', icon: 'error'});
                }
            });
        });
    }
</script>
