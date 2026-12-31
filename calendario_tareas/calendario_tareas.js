/*
 * Calendario de tareas (calendario_tareas/listado.php), con FullCalendar.
 * Endpoints: calendario_tareas/acciones/eventos_tareas.php y mover_tarea.php.
 * Las tareas se crean y editan en su ventana de siempre (tareas/listado.php), que al
 * guardar llama a window.opener.refrescarTabla(): aquí eso recarga el calendario.
 */
var calendarioTareas = null;
var miniCalendarioTareas = null;
var OPCIONES_VENTANA_TAREA = 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800';

function textoTarea(valor) {
    return $('<div>').text(valor === null || valor === undefined ? '' : String(valor)).html();
}

/** Iniciales del responsable para la etiqueta de cada tarea. */
function inicialesTarea(nombre) {
    return String(nombre || '').trim().split(/\s+/).filter(Boolean).slice(0, 2).map(p => p[0].toUpperCase()).join('');
}

/**
 * Filtros de la barra lateral. Con todos los responsables marcados no se envía la lista, para
 * que salgan también las tareas de usuarios dados de baja.
 */
function filtrosTareas() {
    var responsables = $('.filtro-responsable-tarea');
    var marcados = responsables.filter(':checked');
    var filtros = {estados: $('.filtro-estado-tarea:checked').map((i, e) => e.value).get().join(',')};
    if (marcados.length < responsables.length) {
        filtros.responsables = marcados.map((i, e) => e.value).get().join(',');
    }
    return filtros;
}

function refrescarCalendarioTareas() {
    if (calendarioTareas) {
        calendarioTareas.refetchEvents();
    }
    if (miniCalendarioTareas) {
        miniCalendarioTareas.recargarMarcados();
    }
}

$(function () {
    miniCalendarioTareas = new MiniCalendario('#mini_calendario_tareas', {
        alElegir: fecha => calendarioTareas && calendarioTareas.gotoDate(fecha),
        diasMarcados: (desde, hasta) => $.getJSON('calendario_tareas/acciones/eventos_tareas.php', $.extend({start: desde, end: hasta}, filtrosTareas()))
            .then(MiniCalendario.diasDeEventos)
    });

    calendarioTareas = new FullCalendar.Calendar(document.getElementById('calendario_tareas'), {
        locale: 'es',
        firstDay: 1,
        height: 'auto',
        initialView: 'timeGridWeek',
        slotMinTime: '09:00:00',   // franja visible en Semana: de 9:00 a 20:00
        slotMaxTime: '20:00:00',
        slotDuration: '00:15:00',  // franjas de 15 minutos, cada una con su hora (09:00, 09:15...)
        slotLabelInterval: '00:15:00',
        slotLabelFormat: {hour: '2-digit', minute: '2-digit', hour12: false},
        allDaySlot: false,         // sin la franja de "todo el día": las tareas sin hora salen a las 9:00
        headerToolbar: {left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth'},
        buttonText: {today: 'Hoy', month: 'Mes', week: 'Semana', list: 'Lista'},
        navLinks: true,
        dayMaxEvents: 4,
        editable: true,
        eventSources: [{
            url: 'calendario_tareas/acciones/eventos_tareas.php',
            extraParams: filtrosTareas,
            failure: () => Swal.fire({title: 'No se pudieron cargar las tareas.', icon: 'error', confirmButtonText: 'Cerrar'})
        }],
        eventContent: function (arg) {
            var p = arg.event.extendedProps;
            var iniciales = inicialesTarea(p.nombre_responsable);
            var hora = arg.timeText && !p.sin_hora ? '<b>' + textoTarea(arg.timeText) + '</b> ' : '';
            return {
                html: '<div class="text-truncate px-1" style="font-size: .8rem;">' + hora +
                    (iniciales ? '<span class="badge bg-light text-dark me-1" title="' + textoTarea(p.nombre_responsable) + '">' + textoTarea(iniciales) + '</span>' : '') +
                    textoTarea(arg.event.title) + '</div>'
            };
        },
        datesSet: info => miniCalendarioTareas && miniCalendarioTareas.verRango(info.start, info.end),
        eventDidMount: function (info) {
            var p = info.event.extendedProps;
            if (p.color_responsable) {
                info.el.style.borderLeft = '4px solid ' + p.color_responsable; // el color del responsable
            }
            info.el.title = info.event.title +
                (p.sin_hora ? '\nSin hora fija' : '') +
                '\nResponsable: ' + (p.nombre_responsable || 'sin asignar') +
                '\nEstado: ' + p.estado + (p.telefono ? '\nTeléfono: ' + p.telefono : '') + (p.obs ? '\n' + p.obs : '');
            info.el.addEventListener('contextmenu', e => menuTareaCalendario(e, info.event));
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            abrirTareaCalendario(info.event.extendedProps.id_tarea);
        },
        dateClick: info => nuevaTareaCalendario(info.dateStr.substring(0, 10)),
        eventDrop: moverTareaCalendario,
        eventResize: moverTareaCalendario
    });
    calendarioTareas.render();
    FiltrosCalendario.iniciar('#lateral_tareas', refrescarCalendarioTareas);
});

/** La ventana de tareas llama a esto al guardar. */
window.refrescarTabla = refrescarCalendarioTareas;

function abrirTareaCalendario(idTarea) {
    sessionStorage.setItem('id_tarea', idTarea);
    window.open('inicio.php?page=tareas/listado', '', OPCIONES_VENTANA_TAREA);
    sessionStorage.removeItem('id_tarea');
}

/** Tarea nueva (fecha: Y-m-d del día pulsado, opcional). */
function nuevaTareaCalendario(fecha) {
    sessionStorage.setItem('nueva_tarea', true);
    if (fecha) {
        sessionStorage.setItem('nueva_tarea_fecha', fecha);
    }
    window.open('inicio.php?page=tareas/listado', '', OPCIONES_VENTANA_TAREA);
    sessionStorage.removeItem('nueva_tarea');
    sessionStorage.removeItem('nueva_tarea_fecha');
}

/** Al arrastrar o alargar: guarda las nuevas fechas (si falla, la tarea vuelve a su sitio). */
function moverTareaCalendario(info) {
    var formato = d => FullCalendar.formatDate(d, {year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false});
    var iso = d => {
        if (!d) {
            return '';
        }
        var z = n => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()) + 'T' + z(d.getHours()) + ':' + z(d.getMinutes());
    };
    // Una tarea sin hora movida en la vista Mes sigue sin hora (días completos, fin exclusivo);
    // si se lleva a una franja de la vista Semana, pasa a tener esa hora.
    var sigueSinHora = info.event.extendedProps.sin_hora && info.view.type.indexOf('dayGrid') === 0;
    var dia = d => iso(d).substring(0, 10);
    var diaSiguiente = d => dia(new Date(d.getFullYear(), d.getMonth(), d.getDate() + 1));
    $.post('calendario_tareas/acciones/mover_tarea.php', sigueSinHora ? {
        id_tarea: info.event.extendedProps.id_tarea,
        start: dia(info.event.start),
        end: diaSiguiente(info.event.end || info.event.start),
        todo_el_dia: 1
    } : {
        id_tarea: info.event.extendedProps.id_tarea,
        start: iso(info.event.start),
        end: iso(info.event.end),
        todo_el_dia: 0
    }, null, 'json').done(function (r) {
        if (!r.success) {
            info.revert();
            Swal.fire({title: r.message, icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        refrescarCalendarioTareas(); // para que quede con sus horas guardadas
        Swal.fire({title: 'Tarea movida', text: info.event.title + ': ' + (sigueSinHora ? dia(info.event.start).split('-').reverse().join('/') : formato(info.event.start)), icon: 'success', timer: 1200, showConfirmButton: false});
    }).fail(function () {
        info.revert();
        Swal.fire({title: 'No se pudo mover la tarea.', icon: 'error', confirmButtonText: 'Cerrar'});
    });
}

/** Menú del clic derecho sobre una tarea: editar, eliminar y cambiar el estado. */
function menuTareaCalendario(e, evento) {
    var p = evento.extendedProps;
    MenuContextual.abrir(e, {
        titulo: evento.title,
        opciones: [
            {texto: 'Editar', icono: 'fa-pen-to-square', accion: () => abrirTareaCalendario(p.id_tarea)},
            {texto: 'Eliminar', icono: 'fa-trash-can', peligro: true, accion: () => borrarTareaCalendario(p.id_tarea, evento.title),
                deshabilitado: !TAREAS_CALENDARIO.puedeBorrar, aviso: TAREAS_CALENDARIO.puedeBorrar ? '' : 'No tiene permiso para borrar tareas'},
            '-',
            {etiqueta: 'Estado', select: TAREAS_CALENDARIO.estados, valor: p.estado, deshabilitado: !TAREAS_CALENDARIO.puedeEditar,
                alCambiar: estado => cambiarEstadoTareaCalendario(p.id_tarea, estado)}
        ]
    });
}

function accionTareaCalendario(url, datos) {
    $.ajax({
        url: url, method: 'POST', dataType: 'json', data: datos,
        success: function (resp) {
            Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined,
                showConfirmButton: !resp.success, confirmButtonText: 'Cerrar'});
            refrescarCalendarioTareas();
        },
        error: function (xhr) {
            Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo completar la acción.', icon: 'error', confirmButtonText: 'Cerrar'});
        }
    });
}

function cambiarEstadoTareaCalendario(idTarea, estado) {
    accionTareaCalendario('calendario_tareas/acciones/estado_tarea.php', {id_tarea: idTarea, estado: estado});
}

function borrarTareaCalendario(idTarea, titulo) {
    Swal.fire({
        title: '¿Eliminar la tarea?', text: titulo + ' (también sus comentarios)', icon: 'warning',
        showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'No', confirmButtonColor: '#dc3545'
    }).then(r => r.isConfirmed && accionTareaCalendario('calendario_tareas/acciones/borrar_tarea.php', {id_tarea: idTarea}));
}
