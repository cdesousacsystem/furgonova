<?php require_once __DIR__ . '/../includes/vehiculos.php'; ?>
<style>
    .resumen-flota .card { min-width: 130px; cursor: pointer; }
    .resumen-flota .card.activo { outline: 2px solid #0b3d91; }
    .resumen-flota .numero { font-size: 1.5rem; font-weight: 700; line-height: 1; }
    #tabla_vehiculos .matricula { font-family: monospace; font-weight: 700; font-size: 1rem; letter-spacing: .03em; }
</style>
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Vehículos de la flota</h5>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div id="btn_visibilidad" class="mb-0"></div>
                <button class="btn btn-primary" onclick="reorganizarTabla()" title="Reiniciar preferencias de la tabla">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
                <?php if (comprobarPermiso('crear_vehiculo')): ?>
                    <button class="btn btn-success" onclick="modalNuevoVehiculo(false)">
                        <i class="fa-solid fa-plus"></i>&nbsp;Nuevo vehículo
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 my-3 resumen-flota" id="resumen_flota">
            <div class="card border-0 bg-white shadow-sm p-2" data-filtro-estado="activos"><div class="numero" id="resumen_activos">0</div><div class="small text-muted">En la flota</div></div>
            <?php foreach (ESTADOS_VEHICULO as $clave => [$texto, $clase]): ?>
                <div class="card border-0 bg-white shadow-sm p-2" data-filtro-estado="<?= $clave ?>">
                    <div class="numero" id="resumen_<?= $clave ?>">0</div>
                    <div class="small"><span class="badge <?= $clase ?>"><?= $texto ?></span></div>
                </div>
            <?php endforeach; ?>
            <div class="card border-0 bg-white shadow-sm p-2" data-filtro-avisos="1"><div class="numero text-danger" id="resumen_avisos">0</div><div class="small text-muted">ITV o seguro por vencer</div></div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-md-2">
                <select class="form-select form-select-sm" id="filtro_estado">
                    <option value="activos">En la flota (sin bajas)</option>
                    <option value="">Todos</option>
                    <?php foreach (ESTADOS_VEHICULO as $clave => [$texto]): ?>
                        <option value="<?= $clave ?>"><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_tipo">
                    <option value="">Todos los tipos</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-center">
                <input class="form-check-input me-1" type="checkbox" id="filtro_avisos">
                <label class="form-check-label small" for="filtro_avisos">Solo con ITV o seguro vencidos o por vencer</label>
            </div>
        </div>
        <table id="tabla_vehiculos" class="table table-striped align-middle"></table>
    </div>
</div>

<!-- Modal Alta de vehículo (se abre en una ventana aparte) -->
<div class="modal" id="modal_nuevo_vehiculo" tabindex="-1" aria-labelledby="titulo_nuevo_vehiculo" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_nuevo_vehiculo">Nuevo vehículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_vehiculo"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="guardarVehiculo()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ficha de vehículo (se abre en una ventana aparte) -->
<div class="modal" id="modal_editar_vehiculo" tabindex="-1" aria-labelledby="titulo_editar_vehiculo" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_editar_vehiculo">Vehículo [<span id="titulo_vehiculo"></span>]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_vehiculo"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i class="fa-solid fa-xmark"></i>&nbsp;Cerrar</button>
                    <?php if (comprobarPermiso('editar_vehiculo')): ?>
                        <button type="button" class="btn btn-success" onclick="editarVehiculo()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar vehículo</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../mantenimientos/modal_mantenimiento.php'; ?>
<?php include __DIR__ . '/../reservas/modal_reserva.php'; ?>
<script>
    var DOCUMENTACION_FICHA = {acciones: 'vehiculos/acciones/', parametroId: 'id_vehiculo', campoId: '#id_vehiculo'};
</script>
<script src="assets/js/documentacion.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/documentacion.js'); ?>"></script>
<script>
    var table = $('#tabla_vehiculos');
    var ventanasAbiertas = [];
    var PUEDE_BORRAR_VEHICULO = <?= comprobarPermiso('borrar_vehiculo') ? 'true' : 'false' ?>;
    var ESTADOS_VEHICULO = <?= json_encode(ESTADOS_VEHICULO, JSON_UNESCAPED_UNICODE) ?>;
    var OPCIONES_VENTANA_FICHA = 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800';

    $(document).ready(function () {
        const idVehiculo = sessionStorage.getItem('id_vehiculo');
        const tabInicial = sessionStorage.getItem('abrir_tab_vehiculo');
        const nuevoVehiculo = sessionStorage.getItem('nuevo_vehiculo');
        sessionStorage.removeItem('id_vehiculo');
        sessionStorage.removeItem('abrir_tab_vehiculo');
        sessionStorage.removeItem('nuevo_vehiculo');

        iniciarTabla();
        if (idVehiculo) {
            modalEditarVehiculo(idVehiculo, true, tabInicial);
        } else if (nuevoVehiculo) {
            modalNuevoVehiculo(true);
        }

        $('#filtro_estado, #filtro_tipo, #filtro_avisos').on('change', function () {
            marcarResumenActivo();
            table.DataTable().draw();
        });
        $('#resumen_flota .card').on('click', function () {
            if ($(this).data('filtro-avisos')) {
                $('#filtro_avisos').prop('checked', !$('#filtro_avisos').is(':checked'));
            } else {
                $('#filtro_estado').val($(this).data('filtro-estado'));
            }
            $('#filtro_estado').trigger('change');
        });
    });

    /* ------------------------------------------------------------------ */
    /* LISTADO                                                             */
    /* ------------------------------------------------------------------ */
    function textoSeguro(valor) {
        return $('<div>').text(valor === null || valor === undefined ? '' : valor).html();
    }

    function formatoEuros(valor) {
        return parseFloat(valor || 0).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
    }

    function fechaDmy(fecha) {
        if (!fecha) {
            return '';
        }
        var p = fecha.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function tieneAvisos(v) {
        return ['vencido', 'proximo'].indexOf(v.itv.estado) >= 0 || ['vencido', 'proximo'].indexOf(v.seguro.estado) >= 0;
    }

    /** Celda de ITV o seguro: rojo si venció, naranja si vence pronto. */
    function celdaVencimiento(fecha, info, type) {
        if (type !== 'display') {
            return fecha || '9999-99-99';
        }
        if (info.estado === 'sin_fecha') {
            return '<span class="text-muted">—</span>';
        }
        if (info.estado === 'vencido') {
            return '<span class="badge bg-danger" title="Vencida hace ' + (-info.dias) + ' días">' + fechaDmy(fecha) + '</span>';
        }
        if (info.estado === 'proximo') {
            return '<span class="badge bg-warning text-dark" title="Vence en ' + info.dias + ' días">' + fechaDmy(fecha) + '</span>';
        }
        return fechaDmy(fecha);
    }

    // Filtros propios (estado, tipo, avisos) sobre los datos ya cargados.
    $.fn.dataTable.ext.search.push(function (settings, data, indice, v) {
        if (settings.nTable.id !== 'tabla_vehiculos') {
            return true;
        }
        var estado = $('#filtro_estado').val();
        if (estado === 'activos' && v.estado === 'baja') {
            return false;
        }
        if (estado && estado !== 'activos' && v.estado !== estado) {
            return false;
        }
        var tipo = $('#filtro_tipo').val();
        if (tipo && String(v.id_tipo_vehiculo) !== tipo) {
            return false;
        }
        return !$('#filtro_avisos').is(':checked') || tieneAvisos(v);
    });

    function actualizarResumen(vehiculos) {
        var cuenta = {activos: 0, avisos: 0, disponible: 0, alquilada: 0, taller: 0, baja: 0};
        var tipos = {};
        vehiculos.forEach(function (v) {
            cuenta[v.estado] = (cuenta[v.estado] || 0) + 1;
            if (v.estado !== 'baja') {
                cuenta.activos++;
                if (tieneAvisos(v)) {
                    cuenta.avisos++;
                }
            }
            if (v.id_tipo_vehiculo) {
                tipos[v.id_tipo_vehiculo] = v.tipo;
            }
        });
        Object.keys(cuenta).forEach(k => $('#resumen_' + k).text(cuenta[k]));

        var filtroTipo = $('#filtro_tipo');
        var seleccionado = filtroTipo.val();
        filtroTipo.find('option:not(:first)').remove();
        Object.keys(tipos).sort((a, b) => tipos[a].localeCompare(tipos[b])).forEach(function (id) {
            filtroTipo.append(new Option(tipos[id], id, false, id === seleccionado));
        });
        marcarResumenActivo();
    }

    function marcarResumenActivo() {
        $('#resumen_flota .card').removeClass('activo');
        $('#resumen_flota .card[data-filtro-estado="' + $('#filtro_estado').val() + '"]').addClass('activo');
        if ($('#filtro_avisos').is(':checked')) {
            $('#resumen_flota .card[data-filtro-avisos]').addClass('activo');
        }
    }

    function iniciarTabla() {
        table.on('xhr.dt', function (e, settings, json) {
            if (json && json.data) {
                actualizarResumen(json.data);
            }
        });
        table.DataTable({
            ajax: 'vehiculos/acciones/listar_vehiculos.php',
            colReorder: true,
            order: [[0, 'asc']],
            columns: [
                {
                    data: 'matricula', title: 'Matrícula',
                    render: (d, type) => type === 'display' ? '<span class="matricula">' + textoSeguro(d) + '</span>' : d
                },
                {
                    data: null, title: 'Vehículo',
                    render: function (d, type, v) {
                        var texto = v.marca + ' ' + v.modelo;
                        if (type !== 'display') {
                            return texto + ' ' + v.color;
                        }
                        return textoSeguro(texto) + (v.color ? '<br><small class="text-muted">' + textoSeguro(v.color) + '</small>' : '');
                    }
                },
                {data: 'tipo', title: 'Tipo', defaultContent: '', render: $.fn.dataTable.render.text()},
                {
                    data: null, title: 'Plazas', orderable: false,
                    render: function (d, type, v) {
                        return v.plazas + ' plazas' + (type === 'display' ? '<br><small class="text-muted">' + textoSeguro(v.combustible) + '</small>' : '');
                    }
                },
                {
                    data: 'km_actuales', title: 'Km', className: 'text-end',
                    render: (d, type) => type === 'display' ? parseInt(d, 10).toLocaleString('es-ES') : parseInt(d, 10)
                },
                {
                    data: 'estado', title: 'Estado',
                    render: function (d, type, v) {
                        if (type !== 'display') {
                            return v.estado_texto;
                        }
                        var estado = ESTADOS_VEHICULO[d] || [d, 'bg-light text-dark'];
                        return '<span class="badge ' + estado[1] + '">' + estado[0] + '</span>';
                    }
                },
                {data: 'fecha_itv', title: 'ITV', render: (d, type, v) => celdaVencimiento(d, v.itv, type)},
                {data: 'fecha_vto_seguro', title: 'Seguro', render: (d, type, v) => celdaVencimiento(d, v.seguro, type)},
                {
                    data: 'precio_dia_aplicado', title: 'Precio/día', className: 'text-end',
                    render: function (d, type, v) {
                        if (type !== 'display') {
                            return parseFloat(d || 0);
                        }
                        if (d === null) {
                            return '<span class="text-muted">—</span>';
                        }
                        return formatoEuros(d) + (v.precio_propio ? '' : '<br><small class="text-muted">del tipo</small>');
                    }
                },
                {
                    data: 'id_vehiculo', title: 'Acciones', orderable: false, searchable: false,
                    render: function (id) {
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning" onclick="modalEditarVehiculo(' + id + ', false)"><i class="fa-solid fa-pen-to-square"></i> Ficha</button>' +
                            '<button class="btn btn-info" title="Documentación" onclick="modalEditarVehiculo(' + id + ', false, \'documentacion\')"><i class="fa-solid fa-folder-open"></i></button>' +
                            (PUEDE_BORRAR_VEHICULO ? '<button class="btn btn-danger" onclick="borrarVehiculo(' + id + ')"><i class="fa-solid fa-trash-can"></i></button>' : '') +
                            '</div>';
                    }
                }
            ],
            createdRow: function (fila, v) {
                if (v.estado === 'baja') {
                    $(fila).addClass('text-muted');
                }
            },
            language: {
                sEmptyTable: 'No hay vehículos en la flota',
                sZeroRecords: 'Ningún vehículo coincide con los filtros',
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            },
            dom: "<'row'<'col-sm-12 col-md-10'l><'col-sm-12 col-md-2 text-end'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 text-end mt-2'p>>",
            buttons: ['colvis'],
            initComplete: function () {
                table.DataTable().buttons().container().appendTo('#btn_visibilidad');
                obtenerPreferenciasColumnas(table.DataTable());
                table.on('column-reorder.dt column-visibility.dt', function () {
                    guardarPreferenciasColumnas(table.DataTable());
                });
            }
        });

        $('#tabla_vehiculos tbody').on('dblclick', 'tr', function () {
            const v = table.DataTable().row(this).data();
            if (v) {
                modalEditarVehiculo(v.id_vehiculo, false);
            }
        });
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload(null, false);
    }

    /* ------------------------------------------------------------------ */
    /* FICHA                                                               */
    /* ------------------------------------------------------------------ */
    function avisarDesdeOpener() {
        if (typeof window.opener !== 'undefined' && window.opener !== null && typeof window.opener.refrescarTabla === 'function') {
            window.opener.refrescarTabla();
        }
    }

    function errorPeticion(xhr) {
        Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo completar la operación.', icon: 'error', confirmButtonText: 'Cerrar'});
    }

    /** Al cambiar el tipo, la tarifa y la fianza vacías muestran las del tipo. */
    function actualizarTarifaTipo() {
        var opcion = $('#vehiculo_tipo option:selected');
        var euros = valor => valor === '' || valor === undefined ? 'Sin tipo' : 'Del tipo: ' + formatoEuros(valor);
        $('#vehiculo_precio').attr('placeholder', euros(opcion.data('precio')));
        $('#vehiculo_fianza').attr('placeholder', euros(opcion.data('fianza')));
    }

    function datosObligatoriosVehiculo() {
        if (!$.trim($('#vehiculo_matricula').val()) || !$.trim($('#vehiculo_marca').val()) || !$.trim($('#vehiculo_modelo').val())) {
            Swal.fire({title: 'La matrícula, la marca y el modelo son obligatorios.', icon: 'error', confirmButtonText: 'Cerrar'});
            return false;
        }
        return true;
    }

    function modalNuevoVehiculo(ventana) {
        if (!ventana) {
            sessionStorage.setItem('nuevo_vehiculo', '1');
            window.open('inicio.php?page=vehiculos/listado', '', OPCIONES_VENTANA_FICHA);
            sessionStorage.removeItem('nuevo_vehiculo');
            return;
        }
        $.ajax({
            url: 'vehiculos/body_crear_vehiculo.php',
            method: 'POST',
            success: function (html) {
                $('#body_modal_nuevo_vehiculo').html(html);
                $('#modal_nuevo_vehiculo').modal('show');
                setTimeout(() => $('#vehiculo_matricula').trigger('focus'), 300);
            },
            error: errorPeticion
        });
    }

    function guardarVehiculo() {
        if (!datosObligatoriosVehiculo()) {
            return;
        }
        $.ajax({
            url: 'vehiculos/acciones/crear_vehiculo.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_crear_vehiculo').serialize(),
            success: function (resp) {
                if (!resp.success) {
                    Swal.fire({title: resp.mensaje, icon: 'error', confirmButtonText: 'Cerrar'});
                    return;
                }
                // El formulario de alta se vacía para no repetir ids con el de la ficha.
                $('#modal_nuevo_vehiculo').modal('hide');
                $('#body_modal_nuevo_vehiculo').empty();
                modalEditarVehiculo(resp.id_vehiculo, true, 'documentacion');
                Swal.fire({title: '¡Vehículo dado de alta!', text: 'Puede subir ya su documentación.', icon: 'success', timer: 2000, showConfirmButton: false});
                avisarDesdeOpener();
            },
            error: errorPeticion
        });
    }

    function modalEditarVehiculo(id, ventana, tabInicial) {
        if (!ventana) {
            ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
            for (let v of ventanasAbiertas) {
                try {
                    var campo = v.document.getElementById('id_vehiculo');
                    if (campo && campo.value == id) {
                        v.focus();
                        return;
                    }
                } catch (e) {
                    // la ventana todavía no ha cargado
                }
            }
            sessionStorage.setItem('id_vehiculo', id);
            if (tabInicial) {
                sessionStorage.setItem('abrir_tab_vehiculo', tabInicial);
            }
            let nueva = window.open('inicio.php?page=vehiculos/listado', '', OPCIONES_VENTANA_FICHA);
            if (nueva) {
                ventanasAbiertas.push(nueva);
            }
            sessionStorage.removeItem('id_vehiculo');
            sessionStorage.removeItem('abrir_tab_vehiculo');
            return;
        }
        $.ajax({
            url: 'vehiculos/body_editar_vehiculo.php',
            method: 'POST',
            dataType: 'json',
            data: {id_vehiculo: id},
            success: function (resp) {
                if (!resp.success) {
                    Swal.fire({title: resp.mensaje || 'No se pudo abrir el vehículo.', icon: 'error'}).then(() => window.close());
                    return;
                }
                $('#body_modal_editar_vehiculo').html(resp.htmlContent);
                $('#titulo_vehiculo').text(resp.titulo);
                document.title = resp.titulo;
                $('#modal_editar_vehiculo').modal('show');
                listarDirectorios('');
                listarMantenimientosVehiculo();
                listarReservasFicha('#reservas_ficha_vehiculo', {id_vehiculo: id});
                if (tabInicial && document.getElementById(tabInicial + '-tab')) {
                    bootstrap.Tab.getOrCreateInstance(document.getElementById(tabInicial + '-tab')).show();
                }
                if (resp.avisos && resp.avisos.length) {
                    setTimeout(function () {
                        Swal.fire({title: 'Aviso', html: resp.avisos.map(textoSeguro).join('<br>'), icon: 'warning', confirmButtonText: 'Entendido'});
                    }, 400);
                }
            },
            error: errorPeticion
        });
    }

    function editarVehiculo() {
        if (!datosObligatoriosVehiculo()) {
            return;
        }
        $.ajax({
            url: 'vehiculos/acciones/editar_vehiculo.php',
            method: 'POST',
            dataType: 'json',
            data: $('#form_editar_vehiculo').find('input, select, textarea').not('#nuevo_directorio, #nuevo_archivo').serialize(),
            success: function (resp) {
                if (resp.success) {
                    var titulo = $.trim($('#vehiculo_matricula').val().toUpperCase() + ' · ' + $('#vehiculo_marca').val() + ' ' + $('#vehiculo_modelo').val());
                    $('#titulo_vehiculo').text(titulo);
                    Swal.fire({title: '¡Vehículo guardado!', icon: 'success', timer: 1500, showConfirmButton: false});
                    avisarDesdeOpener();
                } else {
                    Swal.fire({title: resp.mensaje, icon: 'error', confirmButtonText: 'Cerrar'});
                }
            },
            error: errorPeticion
        });
    }

    function borrarVehiculo(id) {
        var v = table.DataTable().rows().data().toArray().find(fila => fila.id_vehiculo === id);
        Swal.fire({
            title: '¿Borrar el vehículo ' + (v ? v.matricula : '') + '?',
            html: 'Se borrará también su documentación.<br><small>Si el vehículo deja la flota, es mejor darlo de <b>baja</b> en su ficha: se conserva su historial. Un vehículo con mantenimientos no se puede borrar.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'No'
        }).then(function (r) {
            if (!r.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'vehiculos/acciones/borrar_vehiculo.php',
                method: 'POST',
                dataType: 'json',
                data: {id_vehiculo: id},
                success: function (resp) {
                    Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error'});
                    refrescarTabla();
                },
                error: errorPeticion
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* RESERVAS (pestaña de la ficha)                                      */
    /* ------------------------------------------------------------------ */
    RESERVA_CONFIG.alGuardar = function () {
        var id = $('#id_vehiculo').val();
        listarReservasFicha('#reservas_ficha_vehiculo', {id_vehiculo: id});
        // Entregar o devolver cambia el estado y los km del vehículo: se reflejan en DATOS
        $.getJSON('vehiculos/acciones/get_vehiculo_by_id.php', {id: id}, function (v) {
            if (v && v.id) {
                $('#vehiculo_estado').val(v.estado);
                $('#vehiculo_km').val(v.km_actuales);
            }
        });
        avisarDesdeOpener();
    };

    /* ------------------------------------------------------------------ */
    /* MANTENIMIENTOS (pestaña de la ficha)                                */
    /* ------------------------------------------------------------------ */
    MANTENIMIENTO_CONFIG.alGuardar = function (resp) {
        // Los km, el estado y la ITV que cambió el mantenimiento se reflejan en DATOS
        // (si no, al guardar el vehículo se volverían a poner los valores anteriores).
        if (resp.vehiculo && String(resp.vehiculo.id_vehiculo) === String($('#id_vehiculo').val())) {
            $('#vehiculo_km').val(resp.vehiculo.km_actuales);
            $('#vehiculo_estado').val(resp.vehiculo.estado);
            $('#vehiculo_fecha_itv').val(resp.vehiculo.fecha_itv || '');
        }
        listarMantenimientosVehiculo();
        avisarDesdeOpener();
    };

    function nuevoMantenimientoVehiculo(idTipo) {
        modalNuevoMantenimiento({id_vehiculo: $('#id_vehiculo').val(), id_tipo_mantenimiento: idTipo || 0, fijar_vehiculo: true});
    }

    function listarMantenimientosVehiculo() {
        var idVehiculo = $('#id_vehiculo').val();
        if (!idVehiculo || !document.getElementById('tabla_mantenimientos_vehiculo')) {
            return;
        }
        $.getJSON('mantenimientos/acciones/vencimientos.php', {id_vehiculo: idVehiculo}, function (resp) {
            var caja = $('#avisos_mantenimiento_vehiculo').empty();
            if (!resp.data.length) {
                caja.html('<div class="text-muted small"><i class="fa-solid fa-circle-check text-success"></i> Nada vence pronto.</div>');
                return;
            }
            resp.data.forEach(function (a) {
                var accion = '';
                if (a.id_mantenimiento) {
                    accion = '<button type="button" class="btn btn-warning btn-sm ms-2" onclick="modalEditarMantenimiento(' + parseInt(a.id_mantenimiento, 10) + ')">Abrir</button>';
                } else if (!a.programado && a.concepto !== 'Seguro' && MANTENIMIENTO_CONFIG.puedeCrear) {
                    accion = '<button type="button" class="btn btn-success btn-sm ms-2" onclick="nuevoMantenimientoVehiculo(' + (a.id_tipo_mantenimiento ? parseInt(a.id_tipo_mantenimiento, 10) : 0) + ')">Programar</button>';
                }
                caja.append('<div class="d-flex align-items-center mb-1">' + badgeAviso(a) + '&nbsp;<b>' + mantTexto(a.concepto) + '</b>&nbsp;· ' + mantTexto(a.texto) + accion + '</div>');
            });
        });
        $.getJSON('mantenimientos/acciones/listar_mantenimientos.php', {id_vehiculo: idVehiculo}, function (resp) {
            var cuerpo = $('#tabla_mantenimientos_vehiculo tbody').empty();
            var pie = $('#tabla_mantenimientos_vehiculo tfoot').empty();
            if (!resp.data.length) {
                cuerpo.html('<tr><td colspan="8" class="text-muted">Este vehículo todavía no tiene mantenimientos.</td></tr>');
                return;
            }
            var total = 0;
            resp.data.forEach(function (m) {
                total += parseFloat(m.coste || 0);
                var concepto = (m.tipo ? '<b>' + mantTexto(m.tipo) + '</b>' : '') + (m.descripcion ? (m.tipo ? '<br>' : '') + '<small>' + mantTexto(m.descripcion) + '</small>' : '');
                var fecha = mantFecha(m.fecha_inicio) + (m.fecha_fin && m.fecha_fin !== m.fecha_inicio ? '<br><small class="text-muted">al ' + mantFecha(m.fecha_fin) + '</small>' : '');
                var id = parseInt(m.id_mantenimiento, 10);
                cuerpo.append('<tr ondblclick="modalEditarMantenimiento(' + id + ')"><td>' + fecha + '</td><td>' + concepto + '</td><td>' + badgeEstadoMantenimiento(m.estado) +
                    '</td><td class="text-end">' + mantKm(m.km) + '</td><td>' + mantTexto(m.taller) + '</td><td class="text-end">' + mantEuros(m.coste) +
                    '</td><td>' + celdaProximoMantenimiento(m) + '</td><td class="text-nowrap">' +
                    '<button type="button" class="btn btn-warning btn-sm" onclick="modalEditarMantenimiento(' + id + ')"><i class="fa-solid fa-pen-to-square"></i></button> ' +
                    (MANTENIMIENTO_CONFIG.puedeBorrar ? '<button type="button" class="btn btn-danger btn-sm" onclick="borrarMantenimiento(' + id + ')"><i class="fa-solid fa-trash-can"></i></button>' : '') +
                    '</td></tr>');
            });
            pie.html('<tr><th colspan="5" class="text-end">Coste total</th><th class="text-end">' + mantEuros(total) + '</th><th colspan="2"></th></tr>');
        });
    }

    /* ------------------------------------------------------------------ */
    /* PREFERENCIAS DE COLUMNAS                                            */
    /* ------------------------------------------------------------------ */
    function obtenerPreferenciasColumnas(dataTable) {
        $.ajax({
            url: 'preferencias_tablas/obtener_preferencias_columnas.php',
            data: {tabla: 'vehiculos'},
            method: 'GET',
            dataType: 'json',
            success: function (response) {
                if (!response.success) {
                    return;
                }
                const orden = JSON.parse(response.orden);
                const visibilidad = JSON.parse(response.visibilidad);
                if (orden.length !== dataTable.columns().count()) {
                    return; // preferencias de una versión con otras columnas
                }
                dataTable.colReorder.order(orden, true);
                visibilidad.forEach((visible, index) => dataTable.column(index).visible(visible));
            }
        });
    }

    function guardarPreferenciasColumnas(dataTable) {
        try {
            const visApi = dataTable.columns().visible();
            $.ajax({
                url: 'preferencias_tablas/guardar_preferencias_columnas.php',
                method: 'POST',
                data: {
                    orden: JSON.stringify(dataTable.colReorder.order()),
                    visibilidad: JSON.stringify(typeof visApi.toArray === 'function' ? visApi.toArray() : Array.from(visApi)),
                    tabla: 'vehiculos'
                }
            });
        } catch (e) {
            console.warn('No se pudieron guardar las preferencias de columnas:', e);
        }
    }

    function reorganizarTabla() {
        $.ajax({
            url: 'preferencias_tablas/borrar_preferencias_columnas.php',
            data: {tabla: 'vehiculos'},
            method: 'POST',
            success: function () {
                window.location.reload();
            }
        });
    }
</script>
