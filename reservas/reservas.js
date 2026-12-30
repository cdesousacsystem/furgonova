/*
 * Reservas: modales de alta y de edición, cambios de estado y utilidades de presentación.
 * Lo carga reservas/modal_reserva.php, que define ESTADOS_RESERVA, NIVELES_COMBUSTIBLE,
 * MOTIVOS_CANCELACION y RESERVA_CONFIG. Cada página asigna RESERVA_CONFIG.alGuardar(resp),
 * que se llama tras guardar, mover, cambiar de estado o borrar.
 */

function resTexto(valor) {
    return $('<div>').text(valor === null || valor === undefined ? '' : valor).html();
}

/** "2026-12-30 09:00:00" -> "30/12/2026 09:00" */
function resFechaHora(valor, conHora = true) {
    if (!valor) {
        return '';
    }
    var f = String(valor).replace('T', ' ');
    var p = f.substring(0, 10).split('-');
    return p[2] + '/' + p[1] + '/' + p[0] + (conHora ? ' ' + f.substring(11, 16) : '');
}

function resEuros(valor) {
    return valor === null || valor === undefined || valor === '' ? '' :
        parseFloat(valor).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
}

function resNumero(texto) {
    texto = String(texto === null || texto === undefined ? '' : texto).trim();
    if (texto === '') {
        return null;
    }
    if (texto.indexOf(',') !== -1) {
        texto = texto.replace(/\./g, '').replace(',', '.');
    }
    var n = parseFloat(texto);
    return isNaN(n) ? null : n;
}

function resImporteCampo(n) {
    return n === null ? '' : n.toFixed(2).replace('.', ',');
}

function badgeEstadoReserva(estado) {
    var e = ESTADOS_RESERVA[estado] || [estado, 'bg-light text-dark'];
    return '<span class="badge ' + e[1] + '">' + resTexto(e[0]) + '</span>';
}

/** Días que se cobran (misma regla que el servidor: 24 h o fracción, con minutos de cortesía). */
function diasAlquilerReserva(recogida, devolucion) {
    var ms = new Date(devolucion) - new Date(recogida) - MINUTOS_CORTESIA_RESERVA * 60000;
    return Math.max(1, Math.ceil(ms / 86400000));
}

/* ---------------------------------------------------------------------- */
/* MODAL                                                                   */
/* ---------------------------------------------------------------------- */

/** El formulario de reserva abierto (el de alta o el de edición: solo hay uno a la vez). */
function formularioReserva() {
    return $('#form_crear_reserva, #form_editar_reserva').first();
}

/**
 * CREAR. Abre el modal de alta. opciones:
 *   {codigo_cliente, id_vehiculo, fecha_recogida, fecha_devolucion, fijar_cliente, fijar_vehiculo}
 */
function modalNuevaReserva(opciones) {
    opciones = opciones || {};
    $.ajax({
        url: 'reservas/body_crear_reserva.php',
        method: 'POST',
        data: {
            codigo_cliente: opciones.codigo_cliente || 0,
            id_vehiculo: opciones.id_vehiculo || 0,
            fecha_recogida: opciones.fecha_recogida || '',
            fecha_devolucion: opciones.fecha_devolucion || '',
            fijar_cliente: opciones.fijar_cliente ? 1 : 0,
            fijar_vehiculo: opciones.fijar_vehiculo ? 1 : 0
        },
        success: function (html) {
            $('#body_modal_nueva_reserva').html(html);
            prepararFormularioReserva($('#modal_nueva_reserva'), 0);
        },
        error: errorAbrirReserva
    });
}

/** EDITAR. Abre el modal de una reserva, con sus cambios de estado. */
function modalEditarReserva(id) {
    $.ajax({
        url: 'reservas/body_editar_reserva.php',
        method: 'POST',
        data: {id_reserva: id},
        success: function (html) {
            $('#body_modal_editar_reserva').html(html);
            var estado = formularioReserva().data('estado');
            $('#titulo_modal_editar_reserva').text('Reserva nº ' + id);
            $('#estado_reserva').html(estado ? badgeEstadoReserva(estado) : '');
            $('#btn_modal_editar_reserva').toggle(RESERVA_CONFIG.puedeEditar);
            pintarAccionesEstadoReserva(id, formularioReserva().data('transiciones') || [], estado);
            prepararFormularioReserva($('#modal_editar_reserva'), id);
        },
        error: errorAbrirReserva
    });
}

function errorAbrirReserva(xhr) {
    Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo abrir la reserva.', icon: 'error'});
}

/** Selectores, cálculos y avisos del formulario recién cargado; muestra el modal. */
function prepararFormularioReserva(modal, id) {
    var form = formularioReserva();
    if ($('#res_cliente').is('select')) {
        $('#res_cliente').select2({
            theme: 'bootstrap-5', dropdownParent: modal, width: '100%', placeholder: 'Nombre, documento, teléfono o conductor',
            ajax: {
                url: 'clientes/acciones/select2_clientes.php', dataType: 'json', delay: 250,
                data: params => ({q: params.term || ''}),
                processResults: data => ({results: data})
            },
            templateResult: c => c.id ? $('<div>').append($('<div>').text(c.text),
                $('<small class="text-muted">').text([c.cif, c.movil || c.telefono, (c.conductores || 0) + ' conductor(es)'].filter(Boolean).join(' · '))) : c.text
        }).on('select2:select', function (e) {
            var c = e.params.data;
            var avisos = [];
            if (c.bloquear_ventas === 's') {
                avisos.push('<b>Este cliente tiene las reservas bloqueadas.</b>');
            }
            if (c.avisos) {
                avisos.push(resTexto(c.avisos));
            }
            $('#res_avisos_cliente').html(avisos.length ? '<i class="fa-solid fa-triangle-exclamation"></i> ' + avisos.join(' · ') : '');
            cargarConductoresReserva(c.id, null);
        });
    }
    if ($('#res_vehiculo').is('select')) {
        $('#res_vehiculo').select2({
            theme: 'bootstrap-5', dropdownParent: modal, width: '100%', placeholder: 'Matrícula, marca, modelo o tipo',
            ajax: {
                url: 'vehiculos/acciones/select2_vehiculos.php', dataType: 'json', delay: 250,
                data: params => ({q: params.term || ''}),
                processResults: data => ({results: data})
            }
        }).on('select2:select', function (e) {
            $(this).find('option:selected').attr({'data-precio': e.params.data.precio_dia, 'data-fianza': e.params.data.fianza});
            form.attr('data-km-vehiculo', e.params.data.km_actuales);
            aplicarTarifaVehiculoReserva(true);
        });
    }
    $('#res_recogida, #res_devolucion, #res_vehiculo').on('change', comprobarDisponibilidadReserva);
    $('#res_precio').on('input', () => recalcularTotalReserva(false));
    $('#res_total').on('input', function () {
        $(this).attr('data-manual', 1);
        recalcularTotalReserva(false);
    });
    $('#res_conductor').on('change', infoConductorReserva);

    if (!id) {
        aplicarTarifaVehiculoReserva(false);
    }
    var cliente = $('#res_cliente').val();
    if (cliente) {
        cargarConductoresReserva(cliente, $('#res_conductor').data('seleccionado') || null);
    }
    comprobarDisponibilidadReserva();
    modal.modal('show');
}

// Encima de otro modal (ficha de cliente o de vehículo) el fondo debe tapar también la ficha.
$(document).on('shown.bs.modal', '#modal_nueva_reserva, #modal_editar_reserva', function () {
    $('.modal-backdrop').last().css('z-index', 1060);
    $(this).css('z-index', 1065);
});
// Los dos formularios usan los mismos id: al cerrar un modal se vacía para que no se repitan.
$(document).on('hidden.bs.modal', '#modal_nueva_reserva, #modal_editar_reserva', function () {
    $(this).find('.modal-body').empty();
});

/** Cierra el modal de reserva que esté abierto. */
function cerrarModalReserva() {
    $('#modal_nueva_reserva, #modal_editar_reserva').filter('.show').modal('hide');
}

function pintarAccionesEstadoReserva(id, transiciones, estado) {
    var caja = $('#acciones_estado_reserva').empty();
    if (!id || !RESERVA_CONFIG.puedeEditar) {
        return;
    }
    var botones = {
        confirmada: ['btn-primary', 'fa-check', 'Confirmar'],
        entregada: ['btn-success', 'fa-key', 'Entregar vehículo'],
        devuelta: ['btn-dark', 'fa-flag-checkered', 'Registrar devolución'],
        cancelada: ['btn-outline-danger', 'fa-ban', 'Cancelar reserva'],
        pendiente: ['btn-outline-secondary', 'fa-rotate-left', estado === 'cancelada' ? 'Reactivar' : 'Volver a pendiente']
    };
    transiciones.forEach(function (t) {
        var b = botones[t];
        if (b) {
            caja.append($('<button type="button" class="btn ' + b[0] + '">').html('<i class="fa-solid ' + b[1] + '"></i>&nbsp;' + b[2])
                .on('click', () => cambiarEstadoReserva(id, t)));
        }
    });
    if (RESERVA_CONFIG.puedeBorrar && (estado === 'pendiente' || estado === 'cancelada')) {
        caja.append($('<button type="button" class="btn btn-outline-danger" title="Borrar la reserva">').html('<i class="fa-solid fa-trash-can"></i>')
            .on('click', () => borrarReserva(id)));
    }
}

function cargarConductoresReserva(codigoCliente, seleccionado) {
    var select = $('#res_conductor');
    $.getJSON('clientes/acciones/listar_conductores.php', {id_cliente: codigoCliente, activos: 1}, function (resp) {
        var lista = resp.data || [];
        select.find('option:not(:first)').remove();
        lista.forEach(function (c) {
            var texto = (c.nombre + ' ' + c.apellidos).trim() + (c.documento ? ' · ' + c.documento : '') + ' · carné ' + (c.carnet_tipo || '—') + (c.principal == 1 ? ' (principal)' : '');
            select.append($('<option>').val(c.id_conductor).text(texto).attr('data-caducidad', c.carnet_fecha_caducidad || ''));
        });
        if (seleccionado) {
            select.val(String(seleccionado));
        } else if (lista.length) {
            select.val(String(lista[0].id_conductor));
        }
        if (!lista.length) {
            $('#res_info_conductor').html('<span class="text-warning">Este cliente no tiene conductores: añádalos en la pestaña CONDUCTORES de su ficha.</span>');
        } else {
            infoConductorReserva();
        }
    });
}

function infoConductorReserva() {
    var op = $('#res_conductor option:selected');
    var caducidad = op.attr('data-caducidad');
    var devolucion = ($('#res_devolucion').val() || '').substring(0, 10);
    var info = '';
    if (caducidad && devolucion && caducidad < devolucion) {
        info = '<span class="text-danger"><i class="fa-solid fa-id-card"></i> El carné caduca el ' + resFechaHora(caducidad, false) + ', antes de la devolución.</span>';
    } else if (caducidad) {
        info = '<span class="text-muted">Carné válido hasta el ' + resFechaHora(caducidad, false) + '.</span>';
    }
    $('#res_info_conductor').html(info);
}

/** Al elegir vehículo en un alta: su tarifa y su fianza (si se fuerza o los campos están vacíos). */
function aplicarTarifaVehiculoReserva(forzar) {
    var campo = $('#res_vehiculo');
    var origen = campo.is('select') ? campo.find('option:selected') : campo;
    var precio = origen.attr('data-precio'), fianza = origen.attr('data-fianza');
    if (precio !== undefined && (forzar || !$('#res_precio').val())) {
        $('#res_precio').val(resImporteCampo(parseFloat(precio)));
    }
    if (fianza !== undefined && (forzar || !$('#res_fianza').val())) {
        $('#res_fianza').val(resImporteCampo(parseFloat(fianza)));
    }
    recalcularTotalReserva(false);
}

/** Total = precio × días, salvo que se haya escrito a mano (o forzar = volver al cálculo). */
function recalcularTotalReserva(forzar) {
    var recogida = $('#res_recogida').val(), devolucion = $('#res_devolucion').val();
    var dias = recogida && devolucion && devolucion > recogida ? diasAlquilerReserva(recogida, devolucion) : null;
    $('#res_dias').val(dias || '—');
    var precio = resNumero($('#res_precio').val());
    var calculado = dias && precio !== null ? Math.round(precio * dias * 100) / 100 : null;
    if (forzar) {
        $('#res_total').attr('data-manual', 0);
    }
    if ($('#res_total').attr('data-manual') != 1) {
        $('#res_total').val(resImporteCampo(calculado));
        $('#res_info_total').text(calculado !== null ? precio.toLocaleString('es-ES', {minimumFractionDigits: 2}) + ' € × ' + dias + ' días' : '');
    } else {
        $('#res_info_total').text(calculado !== null ? 'Ajustado a mano (calculado: ' + resEuros(calculado) + ')' : 'Ajustado a mano');
    }
}

var temporizadorDisponibilidad = null;
function comprobarDisponibilidadReserva() {
    recalcularTotalReserva(false);
    infoConductorReserva();
    var form = formularioReserva();
    var estado = form.data('estado');
    var caja = $('#res_disponibilidad');
    if (['devuelta', 'cancelada'].indexOf(estado) !== -1) {
        caja.empty();
        return;
    }
    clearTimeout(temporizadorDisponibilidad);
    temporizadorDisponibilidad = setTimeout(function () {
        var datos = {
            id_vehiculo: $('#res_vehiculo').val() || 0, fecha_recogida: $('#res_recogida').val(),
            fecha_devolucion: $('#res_devolucion').val(), id_reserva: form.data('id') || 0
        };
        if (!datos.fecha_recogida || !datos.fecha_devolucion) {
            caja.empty();
            return;
        }
        $.getJSON('reservas/acciones/comprobar_disponibilidad.php', datos, function (r) {
            if (r.error) {
                caja.html('<div class="alert alert-warning py-1 px-2 m-0 small">' + resTexto(r.error) + '</div>');
            } else if (r.disponible === true) {
                caja.html('<div class="alert alert-success py-1 px-2 m-0 small"><i class="fa-solid fa-circle-check"></i> Vehículo libre en esas fechas.</div>');
            } else if (r.disponible === false) {
                caja.html('<div class="alert alert-danger py-1 px-2 m-0 small"><i class="fa-solid fa-circle-xmark"></i> No está libre:<br>' +
                    r.conflictos.map(resTexto).join('<br>') + '</div>');
            } else {
                caja.empty();
            }
        });
    }, 300);
}

function enviarFormularioReserva(url) {
    if (!$('#res_cliente').val()) {
        Swal.fire({title: 'Elija el cliente.', icon: 'error', confirmButtonText: 'Cerrar'});
        return;
    }
    if (!$('#res_vehiculo').val()) {
        Swal.fire({title: 'Elija el vehículo.', icon: 'error', confirmButtonText: 'Cerrar'});
        return;
    }
    if ($('#res_total').attr('data-manual') != 1) {
        $('#res_total').val('');   // el servidor calcula precio × días
    }
    var datos = formularioReserva().serialize();
    recalcularTotalReserva(false);
    $.ajax({
        url: url,
        method: 'POST',
        dataType: 'json',
        data: datos,
        success: function (resp) {
            if (!resp.success) {
                Swal.fire({title: 'No se pudo guardar', html: resTexto(resp.message), icon: 'error', confirmButtonText: 'Cerrar'});
                return;
            }
            cerrarModalReserva();
            Swal.fire({title: resp.message, icon: 'success', timer: 1500, showConfirmButton: false});
            RESERVA_CONFIG.alGuardar(resp);
        },
        error: function (xhr) {
            Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo guardar.', icon: 'error'});
        }
    });
}

/** CREAR: guarda el alta. */
function guardarReserva() {
    enviarFormularioReserva('reservas/acciones/crear_reserva.php');
}

/** EDITAR: guarda los cambios. */
function editarReserva() {
    enviarFormularioReserva('reservas/acciones/editar_reserva.php');
}

/* ---------------------------------------------------------------------- */
/* ESTADOS                                                                 */
/* ---------------------------------------------------------------------- */

function selectorCombustibleHtml(id) {
    var html = '<select id="' + id + '" class="swal2-select form-select m-0 w-100"><option value="">— Combustible —</option>';
    Object.keys(NIVELES_COMBUSTIBLE).forEach(function (n) {
        html += '<option value="' + n + '"' + (n === '8' ? ' selected' : '') + '>' + NIVELES_COMBUSTIBLE[n] + '</option>';
    });
    return html + '</select>';
}

function ahoraLocal() {
    var d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().substring(0, 16);
}

/**
 * Pide lo necesario y cambia el estado. info (opcional): {km_vehiculo, km_salida}
 * (si no se da, se toma del formulario abierto).
 */
function cambiarEstadoReserva(id, estado, info) {
    info = info || {km_vehiculo: formularioReserva().attr('data-km-vehiculo'), km_salida: formularioReserva().attr('data-km-salida')};
    var opciones = {
        title: '¿' + {confirmada: 'Confirmar', pendiente: 'Volver a pendiente'}[estado] + ' la reserva nº ' + id + '?',
        icon: 'question', showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No'
    };
    var leer = () => ({});
    if (estado === 'entregada' || estado === 'devuelta') {
        var kmSugeridos = estado === 'entregada' ? info.km_vehiculo : '';
        opciones = {
            title: (estado === 'entregada' ? 'Entregar el vehículo' : 'Registrar la devolución') + ' · reserva nº ' + id,
            html: '<div class="text-start">' +
                '<label class="form-label mt-2" for="swal_fecha">' + (estado === 'entregada' ? 'Fecha y hora de entrega' : 'Fecha y hora de devolución') + '</label>' +
                '<input type="datetime-local" id="swal_fecha" class="form-control" value="' + ahoraLocal() + '">' +
                '<label class="form-label mt-2" for="swal_km">Km del vehículo' + (estado === 'devuelta' && info.km_salida ? ' (salió con ' + parseInt(info.km_salida, 10).toLocaleString('es-ES') + ')' : '') + '</label>' +
                '<input type="text" inputmode="numeric" id="swal_km" class="form-control" value="' + (kmSugeridos || '') + '">' +
                '<label class="form-label mt-2" for="swal_combustible">Combustible</label>' + selectorCombustibleHtml('swal_combustible') +
                '</div>',
            showCancelButton: true, confirmButtonText: 'Guardar', cancelButtonText: 'Cancelar', focusConfirm: false,
            preConfirm: function () {
                if (!$('#swal_km').val() || $('#swal_combustible').val() === '') {
                    Swal.showValidationMessage('Indique los km y el combustible.');
                    return false;
                }
                return true;
            }
        };
        leer = () => ({km: $('#swal_km').val(), combustible: $('#swal_combustible').val(), fecha: $('#swal_fecha').val()});
    } else if (estado === 'cancelada') {
        var html = '<select id="swal_motivo" class="form-select"><option value="">— Motivo (opcional) —</option>';
        MOTIVOS_CANCELACION.forEach(m => html += '<option value="' + m.id + '">' + resTexto(m.descripcion) + '</option>');
        opciones = {
            title: '¿Cancelar la reserva nº ' + id + '?', html: html + '</select>', icon: 'warning',
            showCancelButton: true, confirmButtonText: 'Sí, cancelar', cancelButtonText: 'No'
        };
        leer = () => ({id_motivo_cancelacion: $('#swal_motivo').val()});
    }
    Swal.fire(opciones).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        var datos = $.extend({id_reserva: id, estado: estado}, leer());
        $.ajax({
            url: 'reservas/acciones/cambiar_estado_reserva.php',
            method: 'POST',
            dataType: 'json',
            data: datos,
            success: function (resp) {
                Swal.fire({title: resp.success ? resp.message : 'No se pudo cambiar el estado', html: resp.success ? '' : resTexto(resp.message),
                    icon: resp.success ? 'success' : 'error', timer: resp.success ? 1800 : undefined});
                if (resp.success) {
                    cerrarModalReserva();
                    RESERVA_CONFIG.alGuardar(resp);
                }
            },
            error: function (xhr) {
                Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo cambiar el estado.', icon: 'error'});
            }
        });
    });
}

function borrarReserva(id) {
    Swal.fire({
        title: '¿Borrar la reserva nº ' + id + '?', text: 'Se borra del todo. Para conservarla en el historial, cancélela.',
        icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, borrar', cancelButtonText: 'No'
    }).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        $.ajax({
            url: 'reservas/acciones/borrar_reserva.php', method: 'POST', dataType: 'json', data: {id_reserva: id},
            success: function (resp) {
                Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
                if (resp.success) {
                    cerrarModalReserva();
                    RESERVA_CONFIG.alGuardar(resp);
                }
            },
            error: function (xhr) {
                Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo borrar.', icon: 'error'});
            }
        });
    });
}

/* ---------------------------------------------------------------------- */
/* PESTAÑA RESERVAS DE LAS FICHAS (cliente, vehículo)                      */
/* ---------------------------------------------------------------------- */

/**
 * Pinta en `contenedor` las reservas de un cliente o de un vehículo.
 * params: {codigo_cliente} o {id_vehiculo}. Devuelve la petición.
 */
function listarReservasFicha(contenedor, params) {
    var porCliente = !!params.codigo_cliente;
    return $.getJSON('reservas/acciones/listar_reservas.php', params, function (resp) {
        var caja = $(contenedor).empty();
        if (!resp.data.length) {
            caja.html('<div class="text-muted">' + (porCliente ? 'Este cliente' : 'Este vehículo') + ' todavía no tiene reservas.</div>');
            return;
        }
        var total = 0, dias = 0, enVigor = 0;
        var filas = resp.data.map(function (r) {
            if (r.estado !== 'cancelada') {
                total += parseFloat(r.total || 0);
                dias += parseInt(r.dias, 10);
            }
            if (['pendiente', 'confirmada', 'entregada'].indexOf(r.estado) !== -1) {
                enVigor++;
            }
            var quien = porCliente
                ? '<span class="font-monospace fw-bold">' + resTexto(r.matricula) + '</span> <small class="text-muted">' + resTexto(r.vehiculo) + '</small>'
                : resTexto(r.cliente) + (r.conductor ? '<br><small class="text-muted"><i class="fa-solid fa-id-card"></i> ' + resTexto(r.conductor) + '</small>' : '');
            var retraso = r.retraso === 'devolucion' ? ' <span class="badge bg-danger">Sin devolver</span>' : (r.retraso === 'recogida' ? ' <span class="badge bg-danger">Sin recoger</span>' : '');
            var id = parseInt(r.id_reserva, 10);
            return '<tr ondblclick="modalEditarReserva(' + id + ')"><td class="text-end">' + id + '</td><td>' + resFechaHora(r.fecha_recogida) + '</td><td>' + resFechaHora(r.fecha_devolucion) +
                '</td><td>' + quien + '</td><td>' + badgeEstadoReserva(r.estado) + retraso + '</td><td class="text-end">' + r.dias + '</td><td class="text-end">' + resEuros(r.total) +
                '</td><td><button type="button" class="btn btn-warning btn-sm" onclick="modalEditarReserva(' + id + ')"><i class="fa-solid fa-pen-to-square"></i></button></td></tr>';
        });
        caja.html('<div class="table-responsive"><table class="table table-sm table-striped align-middle">' +
            '<thead><tr><th class="text-end">Nº</th><th>Recogida</th><th>Devolución</th><th>' + (porCliente ? 'Vehículo' : 'Cliente') + '</th><th>Estado</th><th class="text-end">Días</th><th class="text-end">Total</th><th></th></tr></thead>' +
            '<tbody>' + filas.join('') + '</tbody>' +
            '<tfoot><tr><th colspan="5" class="text-end">' + resp.data.length + ' reserva(s), ' + enVigor + ' en vigor · sin contar canceladas:</th><th class="text-end">' + dias + '</th><th class="text-end">' + resEuros(total) + '</th><th></th></tr></tfoot>' +
            '</table></div>');
    });
}
