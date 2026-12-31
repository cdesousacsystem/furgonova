<?php require_once __DIR__ . '/../includes/reservas.php'; ?>
<style>
    .resumen-reservas .card { min-width: 150px; cursor: pointer; }
    .resumen-reservas .card.activo { outline: 2px solid #0b3d91; }
    .resumen-reservas .numero { font-size: 1.4rem; font-weight: 700; line-height: 1; }
    .matricula { font-family: monospace; font-weight: 700; letter-spacing: .03em; }
</style>
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Reservas</h5>
            <div class="d-flex gap-2">
                <?php if (comprobarPermiso('ver_submenu_reservas_cronograma')): ?>
                    <a class="btn btn-outline-primary" href="inicio.php?page=reservas/cronograma"><i class="fa-solid fa-chart-gantt"></i>&nbsp;Cronograma</a>
                <?php endif; ?>
                <?php if (comprobarPermiso('crear_reserva')): ?>
                    <button class="btn btn-success" onclick="modalNuevaReserva()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva reserva</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 my-3 resumen-reservas" id="resumen_reservas">
            <div class="card border-0 shadow-sm p-2" data-filtro="recogidas_hoy"><div class="numero" id="resumen_recogidas_hoy">0</div><div class="small text-muted">Recogidas hoy</div></div>
            <div class="card border-0 shadow-sm p-2" data-filtro="devoluciones_hoy"><div class="numero" id="resumen_devoluciones_hoy">0</div><div class="small text-muted">Devoluciones hoy</div></div>
            <div class="card border-0 shadow-sm p-2" data-filtro="entregada"><div class="numero" id="resumen_entregada">0</div><div class="small"><span class="badge bg-success">Vehículos fuera</span></div></div>
            <div class="card border-0 shadow-sm p-2" data-filtro="pendiente"><div class="numero" id="resumen_pendiente">0</div><div class="small"><span class="badge bg-warning text-dark">Por confirmar</span></div></div>
            <div class="card border-0 shadow-sm p-2" data-filtro="retrasos"><div class="numero text-danger" id="resumen_retrasos">0</div><div class="small text-muted">Con retraso</div></div>
        </div>

        <div class="row g-2 mb-2">
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_estado">
                    <option value="activas">En vigor (pendientes, confirmadas y entregadas)</option>
                    <option value="">Todas</option>
                    <?php foreach (ESTADOS_RESERVA as $clave => [$texto]): ?>
                        <option value="<?= $clave ?>"><?= $texto ?></option>
                    <?php endforeach; ?>
                    <option value="recogidas_hoy">Recogidas hoy</option>
                    <option value="devoluciones_hoy">Devoluciones hoy</option>
                    <option value="retrasos">Con retraso</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_vehiculo"><option value="">Todos los vehículos</option></select>
            </div>
            <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_desde" title="Desde"></div>
            <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_hasta" title="Hasta"></div>
        </div>
        <table id="tabla_reservas" class="table table-striped align-middle w-100"></table>
    </div>
</div>

<?php include __DIR__ . '/modal_reserva.php'; ?>

<script>
    var tablaReservas = $('#tabla_reservas');
    var hoyIso = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().substring(0, 10);

    $(document).ready(function () {
        RESERVA_CONFIG.alGuardar = () => tablaReservas.DataTable().ajax.reload(null, false);
        iniciarTablaReservas();
        $('#filtro_estado, #filtro_vehiculo, #filtro_desde, #filtro_hasta').on('change', function () {
            marcarResumen();
            tablaReservas.DataTable().draw();
        });
        $('#resumen_reservas .card').on('click', function () {
            var filtro = $(this).data('filtro');
            $('#filtro_estado').val($('#filtro_estado').val() === filtro ? 'activas' : filtro).trigger('change');
        });
        var abrir = new URLSearchParams(location.search).get('reserva');
        if (abrir) {
            modalEditarReserva(parseInt(abrir, 10));
        }
    });

    function filtroEstadoReserva(r, filtro) {
        switch (filtro) {
            case '': return true;
            case 'activas': return ['pendiente', 'confirmada', 'entregada'].indexOf(r.estado) !== -1;
            case 'recogidas_hoy': return ['pendiente', 'confirmada'].indexOf(r.estado) !== -1 && r.fecha_recogida.substring(0, 10) === hoyIso;
            case 'devoluciones_hoy': return r.estado === 'entregada' && r.fecha_devolucion.substring(0, 10) === hoyIso;
            case 'retrasos': return !!r.retraso;
            default: return r.estado === filtro;
        }
    }

    $.fn.dataTable.ext.search.push(function (settings, data, indice, r) {
        if (settings.nTable.id !== 'tabla_reservas') {
            return true;
        }
        if (!filtroEstadoReserva(r, $('#filtro_estado').val())) {
            return false;
        }
        var vehiculo = $('#filtro_vehiculo').val(), desde = $('#filtro_desde').val(), hasta = $('#filtro_hasta').val();
        if (vehiculo && String(r.id_vehiculo) !== vehiculo) {
            return false;
        }
        // Rango: reservas que se solapan con [desde, hasta]
        return !(desde && r.fecha_devolucion.substring(0, 10) < desde) && !(hasta && r.fecha_recogida.substring(0, 10) > hasta);
    });

    function marcarResumen() {
        var filtro = $('#filtro_estado').val();
        $('#resumen_reservas .card').each(function () {
            $(this).toggleClass('activo', $(this).data('filtro') === filtro);
        });
    }

    function actualizarResumenReservas(filas) {
        ['recogidas_hoy', 'devoluciones_hoy', 'entregada', 'pendiente', 'retrasos'].forEach(function (f) {
            $('#resumen_' + f).text(filas.filter(r => filtroEstadoReserva(r, f)).length);
        });
        var vehiculos = {};
        filas.forEach(r => vehiculos[r.id_vehiculo] = r.matricula + ' · ' + r.vehiculo);
        var select = $('#filtro_vehiculo'), actual = select.val();
        select.find('option:not(:first)').remove();
        Object.keys(vehiculos).sort((a, b) => vehiculos[a].localeCompare(vehiculos[b])).forEach(id => select.append($('<option>').val(id).text(vehiculos[id])));
        select.val(actual);
    }

    function accionRapidaReserva(r) {
        if (!RESERVA_CONFIG.puedeEditar) {
            return '';
        }
        var info = "{km_vehiculo: " + (parseInt(r.km_actuales, 10) || 0) + ", km_salida: " + (parseInt(r.km_salida, 10) || 0) + "}";
        var id = parseInt(r.id_reserva, 10);
        var acciones = {
            pendiente: ['btn-primary', 'fa-check', 'Confirmar', 'confirmada'],
            confirmada: ['btn-success', 'fa-key', 'Entregar', 'entregada'],
            entregada: ['btn-dark', 'fa-flag-checkered', 'Devolución', 'devuelta']
        }[r.estado];
        return acciones ? '<button class="btn btn-sm ' + acciones[0] + '" onclick="cambiarEstadoReserva(' + id + ', \'' + acciones[3] + '\', ' + info + ')"><i class="fa-solid ' + acciones[1] + '"></i> ' + acciones[2] + '</button>' : '';
    }

    function iniciarTablaReservas() {
        tablaReservas.on('xhr.dt', function (e, settings, json) {
            if (json && json.data) {
                actualizarResumenReservas(json.data);
            }
        });
        tablaReservas.DataTable({
            ajax: 'reservas/acciones/listar_reservas.php',
            order: [[1, 'asc']],
            columns: [
                {data: 'id_reserva', title: 'Nº', className: 'text-end'},
                {
                    data: 'fecha_recogida', title: 'Recogida',
                    render: (d, type, r) => type === 'display' ? resFechaHora(d) + (r.lugar_recogida ? '<br><small class="text-muted">' + resTexto(r.lugar_recogida) + '</small>' : '') : d
                },
                {
                    data: 'fecha_devolucion', title: 'Devolución',
                    render: (d, type, r) => type === 'display' ? resFechaHora(d) + (r.lugar_devolucion ? '<br><small class="text-muted">' + resTexto(r.lugar_devolucion) + '</small>' : '') : d
                },
                {
                    data: 'matricula', title: 'Vehículo',
                    render: (d, type, r) => type === 'display' ? '<span class="matricula">' + resTexto(d) + '</span><br><small class="text-muted">' + resTexto(r.vehiculo) + '</small>' : d + ' ' + r.vehiculo
                },
                {
                    data: 'cliente', title: 'Cliente',
                    render: function (d, type, r) {
                        if (type !== 'display') {
                            return d + ' ' + (r.conductor || '') + ' ' + (r.movil || '') + ' ' + (r.telefono || '');
                        }
                        return resTexto(d) + '<br><small class="text-muted">' + (r.conductor ? '<i class="fa-solid fa-id-card"></i> ' + resTexto(r.conductor) : '<span class="text-warning">Sin conductor</span>') +
                            (r.movil || r.telefono ? ' · ' + resTexto(r.movil || r.telefono) : '') + '</small>';
                    }
                },
                {
                    data: 'estado', title: 'Estado',
                    render: function (d, type, r) {
                        if (type !== 'display') {
                            return r.estado_texto;
                        }
                        var extra = r.retraso === 'devolucion' ? '<br><span class="badge bg-danger">Sin devolver</span>'
                            : (r.retraso === 'recogida' ? '<br><span class="badge bg-danger">Sin recoger</span>' : '');
                        return badgeEstadoReserva(d) + extra + (r.motivo_cancelacion ? '<br><small class="text-muted">' + resTexto(r.motivo_cancelacion) + '</small>' : '');
                    }
                },
                {data: 'dias', title: 'Días', className: 'text-end'},
                {data: 'total_reserva', title: 'Total', className: 'text-end', render: (d, type) => type === 'display' ? resEuros(d) : parseFloat(d)},
                {
                    data: 'id_reserva', title: 'Acciones', orderable: false, searchable: false,
                    render: function (id, type, r) {
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning btn-sm" onclick="modalEditarReserva(' + parseInt(id, 10) + ')"><i class="fa-solid fa-pen-to-square"></i> Abrir</button>' +
                            accionRapidaReserva(r) + '</div>';
                    }
                }
            ],
            createdRow: function (fila, r) {
                if (r.estado === 'cancelada' || r.estado === 'devuelta') {
                    $(fila).addClass('text-muted');
                }
            },
            language: {
                sEmptyTable: 'Todavía no hay reservas',
                sZeroRecords: 'Ninguna reserva coincide con los filtros',
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            }
        });
        tablaReservas.find('tbody').on('dblclick', 'tr', function () {
            var r = tablaReservas.DataTable().row(this).data();
            if (r) {
                modalEditarReserva(r.id_reserva);
            }
        });
    }
</script>
