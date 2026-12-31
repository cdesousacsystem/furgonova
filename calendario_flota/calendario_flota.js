/*
 * Calendario de la flota (calendario_flota/listado.php), con FullCalendar.
 * Endpoint: calendario_flota/acciones/eventos_flota.php. Usa los modales de
 * mantenimientos (mantenimientos.js) y de reservas (reservas.js) que incluye la página.
 * No se arrastra nada: las reservas se mueven en el Cronograma.
 */
var calendarioFlota = null;
var miniCalendarioFlota = null;

function refrescarCalendarioFlota() {
    if (calendarioFlota) {
        calendarioFlota.refetchEvents();
    }
    if (miniCalendarioFlota) {
        miniCalendarioFlota.recargarMarcados();
    }
}

/** Filtros de la barra lateral. Con todos los vehículos marcados no se envía la lista. */
function filtrosFlota() {
    var vehiculos = $('.filtro-vehiculo-flota');
    var marcados = vehiculos.filter(':checked');
    var filtros = {tipos: $('.filtro-capa-flota:checked').map((i, e) => e.value).get().join(',') || 'ninguno'};
    if (marcados.length < vehiculos.length) {
        filtros.vehiculos = marcados.map((i, e) => e.value).get().join(',');
    }
    return filtros;
}

$(function () {
    FiltrosCalendario.iniciar('#lateral_flota', refrescarCalendarioFlota);

    miniCalendarioFlota = new MiniCalendario('#mini_calendario_flota', {
        alElegir: fecha => calendarioFlota && calendarioFlota.gotoDate(fecha),
        diasMarcados: (desde, hasta) => $.getJSON('calendario_flota/acciones/eventos_flota.php', $.extend({start: desde, end: hasta}, filtrosFlota()))
            .then(MiniCalendario.diasDeEventos)
    });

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
        slotDuration: '00:15:00',  // franjas de 15 minutos, cada una con su hora (09:00, 09:15...)
        slotLabelInterval: '00:15:00',
        slotLabelFormat: {hour: '2-digit', minute: '2-digit', hour12: false},
        headerToolbar: {left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth'},
        buttonText: {today: 'Hoy', month: 'Mes', week: 'Semana', list: 'Lista'},
        navLinks: true,
        dayMaxEvents: 5,
        editable: false,
        eventTimeFormat: {hour: '2-digit', minute: '2-digit', hour12: false},
        eventSources: [{
            url: 'calendario_flota/acciones/eventos_flota.php',
            extraParams: filtrosFlota,
            failure: () => Swal.fire({title: 'No se pudo cargar el calendario de la flota.', icon: 'error', confirmButtonText: 'Cerrar'})
        }],
        datesSet: info => miniCalendarioFlota && miniCalendarioFlota.verRango(info.start, info.end),
        eventDidMount: function (info) {
            info.el.title = info.event.title + (info.event.extendedProps.detalle ? '\n' + info.event.extendedProps.detalle : '');
            info.el.addEventListener('contextmenu', e => menuEventoFlota(e, info.event));
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            abrirEventoFlota(info.event);
        },
        dateClick: info => nuevoMantenimientoCalendario({fecha_inicio: info.dateStr.substring(0, 10)})
    });
    calendarioFlota.render();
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
    // Si en el filtro solo hay un vehículo marcado, el mantenimiento es de ese.
    var marcados = $('.filtro-vehiculo-flota:checked');
    if (!opciones.id_vehiculo && marcados.length === 1) {
        opciones.id_vehiculo = marcados.val();
    }
    modalNuevoMantenimiento(opciones);
}

/**
 * Menú del clic derecho: Editar (el mantenimiento o la reserva; en un vencimiento o una revisión,
 * programar el mantenimiento) y, en las reservas, Registrar devolución (solo si el vehículo está entregado).
 */
function menuEventoFlota(e, evento) {
    var p = evento.extendedProps;
    var opciones = [];
    if (p.clase === 'mantenimiento' || p.clase === 'reserva') {
        opciones.push({texto: 'Editar', icono: 'fa-pen-to-square', accion: () => abrirEventoFlota(evento),
            deshabilitado: p.clase === 'mantenimiento' ? typeof modalEditarMantenimiento !== 'function' : typeof modalEditarReserva !== 'function'});
    } else {
        var puedeProgramar = typeof MANTENIMIENTO_CONFIG !== 'undefined' && MANTENIMIENTO_CONFIG.puedeCrear;
        opciones.push({texto: 'Programar ' + (p.concepto === 'Seguro' ? 'la renovación' : 'el mantenimiento'), icono: 'fa-calendar-plus',
            deshabilitado: !puedeProgramar, aviso: puedeProgramar ? '' : 'No tiene permiso para crear mantenimientos',
            accion: () => nuevoMantenimientoCalendario({
                id_vehiculo: p.id_vehiculo, id_tipo_mantenimiento: p.id_tipo_mantenimiento, fecha_inicio: evento.startStr.substring(0, 10),
                descripcion: p.concepto === 'Seguro' ? 'Renovación del seguro' : ''
            })});
    }
    if (p.clase === 'reserva') {
        var puedeEditar = typeof RESERVA_CONFIG !== 'undefined' && RESERVA_CONFIG.puedeEditar;
        var entregada = p.estado === 'entregada';
        opciones.push({texto: 'Registrar devolución', icono: 'fa-flag-checkered',
            deshabilitado: !puedeEditar || !entregada,
            aviso: !puedeEditar ? 'No tiene permiso para editar reservas'
                : (entregada ? '' : (p.estado === 'devuelta' ? 'La devolución ya está registrada' : 'El vehículo aún no se ha entregado')),
            accion: () => cambiarEstadoReserva(p.id_reserva, 'devuelta', {km_salida: p.km_salida})});
    }
    MenuContextual.abrir(e, {titulo: evento.title, opciones: opciones});
}
