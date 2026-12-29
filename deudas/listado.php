<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="card-title mb-1">Listado de Deudas de Pacientes</h5>
                <div class="text-muted small">Cada fila corresponde a un movimiento. Haz clic en ella para abrir el documento de origen.</div>
            </div>
            <button type="button" class="btn btn-success" id="btn_exportar_deudas">
                <i class="fa-solid fa-file-export"></i>&nbsp;Exportar CSV
            </button>
            <button type="button" class="btn btn-outline-primary" id="btn_actualizar_deudas">
                <i class="fa-solid fa-rotate"></i>&nbsp;Actualizar
            </button>
        </div>

        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros y ordenación</h6>
        <div class="row g-2 mb-3">
            <div class="col-md-2">
                <label for="filtro_movimiento_deudas" class="form-label mb-1">Movimiento</label>
                <select id="filtro_movimiento_deudas" class="form-select form-select-sm">
                    <option value="deuda" selected>Solo deudas</option>
                    <option value="todos">Deudas y pagos</option>
                    <option value="pago">Solo pagos</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="filtro_origen_deudas" class="form-label mb-1">Origen</label>
                <select id="filtro_origen_deudas" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <option value="Bono">Bono</option>
                    <option value="Cita">Cita</option>
                    <option value="Plan de tratamiento">Plan de tratamiento</option>
                    <option value="Cobro">Cobro</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="filtro_fecha_inicio_deudas" class="form-label mb-1">Fecha inicio</label>
                <input type="date" id="filtro_fecha_inicio_deudas" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="filtro_fecha_fin_deudas" class="form-label mb-1">Fecha fin</label>
                <input type="date" id="filtro_fecha_fin_deudas" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="orden_deudas" class="form-label mb-1">Ordenar por</label>
                <select id="orden_deudas" class="form-select form-select-sm">
                    <option value="antiguedad_desc" selected>Mayor antigüedad</option>
                    <option value="fecha_desc">Más recientes</option>
                    <option value="importe_desc">Mayor cantidad</option>
                    <option value="importe_asc">Menor cantidad</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="btn_limpiar_deudas">
                    Limpiar filtros
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table id="tabla_deudas_global" class="table table-striped table-hover align-middle w-100">
                <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Antigüedad</th>
                    <th>Paciente</th>
                    <th>Origen</th>
                    <th>Concepto</th>
                    <th>Movimiento</th>
                    <th class="text-end">Cantidad</th>
                    <th>Estado</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<style>
    #tabla_deudas_global tbody tr {
        cursor: pointer;
    }

    #tabla_deudas_global tbody tr:hover > * {
        background-color: rgba(255, 193, 7, 0.14);
    }
</style>

<script>
    (function () {
        'use strict';

        var tablaDeudasGlobal = $('#tabla_deudas_global');

        $(document).ready(function () {
            iniciarListadoDeudas();

            $('#btn_exportar_deudas').on('click', function () {
                var tabla = tablaDeudasGlobal.DataTable();
                var orden = tabla.order()[0] || [1, 'desc'];
                var parametros = {
                    exportar: 'csv',
                    movimiento: $('#filtro_movimiento_deudas').val(),
                    origen: $('#filtro_origen_deudas').val(),
                    fecha_inicio: $('#filtro_fecha_inicio_deudas').val(),
                    fecha_fin: $('#filtro_fecha_fin_deudas').val(),
                    search: {value: tabla.search()},
                    order: [{column: orden[0], dir: orden[1]}]
                };
                window.location.href = 'deudas/acciones/listar_deudas.php?' + $.param(parametros);
            });

            $('#filtro_movimiento_deudas, #filtro_origen_deudas, #filtro_fecha_inicio_deudas, #filtro_fecha_fin_deudas')
                .on('change', function () {
                    tablaDeudasGlobal.DataTable().ajax.reload();
                });

            $('#orden_deudas').on('change', function () {
                var ordenes = {
                    antiguedad_desc: [1, 'desc'],
                    fecha_desc: [0, 'desc'],
                    importe_desc: [6, 'desc'],
                    importe_asc: [6, 'asc']
                };
                tablaDeudasGlobal.DataTable().order(ordenes[this.value] || [1, 'desc']).draw();
            });

            $('#btn_actualizar_deudas').on('click', function () {
                tablaDeudasGlobal.DataTable().ajax.reload(null, false);
            });

            $('#btn_limpiar_deudas').on('click', function () {
                $('#filtro_movimiento_deudas').val('deuda');
                $('#filtro_origen_deudas, #filtro_fecha_inicio_deudas, #filtro_fecha_fin_deudas').val('');
                $('#orden_deudas').val('antiguedad_desc');
                tablaDeudasGlobal.DataTable().search('').order([1, 'desc']).draw();
            });

            tablaDeudasGlobal.find('tbody').on('click', 'tr', function () {
                var fila = tablaDeudasGlobal.DataTable().row(this).data();
                if (fila) {
                    abrirDocumentoDeudaListado(fila.tipo_documento, fila.id_documento, fila.codigo_cliente);
                }
            });
        });

        function iniciarListadoDeudas() {
            tablaDeudasGlobal.DataTable({
                processing: true,
                serverSide: true,
                searchDelay: 350,
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                order: [[1, 'desc']],
                ajax: {
                    url: 'deudas/acciones/listar_deudas.php',
                    data: function (datos) {
                        datos.movimiento = $('#filtro_movimiento_deudas').val();
                        datos.origen = $('#filtro_origen_deudas').val();
                        datos.fecha_inicio = $('#filtro_fecha_inicio_deudas').val();
                        datos.fecha_fin = $('#filtro_fecha_fin_deudas').val();
                    },
                    error: function () {
                        Swal.fire({
                            icon: 'error',
                            title: 'No se pudieron cargar las deudas',
                            text: 'Vuelve a intentarlo o revisa la conexión con la base de datos.'
                        });
                    }
                },
                columns: [
                    {data: 'fecha_formateada'},
                    {data: 'antiguedad_texto'},
                    {
                        data: 'paciente',
                        render: function (data, type, row) {
                            if (type !== 'display') {
                                return data;
                            }
                            return '<span class="fw-semibold">' + escaparHtmlDeuda(data) + '</span>' +
                                '<div class="text-muted small">Código ' + escaparHtmlDeuda(row.codigo_cliente) + '</div>';
                        }
                    },
                    {data: 'origen', render: $.fn.dataTable.render.text()},
                    {data: 'concepto', render: $.fn.dataTable.render.text()},
                    {
                        data: 'tipo_movimiento',
                        render: function (data, type) {
                            if (type !== 'display') {
                                return data;
                            }
                            return data === 'pago'
                                ? '<span class="badge text-bg-success">Pago</span>'
                                : '<span class="badge text-bg-danger">Deuda</span>';
                        }
                    },
                    {
                        data: 'importe',
                        className: 'text-end',
                        render: function (data, type, row) {
                            var importe = parseFloat(data || 0);
                            if (type !== 'display') {
                                return importe;
                            }
                            var clase = row.tipo_movimiento === 'pago' ? 'text-success' : 'text-danger';
                            return '<span class="fw-semibold ' + clase + '">' +
                                importe.toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) +
                                ' €</span>';
                        }
                    },
                    {
                        data: 'estado',
                        render: function (data, type) {
                            return type === 'display' ? escaparHtmlDeuda(data || '-') : data;
                        }
                    }
                ],
                createdRow: function (row) {
                    row.setAttribute('title', 'Abrir documento');
                },
                language: {
                    sProcessing: 'Procesando...',
                    sLengthMenu: 'Mostrar _MENU_ registros',
                    sZeroRecords: 'No se encontraron movimientos de deuda',
                    sEmptyTable: 'No hay movimientos de deuda disponibles',
                    sInfo: 'Mostrando del _START_ al _END_ de _TOTAL_ registros',
                    sInfoEmpty: 'Mostrando 0 registros',
                    sInfoFiltered: '(filtrado de _MAX_ registros)',
                    sSearch: 'Buscar:',
                    sLoadingRecords: 'Cargando...',
                    oPaginate: {
                        sFirst: 'Primero',
                        sLast: 'Último',
                        sNext: 'Siguiente',
                        sPrevious: 'Anterior'
                    },
                    oAria: {
                        sSortAscending: ': ordenar de forma ascendente',
                        sSortDescending: ': ordenar de forma descendente'
                    }
                }
            });
        }

        function escaparHtmlDeuda(valor) {
            return $('<div>').text(valor == null ? '' : String(valor)).html();
        }

        function abrirDocumentoDeudaListado(tipoDocumento, idDocumento, codigoCliente) {
            idDocumento = parseInt(idDocumento || 0, 10);
            codigoCliente = parseInt(codigoCliente || 0, 10);

            if (!idDocumento && tipoDocumento !== 'bono') {
                return;
            }

            switch (tipoDocumento) {
                case 'cobro':
                    sessionStorage.setItem('id_cobro', idDocumento);
                    window.open('inicio.php?page=cobros/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    sessionStorage.removeItem('id_cobro');
                    break;
                case 'cita':
                    sessionStorage.setItem('id_cita', idDocumento);
                    window.open('inicio.php?page=citas/listado', 'cita_' + idDocumento, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
                    sessionStorage.removeItem('id_cita');
                    break;
                case 'plan_tratamiento':
                    sessionStorage.setItem('id_plan_tratamiento', idDocumento);
                    window.open('inicio.php?page=planes_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    sessionStorage.removeItem('id_plan_tratamiento');
                    break;
                case 'bono':
                    if (!codigoCliente) {
                        return;
                    }
                    sessionStorage.setItem('id_cliente', codigoCliente);
                    sessionStorage.setItem('abrir_tab_cliente', 'bonos');
                    window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
                    sessionStorage.removeItem('id_cliente');
                    sessionStorage.removeItem('abrir_tab_cliente');
                    break;
            }
        }
    })();
</script>
