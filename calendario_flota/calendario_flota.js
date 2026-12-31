/*
 * Calendario de la flota (calendario_flota/listado.php), con FullCalendar.
 * Endpoint: calendario_flota/acciones/eventos_flota.php. Usa los modales de
 * mantenimientos (mantenimientos.js) y de reservas (reservas.js) que incluye la página.
 * No se arrastra nada: las reservas se mueven en el Cronograma.
 */
var calendarioFlota = null;

function refrescarCalendarioFlota() {
    if (calendarioFlota) {
        calendarioFlota.refetchEvents();
    }
}

$(function () {
    $('#filtro_vehiculo_flota').select2({
        theme: 'bootstrap-5', width: '100%', placeholder: 'Todos los vehículos', allowClear: true,
        ajax: {url: 'vehiculos/acciones/select2_vehiculos.php', dataType: 'json', delay: 250, data: p => ({q: p.term || ''}), processResults: d => ({results: d})}
    }).on('change', refrescarCalendarioFlota);

    if (typeof MANTENIMIENTO_CONFIG !== 'undefined') {
        MANTENIMIENTO_CONFIG.alGuardar = refrescarCalendarioFlota;
    }
    if (typeof RESERVA_CONFIG !== 'undefined') {
        RESERVA_CONFIG.alGuardar = refrescarCalendarioFlota;
    }

    calendarioFlota = new FullCalendar.Calendar(document.getElementById('calendario_flota'), {
        locale: 'es',
        firstDay: 1,
        height: 'auto',
        initialView: 'timeGridWeek',
        slotMinTime: '09:00:00',   // franja visible en Semana: de 9:00 a 20:00
        slotMaxTime: '20:00:00',
        headerToolbar: {left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth'},
        buttonText: {today: 'Hoy', month: 'Mes', week: 'Semana', list: 'Lista'},
        navLinks: true,
        dayMaxEvents: 5,
        editable: false,
        eventTimeFormat: {hour: '2-digit', minute: '2-digit', hour12: false},
        eventSources: [{
            url: 'calendario_flota/acciones/eventos_flota.php',
            extraParams: () => ({
                id_vehiculo: $('#filtro_vehiculo_flota').val() || 0,
                tipos: $('.filtro-capa-flota:checked').map((i, e) => e.value).get().join(',') || 'ninguno'
            }),
            failure: () => Swal.fire({title: 'No se pudo cargar el calendario de la flota.', icon: 'error', confirmButtonText: 'Cerrar'})
        }],
        eventDidMount: function (info) {
            info.el.title = info.event.title + (info.event.extendedProps.detalle ? '\n' + info.event.extendedProps.detalle : '');
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            abrirEventoFlota(info.event);
        },
        dateClick: info => nuevoMantenimientoCalendario({fecha_inicio: info.dateStr.substring(0, 10)})
    });
    calendarioFlota.render();
    $('.filtro-capa-flota').on('change', refrescarCalendarioFlota);
});

function abrirEventoFlota(evento) {
    var p = evento.extendedProps;
    if (p.clase === 'mantenimiento') {
        if (typeof modalEditarMantenimiento === 'function') {
            modalEditarMantenimiento(p.id_mantenimiento);
        }
        return;
    }
    if (p.clase === 'reserva') {
        if (typeof modalEditarReserva === 'function') {
            modalEditarReserva(p.id_reserva);
        }
        return;
    }
    // ITV, seguro o revisión: se ofrece programar el mantenimiento.
    var fecha = evento.startStr.substring(0, 10);
    if (typeof MANTENIMIENTO_CONFIG === 'undefined' || !MANTENIMIENTO_CONFIG.puedeCrear) {
        Swal.fire({title: evento.title, text: p.detalle || '', icon: 'info', confirmButtonText: 'Cerrar'});
        return;
    }
    Swal.fire({
        title: evento.title,
        html: $('<div>').text(p.detalle || '').html().replace(/\n/g, '<br>'),
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: '<i class="fa-solid fa-calendar-plus"></i> Programar ' + (p.concepto === 'Seguro' ? 'la renovación' : 'el mantenimiento'),
        cancelButtonText: 'Cerrar'
    }).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        nuevoMantenimientoCalendario({
            id_vehiculo: p.id_vehiculo,
            id_tipo_mantenimiento: p.id_tipo_mantenimiento,
            fecha_inicio: fecha,
            descripcion: p.concepto === 'Seguro' ? 'Renovación del seguro' : ''
        });
    });
}

function nuevoMantenimientoCalendario(opciones) {
    if (typeof modalNuevoMantenimiento !== 'function' || typeof MANTENIMIENTO_CONFIG === 'undefined' || !MANTENIMIENTO_CONFIG.puedeCrear) {
        return;
    }
    opciones = opciones || {};
    if (!opciones.id_vehiculo && $('#filtro_vehiculo_flota').val()) {
        opciones.id_vehiculo = $('#filtro_vehiculo_flota').val();
    }
    modalNuevoMantenimiento(opciones);
}
