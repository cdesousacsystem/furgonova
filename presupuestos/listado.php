<?php require_once __DIR__ . '/../includes/presupuestos_alquiler.php'; ?>
<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title m-0">Presupuestos de alquiler</h5>
            <?php if (comprobarPermiso('crear_presupuesto')): ?>
                <button class="btn btn-success" onclick="modalNuevoPresupuesto()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo presupuesto</button>
            <?php endif; ?>
        </div>
        <div class="row g-2 my-2">
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_estado_presupuesto">
                    <option value="">Todos los estados</option>
                    <?php foreach (ESTADOS_PRESUPUESTO_ALQUILER as $clave => [$texto]): ?>
                        <option value="<?= $clave ?>"><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_desde_presupuesto" title="Fecha desde"></div>
            <div class="col-md-2"><input type="date" class="form-control form-control-sm" id="filtro_hasta_presupuesto" title="Fecha hasta"></div>
            <div class="col-md-2 d-flex align-items-center">
                <div class="form-check m-0">
                    <input class="form-check-input" type="checkbox" id="filtro_sin_cliente_presupuesto">
                    <label class="form-check-label small" for="filtro_sin_cliente_presupuesto">Solo sin cliente</label>
                </div>
            </div>
        </div>
        <table id="tabla_presupuestos" class="table table-striped align-middle w-100"></table>
    </div>
</div>

<div class="modal" id="modal_nuevo_presupuesto" tabindex="-1" aria-labelledby="titulo_modal_nuevo_presupuesto" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_nuevo_presupuesto">Nuevo presupuesto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_presupuesto"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-primary" onclick="guardarPresupuesto(true)"
                                title="Guarda el presupuesto y envía el PDF al email del cliente (o al de contacto)">
                            <i class="fa-solid fa-envelope"></i>&nbsp;Guardar y enviar por email
                        </button>
                        <button type="button" class="btn btn-success" id="btn_modal_nuevo_presupuesto" onclick="guardarPresupuesto()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="modal_editar_presupuesto" tabindex="-1" aria-labelledby="titulo_modal_editar_presupuesto" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_presupuesto">Presupuesto</h5>
                <span class="ms-3" id="estado_presupuesto"></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_presupuesto"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cerrar</button>
                    <div class="d-flex gap-2" id="acciones_presupuesto"></div>
                    <button type="button" class="btn btn-success" id="btn_modal_editar_presupuesto" onclick="editarPresupuesto()"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Para abrir la reserva creada al aceptar un presupuesto (mismo modal que en Reservas).
if (comprobarPermiso('ver_reservas')) {
    include __DIR__ . '/../reservas/modal_reserva.php';
}
?>
<script>
    var ESTADOS_PRESUPUESTO = <?= json_encode(ESTADOS_PRESUPUESTO_ALQUILER, JSON_UNESCAPED_UNICODE) ?>;
    var PRESUPUESTO_CONFIG = {
        puedeCrear: <?= comprobarPermiso('crear_presupuesto') ? 'true' : 'false' ?>,
        puedeEditar: <?= comprobarPermiso('editar_presupuesto') ? 'true' : 'false' ?>,
        puedeBorrar: <?= comprobarPermiso('borrar_presupuesto') ? 'true' : 'false' ?>,
        puedeAceptar: <?= comprobarPermiso('editar_presupuesto') && comprobarPermiso('crear_reserva') ? 'true' : 'false' ?>,
        puedeVerReservas: <?= comprobarPermiso('ver_reservas') ? 'true' : 'false' ?>,
        lineasMaximas: <?= LINEAS_MAXIMAS_PRESUPUESTO ?>,
        cantidadMaximaExtra: <?= CANTIDAD_MAXIMA_EXTRA ?>,
        minutosCortesia: <?= MINUTOS_CORTESIA_RESERVA ?>
    };
    var tablaPresupuestos = $('#tabla_presupuestos');

    $(document).ready(function () {
        if (typeof RESERVA_CONFIG !== 'undefined') {
            RESERVA_CONFIG.alGuardar = () => tablaPresupuestos.DataTable().ajax.reload(null, false);
        }
        tablaPresupuestos.DataTable({
            ajax: {
                url: 'presupuestos/acciones/listar_presupuestos.php',
                data: d => $.extend(d, {
                    estado: $('#filtro_estado_presupuesto').val(),
                    desde: $('#filtro_desde_presupuesto').val(),
                    hasta: $('#filtro_hasta_presupuesto').val(),
                    sin_cliente: $('#filtro_sin_cliente_presupuesto').is(':checked') ? 1 : 0
                })
            },
            order: [[1, 'desc'], [0, 'desc']],
            columns: [
                {data: 'numero_completo', title: 'Número', render: (d, type, p) => type === 'sort' ? p.ejercicio * 100000 + parseInt(p.numero, 10) : '<b>' + preTexto(d) + '</b>'},
                {data: 'fecha', title: 'Fecha', render: (d, type) => type === 'display' ? preFecha(d) : d},
                {
                    data: 'cliente', title: 'Cliente',
                    render: (d, type, p) => type !== 'display' ? (d || '') : p.codigo_cliente ? preTexto(d)
                        : preTexto(d) + ' <span class="badge bg-warning text-dark" title="Todavía no es cliente">Sin cliente</span>' +
                          (p.contacto_telefono || p.contacto_email ? '<br><small class="text-muted">' + preTexto([p.contacto_telefono, p.contacto_email].filter(Boolean).join(' · ')) + '</small>' : '')
                },
                {
                    data: 'tipo_vehiculo', title: 'Vehículo',
                    render: (d, type, p) => (p.matricula ? '<span class="font-monospace fw-bold">' + preTexto(p.matricula) + '</span> ' : '') +
                        '<small class="text-muted">' + preTexto(d || p.vehiculo || '') + '</small>'
                },
                {
                    data: 'fecha_recogida', title: 'Alquiler',
                    render: (d, type, p) => type !== 'display' ? d : preFechaHora(d) + '<br><small class="text-muted">→ ' + preFechaHora(p.fecha_devolucion) + '</small>'
                },
                {data: 'dias', title: 'Días', className: 'text-end'},
                {data: 'total', title: 'Total', className: 'text-end', render: (d, type) => type === 'display' ? preEuros(d) : parseFloat(d)},
                {
                    data: 'estado_visible', title: 'Estado',
                    render: (d, type, p) => type !== 'display' ? d : badgeEstadoPresupuesto(d) +
                        (p.fecha_validez ? '<br><small class="text-muted">Válido hasta ' + preFecha(p.fecha_validez) + '</small>' : '')
                },
                {
                    data: 'id_reserva', title: 'Reserva', className: 'text-center',
                    render: (d, type) => !d ? '' : (type !== 'display' ? d : (PRESUPUESTO_CONFIG.puedeVerReservas
                        ? '<button class="btn btn-outline-primary btn-sm" onclick="modalEditarReserva(' + parseInt(d, 10) + ')">Nº ' + parseInt(d, 10) + '</button>'
                        : 'Nº ' + parseInt(d, 10)))
                },
                {
                    data: 'id_presupuesto', title: 'Acciones', orderable: false, searchable: false,
                    render: function (id) {
                        id = parseInt(id, 10);
                        return '<div class="d-flex gap-1">' +
                            '<button class="btn btn-warning btn-sm" onclick="modalEditarPresupuesto(' + id + ')"><i class="fa-solid fa-pen-to-square"></i> Abrir</button>' +
                            '<a class="btn btn-outline-secondary btn-sm" href="presupuestos/presupuesto_pdf.php?id_presupuesto=' + id + '" target="_blank" title="PDF"><i class="fa-solid fa-file-pdf"></i></a>' +
                            '</div>';
                    }
                }
            ],
            createdRow: (fila, p) => $(fila).on('dblclick', () => modalEditarPresupuesto(parseInt(p.id_presupuesto, 10))),
            language: {url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'}
        });
        // "Hacer presupuesto" desde el alta de una reserva en otra pantalla: se abre aquí con sus datos.
        var datosDesdeReserva = JSON.parse(sessionStorage.getItem('nuevo_presupuesto_desde_reserva') || 'null');
        sessionStorage.removeItem('nuevo_presupuesto_desde_reserva');
        if (datosDesdeReserva && PRESUPUESTO_CONFIG.puedeCrear) {
            modalNuevoPresupuesto(datosDesdeReserva);
        }
        $('#filtro_estado_presupuesto, #filtro_desde_presupuesto, #filtro_hasta_presupuesto, #filtro_sin_cliente_presupuesto').on('change', refrescarPresupuestos);
    });

    function refrescarPresupuestos() {
        tablaPresupuestos.DataTable().ajax.reload(null, false);
    }
</script>
<script src="presupuestos/presupuestos.js?v=<?= filemtime(__DIR__ . '/presupuestos.js') ?>"></script>
