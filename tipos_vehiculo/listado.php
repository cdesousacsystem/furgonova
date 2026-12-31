<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Tipos de vehículo</h5>
            <?php if (comprobarPermiso('crear_tipo-vehiculo')): ?>
                <button class="btn btn-success" onclick="modalNuevoTipoVehiculo()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo tipo</button>
            <?php endif; ?>
        </div>
        <table id="tabla_tipos_vehiculo" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Descripción</th>
                <th>Precio día base</th>
                <th>Fianza base</th>
                <th>Km incluidos</th>
                <th>Vehículos</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal" id="modal_nuevo_tipo_vehiculo" tabindex="-1" aria-labelledby="titulo_modal_nuevo_tipo_vehiculo" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_nuevo_tipo_vehiculo">Nuevo tipo de vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_tipo_vehiculo"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_nuevo_tipo_vehiculo" onclick="guardarTipoVehiculo()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="modal_editar_tipo_vehiculo" tabindex="-1" aria-labelledby="titulo_modal_editar_tipo_vehiculo" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_tipo_vehiculo">Editar tipo de vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_tipo_vehiculo"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn_modal_editar_tipo_vehiculo" onclick="editarTipoVehiculo()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var tablaTipos = $('#tabla_tipos_vehiculo');
    var PERMISOS_TIPO = {
        crear: <?= comprobarPermiso('crear_tipo-vehiculo') ? 'true' : 'false' ?>,
        editar: <?= comprobarPermiso('editar_tipo-vehiculo') ? 'true' : 'false' ?>,
        borrar: <?= comprobarPermiso('borrar_tipo-vehiculo') ? 'true' : 'false' ?>
    };

    function formatoEuros(valor) {
        return parseFloat(valor || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }

    $(document).ready(function () {
        tablaTipos.DataTable({
            ajax: 'tipos_vehiculo/acciones/listar_tipos_vehiculo.php',
            order: [[0, 'asc']],
            columns: [
                {data: 'nombre', render: $.fn.dataTable.render.text()},
                {data: 'descripcion', render: $.fn.dataTable.render.text()},
                {data: 'precio_dia_base', className: 'text-end', render: (d, type) => type === 'display' ? formatoEuros(d) : d},
                {data: 'fianza_base', className: 'text-end', render: (d, type) => type === 'display' ? formatoEuros(d) : d},
                {
                    data: 'km_dia_incluidos', className: 'text-end',
                    render: function (d, type, t) {
                        if (type !== 'display') {
                            return d === null ? Infinity : parseInt(d, 10);
                        }
                        return d === null ? '<span class="text-muted">Sin límite</span>'
                            : parseInt(d, 10).toLocaleString('es-ES') + ' km/día<br><small class="text-muted">' + formatoEuros(t.precio_km_extra) + ' por km de más</small>';
                    }
                },
                {data: 'num_vehiculos', className: 'text-center'},
                {
                    data: 'id_tipo_vehiculo', orderable: false, searchable: false,
                    render: function (id) {
                        id = parseInt(id, 10);
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning" onclick="modalEditarTipoVehiculo(' + id + ')"><i class="fa-solid fa-pen-to-square"></i> ' + (PERMISOS_TIPO.editar ? 'Editar' : 'Ver') + '</button>' +
                            (PERMISOS_TIPO.borrar ? '<button class="btn btn-danger" onclick="borrarTipoVehiculo(' + id + ')"><i class="fa-solid fa-trash-can"></i> Borrar</button>' : '') +
                            '</div>';
                    }
                }
            ],
            language: {url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'}
        });
    });

    function respuestaGuardado(resp, modal, alTerminar) {
        Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
        if (resp.success) {
            modal.modal('hide');
            tablaTipos.DataTable().ajax.reload(null, false);
            if (alTerminar) {
                alTerminar();
            }
        }
    }

    function errorGuardado(xhr) {
        Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo guardar.', icon: 'error'});
    }

    // CREAR
    function modalNuevoTipoVehiculo() {
        $.ajax({
            url: 'tipos_vehiculo/body_crear_tipo_vehiculo.php',
            method: 'POST',
            success: function (html) {
                $('#body_modal_nuevo_tipo_vehiculo').html(html);
                $('#modal_nuevo_tipo_vehiculo').modal('show');
                setTimeout(() => $('#tipo_nombre').trigger('focus'), 300);
            }
        });
    }

    function guardarTipoVehiculo() {
        if ($.trim($('#tipo_nombre').val()) === '') {
            Swal.fire({title: 'El nombre es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        $.ajax({
            url: 'tipos_vehiculo/acciones/crear_tipo_vehiculo.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_crear_tipo_vehiculo').serialize(),
            success: resp => respuestaGuardado(resp, $('#modal_nuevo_tipo_vehiculo'), () => modalEditarTipoVehiculo(resp.ultimoId)),
            error: errorGuardado
        });
    }

    // EDITAR
    function modalEditarTipoVehiculo(id) {
        $.ajax({
            url: 'tipos_vehiculo/body_editar_tipo_vehiculo.php',
            method: 'POST',
            data: {id_tipo_vehiculo: id},
            success: function (html) {
                $('#body_modal_editar_tipo_vehiculo').html(html);
                $('#btn_modal_editar_tipo_vehiculo').toggle(PERMISOS_TIPO.editar);
                $('#modal_editar_tipo_vehiculo').modal('show');
            }
        });
    }

    function editarTipoVehiculo() {
        if ($.trim($('#tipo_nombre_e').val()) === '') {
            Swal.fire({title: 'El nombre es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        $.ajax({
            url: 'tipos_vehiculo/acciones/editar_tipo_vehiculo.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_editar_tipo_vehiculo').serialize(),
            success: resp => respuestaGuardado(resp, $('#modal_editar_tipo_vehiculo')),
            error: errorGuardado
        });
    }

    // BORRAR
    function borrarTipoVehiculo(id) {
        Swal.fire({
            title: '¿Borrar este tipo de vehículo?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'No'
        }).then(function (r) {
            if (!r.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'tipos_vehiculo/acciones/borrar_tipo_vehiculo.php',
                method: 'POST',
                dataType: 'json',
                data: {id_tipo_vehiculo: id},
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
