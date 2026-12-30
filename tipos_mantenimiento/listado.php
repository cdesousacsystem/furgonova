<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Tipos de mantenimiento</h5>
            <?php if (comprobarPermiso('crear_tipo-mantenimiento')): ?>
                <button class="btn btn-success" onclick="modalTipoMantenimiento(0)"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo tipo</button>
            <?php endif; ?>
        </div>
        <table id="tabla_tipos_mantenimiento" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Cada (km)</th>
                <th>Cada (meses)</th>
                <th>ITV</th>
                <th>Mantenimientos</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal" id="modal_tipo_mantenimiento" tabindex="-1" aria-labelledby="titulo_tipo_mantenimiento" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_tipo_mantenimiento">Tipo de mantenimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_tipo_mantenimiento"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_guardar_tipo_mantenimiento" onclick="guardarTipoMantenimiento()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var tablaTipos = $('#tabla_tipos_mantenimiento');
    var PERMISOS_TIPO = {
        crear: <?= comprobarPermiso('crear_tipo-mantenimiento') ? 'true' : 'false' ?>,
        editar: <?= comprobarPermiso('editar_tipo-mantenimiento') ? 'true' : 'false' ?>,
        borrar: <?= comprobarPermiso('borrar_tipo-mantenimiento') ? 'true' : 'false' ?>
    };
    var sinIntervalo = '<span class="text-muted">—</span>';

    $(document).ready(function () {
        tablaTipos.DataTable({
            ajax: 'tipos_mantenimiento/acciones/listar_tipos_mantenimiento.php',
            order: [[0, 'asc']],
            columns: [
                {data: 'nombre', render: $.fn.dataTable.render.text()},
                {data: 'descripcion', render: $.fn.dataTable.render.text()},
                {data: 'intervalo_km', className: 'text-end', render: (d, type) => type === 'display' ? (d ? parseInt(d, 10).toLocaleString('es-ES') : sinIntervalo) : (d ? parseInt(d, 10) : 0)},
                {data: 'intervalo_meses', className: 'text-end', render: (d, type) => type === 'display' ? (d ? parseInt(d, 10) : sinIntervalo) : (d ? parseInt(d, 10) : 0)},
                {data: 'es_itv', className: 'text-center', render: (d, type) => type === 'display' ? (d == 1 ? '<i class="fa-solid fa-check text-success"></i>' : '') : d},
                {data: 'num_mantenimientos', className: 'text-center'},
                {
                    data: 'id_tipo_mantenimiento', orderable: false, searchable: false,
                    render: function (id) {
                        id = parseInt(id, 10);
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning" onclick="modalTipoMantenimiento(' + id + ')"><i class="fa-solid fa-pen-to-square"></i> ' + (PERMISOS_TIPO.editar ? 'Editar' : 'Ver') + '</button>' +
                            (PERMISOS_TIPO.borrar ? '<button class="btn btn-danger" onclick="borrarTipoMantenimiento(' + id + ')"><i class="fa-solid fa-trash-can"></i> Borrar</button>' : '') +
                            '</div>';
                    }
                }
            ],
            language: {url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'}
        });
    });

    function modalTipoMantenimiento(id) {
        $.ajax({
            url: 'tipos_mantenimiento/body_tipo_mantenimiento.php',
            method: 'POST',
            data: {id_tipo_mantenimiento: id},
            success: function (html) {
                $('#titulo_tipo_mantenimiento').text(id ? 'Editar tipo de mantenimiento' : 'Nuevo tipo de mantenimiento');
                $('#body_modal_tipo_mantenimiento').html(html);
                $('#btn_guardar_tipo_mantenimiento').toggle(id ? PERMISOS_TIPO.editar : PERMISOS_TIPO.crear);
                $('#modal_tipo_mantenimiento').modal('show');
                setTimeout(() => $('#tipo_nombre').trigger('focus'), 300);
            }
        });
    }

    function guardarTipoMantenimiento() {
        if ($.trim($('#tipo_nombre').val()) === '') {
            Swal.fire({title: 'El nombre es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        $.ajax({
            url: 'tipos_mantenimiento/acciones/guardar_tipo_mantenimiento.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_tipo_mantenimiento').serialize(),
            success: function (resp) {
                Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
                if (resp.success) {
                    $('#modal_tipo_mantenimiento').modal('hide');
                    tablaTipos.DataTable().ajax.reload(null, false);
                }
            },
            error: function (xhr) {
                Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo guardar.', icon: 'error'});
            }
        });
    }

    function borrarTipoMantenimiento(id) {
        Swal.fire({
            title: '¿Borrar este tipo de mantenimiento?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'No'
        }).then(function (r) {
            if (!r.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'tipos_mantenimiento/acciones/borrar_tipo_mantenimiento.php',
                method: 'POST',
                dataType: 'json',
                data: {id_tipo_mantenimiento: id},
                success: function (resp) {
                    Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error'});
                    tablaTipos.DataTable().ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo borrar.', icon: 'error'});
                }
            });
        });
    }
</script>
