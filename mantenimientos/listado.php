<?php require_once __DIR__ . '/../includes/mantenimientos.php';
$vistaInicial = ($_GET['vista'] ?? '') === 'vencimientos' ? 'vencimientos' : 'historial';
?>
<style>
    .resumen-mant .card { min-width: 140px; }
    .resumen-mant .numero { font-size: 1.4rem; font-weight: 700; line-height: 1; }
    .matricula { font-family: monospace; font-weight: 700; letter-spacing: .03em; }
</style>
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Mantenimientos de la flota</h5>
            <?php if (comprobarPermiso('crear_mantenimiento')): ?>
                <button class="btn btn-success" onclick="modalNuevoMantenimiento()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo mantenimiento</button>
            <?php endif; ?>
        </div>

        <ul class="nav nav-tabs mt-3" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $vistaInicial === 'historial' ? 'active' : '' ?>" id="historial-tab" data-bs-toggle="tab" data-bs-target="#vista_historial" type="button" role="tab">
                    <i class="fa-solid fa-list"></i>&nbsp;Historial
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $vistaInicial === 'vencimientos' ? 'active' : '' ?>" id="vencimientos-tab" data-bs-toggle="tab" data-bs-target="#vista_vencimientos" type="button" role="tab">
                    <i class="fa-solid fa-bell"></i>&nbsp;Vencimientos <span class="badge bg-danger d-none" id="contador_vencimientos">0</span>
                </button>
            </li>
        </ul>

        <div class="tab-content border border-top-0 p-3 bg-white">
            <div class="tab-pane fade <?= $vistaInicial === 'historial' ? 'show active' : '' ?>" id="vista_historial" role="tabpanel">
                <div class="d-flex flex-wrap gap-2 mb-3 resumen-mant">
                    <div class="card border-0 shadow-sm p-2"><div class="numero" id="resumen_programado">0</div><div class="small"><span class="badge bg-info text-dark">Programados</span></div></div>
                    <div class="card border-0 shadow-sm p-2"><div class="numero" id="resumen_en_curso">0</div><div class="small"><span class="badge bg-warning text-dark">En curso</span></div></div>
                    <div class="card border-0 shadow-sm p-2"><div class="numero" id="resumen_coste">0,00 €</div><div class="small text-muted">Coste de lo filtrado</div></div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-3">
                        <select class="form-select form-select-sm" id="filtro_vehiculo"><option value="">Todos los vehículos</option></select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" id="filtro_estado">
                            <option value="">Todos los estados</option>
                            <option value="pendientes">Pendientes (programados y en curso)</option>
                            <?php foreach (ESTADOS_MANTENIMIENTO as $clave => [$texto]): ?>
                                <option value="<?= $clave ?>"><?= $texto ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select form-select-sm" id="filtro_tipo"><option value="">Todos los tipos</option></select>
                    </div>
                    <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_desde" title="Desde"></div>
                    <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_hasta" title="Hasta"></div>
                </div>
                <table id="tabla_mantenimientos" class="table table-striped align-middle w-100"></table>
            </div>

            <div class="tab-pane fade <?= $vistaInicial === 'vencimientos' ? 'show active' : '' ?>" id="vista_vencimientos" role="tabpanel">
                <p class="small text-muted mb-2">
                    ITV y seguros que vencen en los próximos <?= DIAS_AVISO_VENCIMIENTO ?> días, mantenimientos periódicos a los que les faltan menos de
                    <?= number_format(KM_AVISO_MANTENIMIENTO, 0, ',', '.') ?> km o <?= DIAS_AVISO_VENCIMIENTO ?> días, y mantenimientos programados que ya deberían haber empezado.
                    No incluye los vehículos dados de baja.
                </p>
                <table id="tabla_vencimientos" class="table table-striped align-middle w-100"></table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/modal_mantenimiento.php'; ?>

<script>
    var tablaMant = $('#tabla_mantenimientos');
    var tablaVenc = $('#tabla_vencimientos');

    $(document).ready(function () {
        MANTENIMIENTO_CONFIG.alGuardar = function () {
            tablaMant.DataTable().ajax.reload(null, false);
            tablaVenc.DataTable().ajax.reload(null, false);
        };
        iniciarTablaMantenimientos();
        iniciarTablaVencimientos();
        $('#filtro_vehiculo, #filtro_estado, #filtro_tipo, #filtro_desde, #filtro_hasta').on('change', function () {
            tablaMant.DataTable().draw();
        });
        // Las tablas de una pestaña oculta se reajustan al mostrarla
        $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function () {
            $.fn.dataTable.tables({visible: true, api: true}).columns.adjust();
        });
    });

    $.fn.dataTable.ext.search.push(function (settings, data, indice, m) {
        if (settings.nTable.id !== 'tabla_mantenimientos') {
            return true;
        }
        var vehiculo = $('#filtro_vehiculo').val(), estado = $('#filtro_estado').val(), tipo = $('#filtro_tipo').val();
        var desde = $('#filtro_desde').val(), hasta = $('#filtro_hasta').val();
        if (vehiculo && String(m.id_vehiculo) !== vehiculo) {
            return false;
        }
        if (estado === 'pendientes' ? m.estado === 'realizado' : (estado && m.estado !== estado)) {
            return false;
        }
        if (tipo && String(m.id_tipo_mantenimiento || '') !== tipo) {
            return false;
        }
        var fecha = m.fecha_fin || m.fecha_inicio;
        return !(desde && fecha < desde) && !(hasta && m.fecha_inicio > hasta);
    });

    function rellenarFiltros(filas) {
        var vehiculos = {}, tipos = {};
        filas.forEach(function (m) {
            vehiculos[m.id_vehiculo] = m.matricula + ' · ' + m.vehiculo;
            if (m.id_tipo_mantenimiento) {
                tipos[m.id_tipo_mantenimiento] = m.tipo;
            }
        });
        [['#filtro_vehiculo', vehiculos, 'Todos los vehículos'], ['#filtro_tipo', tipos, 'Todos los tipos']].forEach(function (f) {
            var select = $(f[0]), actual = select.val();
            select.empty().append($('<option>').val('').text(f[2]));
            Object.keys(f[1]).sort((a, b) => f[1][a].localeCompare(f[1][b])).forEach(function (id) {
                select.append($('<option>').val(id).text(f[1][id]));
            });
            select.val(actual);
        });
    }

    function actualizarResumen() {
        var api = tablaMant.DataTable();
        var todas = api.rows().data().toArray();
        $('#resumen_programado').text(todas.filter(m => m.estado === 'programado').length);
        $('#resumen_en_curso').text(todas.filter(m => m.estado === 'en_curso').length);
        var coste = api.rows({search: 'applied'}).data().toArray().reduce((s, m) => s + parseFloat(m.coste || 0), 0);
        $('#resumen_coste').text(mantEuros(coste));
    }

    function iniciarTablaMantenimientos() {
        tablaMant.on('xhr.dt', function (e, settings, json) {
            if (json && json.data) {
                rellenarFiltros(json.data);
            }
        });
        tablaMant.on('draw.dt', actualizarResumen);
        tablaMant.DataTable({
            ajax: 'mantenimientos/acciones/listar_mantenimientos.php',
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'fecha_inicio', title: 'Fecha',
                    render: function (d, type, m) {
                        if (type !== 'display') {
                            return d;
                        }
                        return mantFecha(d) + (m.fecha_fin && m.fecha_fin !== d ? '<br><small class="text-muted">al ' + mantFecha(m.fecha_fin) + '</small>' : '');
                    }
                },
                {
                    data: 'matricula', title: 'Vehículo',
                    render: (d, type, m) => type === 'display' ? '<span class="matricula">' + mantTexto(d) + '</span><br><small class="text-muted">' + mantTexto(m.vehiculo) + '</small>' : d + ' ' + m.vehiculo
                },
                {
                    data: 'tipo', title: 'Mantenimiento', defaultContent: '',
                    render: function (d, type, m) {
                        var texto = (d || '') + (d && m.descripcion ? ' · ' : '') + (m.descripcion || '');
                        if (type !== 'display') {
                            return texto;
                        }
                        return (d ? '<b>' + mantTexto(d) + '</b>' : '') + (m.descripcion ? (d ? '<br>' : '') + '<small>' + mantTexto(m.descripcion) + '</small>' : '');
                    }
                },
                {data: 'estado', title: 'Estado', render: (d, type, m) => type === 'display' ? badgeEstadoMantenimiento(d) : m.estado_texto},
                {data: 'km', title: 'Km', className: 'text-end', render: (d, type) => type === 'display' ? mantKm(d) : (d ? parseInt(d, 10) : 0)},
                {data: 'taller', title: 'Taller', defaultContent: '', render: $.fn.dataTable.render.text()},
                {data: 'coste', title: 'Coste', className: 'text-end', render: (d, type) => type === 'display' ? mantEuros(d) : parseFloat(d || 0)},
                {data: 'proxima_fecha', title: 'Próximo', orderable: false, render: (d, type, m) => type === 'display' ? celdaProximoMantenimiento(m) : d},
                {
                    data: 'id_mantenimiento', title: 'Acciones', orderable: false, searchable: false,
                    render: function (id) {
                        id = parseInt(id, 10);
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning btn-sm" onclick="modalEditarMantenimiento(' + id + ')"><i class="fa-solid fa-pen-to-square"></i> ' + (MANTENIMIENTO_CONFIG.puedeEditar ? 'Editar' : 'Ver') + '</button>' +
                            (MANTENIMIENTO_CONFIG.puedeBorrar ? '<button class="btn btn-danger btn-sm" onclick="borrarMantenimiento(' + id + ')"><i class="fa-solid fa-trash-can"></i></button>' : '') +
                            '</div>';
                    }
                }
            ],
            language: {
                sEmptyTable: 'Todavía no hay mantenimientos',
                sZeroRecords: 'Ningún mantenimiento coincide con los filtros',
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            }
        });
        tablaMant.find('tbody').on('dblclick', 'tr', function () {
            var m = tablaMant.DataTable().row(this).data();
            if (m) {
                modalEditarMantenimiento(m.id_mantenimiento);
            }
        });
    }

    function iniciarTablaVencimientos() {
        tablaVenc.on('xhr.dt', function (e, settings, json) {
            var pendientes = json ? json.pendientes : 0;
            $('#contador_vencimientos').text(pendientes).toggleClass('d-none', !pendientes);
        });
        tablaVenc.DataTable({
            ajax: 'mantenimientos/acciones/vencimientos.php',
            ordering: false,
            columns: [
                {
                    data: 'matricula', title: 'Vehículo',
                    render: (d, type, a) => type === 'display' ? '<span class="matricula">' + mantTexto(d) + '</span><br><small class="text-muted">' + mantTexto(a.vehiculo) + '</small>' : d + ' ' + a.vehiculo
                },
                {data: 'concepto', title: 'Concepto', render: (d, type) => type === 'display' ? '<b>' + mantTexto(d) + '</b>' : d},
                {data: 'estado', title: 'Situación', render: (d, type, a) => type === 'display' ? badgeAviso(a) : d},
                {data: 'texto', title: 'Detalle', render: $.fn.dataTable.render.text()},
                {
                    data: null, title: 'Acciones', searchable: false,
                    render: function (d, type, a) {
                        if (a.id_mantenimiento) {
                            return '<button class="btn btn-warning btn-sm" onclick="modalEditarMantenimiento(' + parseInt(a.id_mantenimiento, 10) + ')"><i class="fa-solid fa-pen-to-square"></i> Abrir</button>';
                        }
                        if (a.concepto === 'Seguro') {
                            return '<small class="text-muted">Renueve la póliza en la ficha del vehículo</small>';
                        }
                        if (a.programado || !MANTENIMIENTO_CONFIG.puedeCrear) {
                            return '';
                        }
                        return '<button class="btn btn-success btn-sm" onclick="programarDesdeAviso(' + parseInt(a.id_vehiculo, 10) + ', ' + (a.id_tipo_mantenimiento ? parseInt(a.id_tipo_mantenimiento, 10) : 0) + ')"><i class="fa-solid fa-calendar-plus"></i> Programar</button>';
                    }
                }
            ],
            createdRow: function (fila, a) {
                if (a.programado) {
                    $(fila).addClass('text-muted');
                }
            },
            language: {
                sEmptyTable: 'Nada vence pronto: la flota está al día',
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            }
        });
    }

    function programarDesdeAviso(idVehiculo, idTipo) {
        modalNuevoMantenimiento({id_vehiculo: idVehiculo, id_tipo_mantenimiento: idTipo, estado: 'programado'});
    }
</script>
