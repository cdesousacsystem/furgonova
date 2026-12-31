/*
 * Presupuestos de alquiler: modales de alta y de edición, editor de líneas (alquiler, extras y
 * otros conceptos, con unidades, precio, descuento e IVA), totales por IVA, tarifa y
 * disponibilidad del vehículo, y acciones (aceptar y crear la reserva, rechazar, reabrir, borrar, PDF).
 * Lo carga presupuestos/listado.php, que define ESTADOS_PRESUPUESTO, PRESUPUESTO_CONFIG y
 * refrescarPresupuestos(). Para abrir la reserva creada usa modalEditarReserva() de reservas/reservas.js.
 */

/* ---------------------------------------------------------------------- */
/* UTILIDADES                                                              */
/* ---------------------------------------------------------------------- */

function preTexto(valor) {
    return $('<div>').text(valor === null || valor === undefined ? '' : valor).html();
}

/** "2027-01-10" -> "10/01/2027" */
function preFecha(valor) {
    if (!valor) {
        return '';
    }
    var p = String(valor).substring(0, 10).split('-');
    return p[2] + '/' + p[1] + '/' + p[0];
}

/** "2027-01-10 09:00:00" -> "10/01/2027 09:00" */
function preFechaHora(valor) {
    return valor ? preFecha(valor) + ' ' + String(valor).replace('T', ' ').substring(11, 16) : '';
}

function preEuros(valor) {
    return valor === null || valor === undefined || valor === '' ? '' :
        parseFloat(valor).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
}

/** "1.234,5" o "1234.5" -> 1234.5; '' -> null */
function preNumero(texto) {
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

/** 12.5 -> "12,50" (para los campos) */
function preCampo(n, decimales) {
    return n === null || n === undefined || n === '' || isNaN(n) ? '' : parseFloat(n).toFixed(decimales === undefined ? 2 : decimales).replace('.', ',');
}

function preRedondear(n) {
    return Math.round(n * 100) / 100;
}

function badgeEstadoPresupuesto(estado) {
    var e = ESTADOS_PRESUPUESTO[estado] || [estado, 'bg-light text-dark'];
    return '<span class="badge ' + e[1] + '">' + preTexto(e[0]) + '</span>';
}

/** Días que se cobran: 24 h o fracción, con los minutos de cortesía (la misma regla que las reservas). */
function diasPresupuesto(recogida, devolucion) {
    if (!recogida || !devolucion || devolucion <= recogida) {
        return null;
    }
    var ms = new Date(devolucion) - new Date(recogida) - PRESUPUESTO_CONFIG.minutosCortesia * 60000;
    return Math.max(1, Math.ceil(ms / 86400000));
}

function errorAjaxPresupuesto(xhr, texto) {
    Swal.fire({title: (xhr.responseJSON || {}).message || texto || 'No se pudo completar la operación.', icon: 'error'});
}

/* ---------------------------------------------------------------------- */
/* MODALES                                                                 */
/* ---------------------------------------------------------------------- */

/** El formulario abierto (solo hay uno a la vez: los dos usan los mismos id). */
function formularioPresupuesto() {
    return $('#form_crear_presupuesto, #form_editar_presupuesto').first();
}

/**
 * CREAR. opciones: {codigo_cliente, id_tipo_vehiculo, id_vehiculo, fecha_recogida, fecha_devolucion}, o el
 * formulario de una reserva nueva (serializeArray con desde_reserva=1): entonces no se aplica la tarifa,
 * porque los precios y las condiciones ya vienen de la reserva.
 */
function modalNuevoPresupuesto(opciones) {
    var desdeReserva = Array.isArray(opciones);
    $.ajax({
        url: 'presupuestos/body_crear_presupuesto.php',
        method: 'POST',
        data: opciones || {},
        success: function (html) {
            $('#body_modal_nuevo_presupuesto').html(html);
            prepararFormularioPresupuesto($('#modal_nuevo_presupuesto'));
            // Si viene con tipo o vehículo, su tarifa.
            if (desdeReserva) {
                recalcularPresupuesto();
                comprobarDisponibilidadPresupuesto();
            } else if ($('#pre_tipo').val() || $('#pre_vehiculo').val()) {
                aplicarTarifaPresupuesto();
            }
        },
        error: xhr => errorAjaxPresupuesto(xhr, 'No se pudo abrir el presupuesto.')
    });
}

/** CREAR: guarda el alta y abre el presupuesto creado. enviar: además, lo envía por email en PDF. */
function guardarPresupuesto(enviar) {
    enviarPresupuesto('presupuestos/acciones/crear_presupuesto.php', function (resp) {
        $('#modal_nuevo_presupuesto').modal('hide');
        refrescarPresupuestos();
        if (enviar === true) {
            emailPresupuesto(resp.ultimoId, () => modalEditarPresupuesto(resp.ultimoId), resp.message);
            return;
        }
        Swal.fire({title: resp.message, icon: 'success', timer: 1500, showConfirmButton: false});
        setTimeout(() => modalEditarPresupuesto(resp.ultimoId), 400);
    });
}

/** EDITAR. Abre un presupuesto con sus acciones. */
function modalEditarPresupuesto(id) {
    $.ajax({
        url: 'presupuestos/body_editar_presupuesto.php',
        method: 'POST',
        data: {id_presupuesto: id},
        success: function (html) {
            $('#body_modal_editar_presupuesto').html(html);
            var form = formularioPresupuesto();
            $('#titulo_modal_editar_presupuesto').text('Presupuesto ' + (form.data('numero') || ''));
            $('#estado_presupuesto').html(form.length ? badgeEstadoPresupuesto(form.data('estadoVisible')) : '');
            $('#btn_modal_editar_presupuesto').toggle(form.attr('data-editable') == 1);
            pintarAccionesPresupuesto(id, form);
            prepararFormularioPresupuesto($('#modal_editar_presupuesto'));
        },
        error: xhr => errorAjaxPresupuesto(xhr, 'No se pudo abrir el presupuesto.')
    });
}

/** EDITAR: guarda los cambios. alTerminar (opcional): en lugar de cerrar el modal (aceptar y PDF guardan antes). */
function editarPresupuesto(alTerminar) {
    enviarPresupuesto('presupuestos/acciones/editar_presupuesto.php', function (resp) {
        refrescarPresupuestos();
        if (typeof alTerminar === 'function') {
            alTerminar(resp);
            return;
        }
        $('#modal_editar_presupuesto').modal('hide');
        Swal.fire({title: resp.message, icon: 'success', timer: 1500, showConfirmButton: false});
    });
}

function enviarPresupuesto(url, alGuardar) {
    if (!$('#pre_cliente').val() && !$.trim($('#pre_contacto_email').val()) && $.trim($('#pre_contacto_nombre').val())) {
        Swal.fire({title: 'Sin cliente, el email de contacto es obligatorio: es adonde se envía el presupuesto.', icon: 'error', confirmButtonText: 'Cerrar'})
            .then(() => $('#pre_contacto_email').trigger('focus'));
        return;
    }
    if (!$('#pre_cliente').val() && !$.trim($('#pre_contacto_nombre').val())) {
        Swal.fire({title: 'Elija el cliente o, si todavía no lo es, escriba a nombre de quién es el presupuesto.', icon: 'error', confirmButtonText: 'Cerrar'})
            .then(() => $('#pre_contacto_nombre').trigger('focus'));
        return;
    }
    if (!$('#pre_tipo').val() && !$('#pre_vehiculo').val()) {
        Swal.fire({title: 'Elija el tipo de vehículo.', icon: 'error', confirmButtonText: 'Cerrar'});
        return;
    }
    $.ajax({
        url: url,
        method: 'POST',
        dataType: 'json',
        data: formularioPresupuesto().serialize(),
        success: function (resp) {
            if (!resp.success) {
                Swal.fire({title: 'No se pudo guardar', html: preTexto(resp.message), icon: 'error', confirmButtonText: 'Cerrar'});
                return;
            }
            alGuardar(resp);
        },
        error: xhr => errorAjaxPresupuesto(xhr, 'No se pudo guardar.')
    });
}

// Los dos formularios usan los mismos id: al cerrar un modal se vacía.
$(document).on('hidden.bs.modal', '#modal_nuevo_presupuesto, #modal_editar_presupuesto', function () {
    $(this).find('.modal-body').empty();
    $('#acciones_presupuesto').empty();
});

/* ---------------------------------------------------------------------- */
/* FORMULARIO                                                              */
/* ---------------------------------------------------------------------- */

function prepararFormularioPresupuesto(modal) {
    var form = formularioPresupuesto();
    if (form.attr('data-editable') != 1) {
        // select2 no ve el disabled del <fieldset>: se desactivan los select a mano.
        $('#pre_cliente, #pre_tipo, #pre_vehiculo').prop('disabled', true);
    }
    var select2 = function (selector, url, placeholder, opciones) {
        return $(selector).select2($.extend({
            theme: 'bootstrap-5', dropdownParent: modal, width: '100%', placeholder: placeholder,
            ajax: {url: url, dataType: 'json', delay: 250, data: params => ({q: params.term || ''}), processResults: data => ({results: data})}
        }, opciones || {}));
    };
    select2('#pre_cliente', 'clientes/acciones/select2_clientes.php', 'Sin cliente (nombre, documento o teléfono)', {allowClear: true})
        .on('change', mostrarContactoPresupuesto)
        .on('select2:clear', () => $('#pre_avisos_cliente').empty())
        .on('select2:select', function (e) {
            var c = e.params.data, avisos = [];
            if (c.bloquear_ventas === 's') {
                avisos.push('<b>Este cliente tiene las reservas bloqueadas: no se podrá aceptar el presupuesto.</b>');
            }
            if (c.avisos) {
                avisos.push(preTexto(c.avisos));
            }
            $('#pre_avisos_cliente').html(avisos.length ? '<i class="fa-solid fa-triangle-exclamation"></i> ' + avisos.join(' · ') : '');
        });
    select2('#pre_tipo', 'tipos_vehiculo/acciones/select2_tipos_vehiculo.php', 'Tipo de vehículo')
        .on('select2:select', function () {
            // Un vehículo de otro tipo ya no vale.
            $('#pre_vehiculo').val(null).trigger('change');
            aplicarTarifaPresupuesto();
        });
    select2('#pre_vehiculo', 'vehiculos/acciones/select2_vehiculos.php', 'Sin vehículo concreto', {allowClear: true})
        .on('select2:select', aplicarTarifaPresupuesto)
        .on('select2:clear', comprobarDisponibilidadPresupuesto);

    $('#pre_recogida, #pre_devolucion').on('change', function () {
        recalcularPresupuesto();
        comprobarDisponibilidadPresupuesto();
    });
    $('#pre_km_dia').on('input', infoKmPresupuesto);

    form.data('lineasPre', (form.data('lineas') || []).map(l => $.extend({}, l)));
    pintarLineasPresupuesto();
    comprobarDisponibilidadPresupuesto();
    modal.modal('show');
}

/** Tarifa del vehículo (o del tipo): precio del alquiler, fianza y condiciones de km y combustible. */
function aplicarTarifaPresupuesto() {
    var idVehiculo = $('#pre_vehiculo').val(), idTipo = $('#pre_tipo').val();
    $.getJSON('presupuestos/acciones/tarifa_presupuesto.php', {id_vehiculo: idVehiculo || 0, id_tipo_vehiculo: idTipo || 0}, function (t) {
        if (t.precio_dia === undefined) {
            return;
        }
        if (idVehiculo && t.id_tipo_vehiculo && String(t.id_tipo_vehiculo) !== String(idTipo)) {
            // El tipo es el del vehículo elegido.
            $('#pre_tipo').empty().append(new Option(t.tipo, t.id_tipo_vehiculo, true, true)).trigger('change');
        }
        var alquiler = lineasPresupuesto().find(l => l.tipo === 'alquiler');
        if (alquiler) {
            alquiler.precio = parseFloat(t.precio_dia) || 0;
            var nombre = idVehiculo ? $('#pre_vehiculo option:selected').text() : $('#pre_tipo option:selected').text();
            alquiler.descripcion = 'Alquiler · ' + nombre;
        }
        $('#pre_fianza').val(preCampo(parseFloat(t.fianza) || 0));
        $('#pre_km_dia').val(t.km_dia_incluidos === null || t.km_dia_incluidos === undefined ? '' : t.km_dia_incluidos);
        $('#pre_precio_km').val(preCampo(t.precio_km_extra, 2));
        $('#pre_deposito').val(t.deposito_litros === null || t.deposito_litros === undefined ? '' : t.deposito_litros);
        $('#pre_precio_litro').val(preCampo(t.precio_litro_combustible, 3));
        pintarLineasPresupuesto();
        comprobarDisponibilidadPresupuesto();
    });
}

function infoKmPresupuesto() {
    var dias = parseInt($('#pre_dias').val(), 10);
    var kmDia = preNumero($('#pre_km_dia').val());
    $('#pre_info_km').text(kmDia === null ? 'Sin límite de km.'
        : (dias > 0 ? 'Incluidos ' + (kmDia * dias).toLocaleString('es-ES') + ' km (' + kmDia.toLocaleString('es-ES') + ' km × ' + dias + ' días).' : ''));
}

var temporizadorDisponibilidadPresupuesto = null;
function comprobarDisponibilidadPresupuesto() {
    var form = formularioPresupuesto();
    var caja = $('#pre_disponibilidad');
    if (form.attr('data-editable') != 1) {
        caja.empty();
        return;
    }
    clearTimeout(temporizadorDisponibilidadPresupuesto);
    temporizadorDisponibilidadPresupuesto = setTimeout(function () {
        var datos = {
            id_tipo_vehiculo: $('#pre_tipo').val() || 0, id_vehiculo: $('#pre_vehiculo').val() || 0,
            fecha_recogida: $('#pre_recogida').val(), fecha_devolucion: $('#pre_devolucion').val()
        };
        if (!datos.fecha_recogida || !datos.fecha_devolucion || (!datos.id_tipo_vehiculo && !datos.id_vehiculo)) {
            caja.empty();
            return;
        }
        $.getJSON('presupuestos/acciones/disponibilidad_presupuesto.php', datos, function (r) {
            var aviso = (clase, icono, texto) => '<div class="alert alert-' + clase + ' py-1 px-2 m-0 small"><i class="fa-solid ' + icono + '"></i> ' + texto + '</div>';
            if (r.error) {
                caja.html(aviso('warning', 'fa-triangle-exclamation', preTexto(r.error)));
            } else if (r.vehiculo) {
                caja.html(r.vehiculo.disponible
                    ? aviso('success', 'fa-circle-check', 'El vehículo está libre en esas fechas.')
                    : aviso('danger', 'fa-circle-xmark', 'El vehículo no está libre:<br>' + r.vehiculo.conflictos.map(preTexto).join('<br>')));
            } else if (r.libres.length) {
                caja.html(aviso('success', 'fa-circle-check', r.libres.length + ' vehículo(s) de este tipo libres en esas fechas: ' + r.libres.map(v => preTexto(v.text.split(' · ')[0])).join(', ') + '.'));
            } else {
                caja.html(aviso('danger', 'fa-circle-xmark', 'No hay ningún vehículo de este tipo libre en esas fechas.'));
            }
        });
    }, 300);
}

/* ---------------------------------------------------------------------- */
/* LÍNEAS                                                                  */
/* ---------------------------------------------------------------------- */

function lineasPresupuesto() {
    return formularioPresupuesto().data('lineasPre') || [];
}

function diasFormularioPresupuesto() {
    return diasPresupuesto($('#pre_recogida').val(), $('#pre_devolucion').val()) || 0;
}

/** base = precio × unidades (× días) con el descuento; cuota = base × IVA */
function calcularLineaPresupuestoJs(l, dias) {
    var base = preRedondear((l.precio || 0) * (l.unidades || 0) * (l.por_dia ? dias : 1) * (1 - (l.descuento || 0) / 100));
    var cuota = preRedondear(base * (l.tipo_iva || 0) / 100);
    return {base: base, cuota: cuota, total: preRedondear(base + cuota)};
}

function pintarLineasPresupuesto() {
    var form = formularioPresupuesto();
    var editable = form.attr('data-editable') == 1;
    var ivas = form.data('ivas') || [21];
    var lineas = lineasPresupuesto();
    var cuerpo = $('#pre_lineas').empty();
    var bloqueo = editable ? '' : ' disabled';
    lineas.forEach(function (l, i) {
        var nombre = c => 'lineas[' + i + '][' + c + ']';
        var ocultos = '<input type="hidden" name="' + nombre('tipo') + '" value="' + l.tipo + '">' +
            (l.id_extra ? '<input type="hidden" name="' + nombre('id_extra') + '" value="' + l.id_extra + '">' : '');
        var mover = editable
            ? '<div class="d-flex flex-column">' +
              '<button type="button" class="btn btn-outline-secondary p-0 lh-1" style="width:22px" title="Subir" onclick="moverLineaPresupuesto(' + i + ', -1)"' + (i === 0 ? ' disabled' : '') + '><i class="fa-solid fa-chevron-up" style="font-size:10px"></i></button>' +
              '<button type="button" class="btn btn-outline-secondary p-0 lh-1 mt-1" style="width:22px" title="Bajar" onclick="moverLineaPresupuesto(' + i + ', 1)"' + (i === lineas.length - 1 ? ' disabled' : '') + '><i class="fa-solid fa-chevron-down" style="font-size:10px"></i></button></div>'
            : '';
        var etiqueta = l.tipo === 'alquiler' ? '<span class="badge bg-primary me-1">Alquiler</span>' : (l.tipo === 'extra' ? '<span class="badge bg-info text-dark me-1">Extra</span>' : '');
        var unidades = l.tipo === 'alquiler'
            ? '<input type="hidden" name="' + nombre('unidades') + '" value="1"><span class="text-muted">1</span>'
            : '<input type="text" inputmode="decimal" class="form-control form-control-sm text-end pre-campo-linea" data-campo="unidades" data-indice="' + i + '" name="' + nombre('unidades') + '" value="' + preCampo(l.unidades, l.tipo === 'extra' ? 0 : 2) + '"' + bloqueo + '>';
        var dias = l.tipo === 'libre'
            ? '<div class="form-check d-inline-block m-0" title="Se multiplica por los días del alquiler"><input type="checkbox" class="form-check-input pre-por-dia" data-indice="' + i + '" name="' + nombre('por_dia') + '" value="1"' + (l.por_dia ? ' checked' : '') + bloqueo + '> <span class="small pre-dias-linea" data-indice="' + i + '"></span></div>'
            : '<input type="hidden" name="' + nombre('por_dia') + '" value="' + (l.por_dia ? 1 : 0) + '"><span class="small pre-dias-linea" data-indice="' + i + '"></span>';
        var iva = '<select class="form-select form-select-sm pre-campo-linea" data-campo="tipo_iva" data-indice="' + i + '" name="' + nombre('tipo_iva') + '"' + bloqueo + '>' +
            ivas.map(v => '<option value="' + v + '"' + (parseFloat(v) === parseFloat(l.tipo_iva) ? ' selected' : '') + '>' + String(v).replace('.', ',') + ' %</option>').join('') + '</select>';
        cuerpo.append('<tr>' +
            '<td>' + mover + '</td>' +
            '<td><div class="d-flex align-items-center">' + etiqueta + ocultos +
            '<input type="text" class="form-control form-control-sm pre-campo-linea" data-campo="descripcion" data-indice="' + i + '" name="' + nombre('descripcion') + '" maxlength="255" value="' + preTexto(l.descripcion) + '"' + bloqueo + '></div></td>' +
            '<td><input type="text" class="form-control form-control-sm pre-campo-linea" data-campo="comentario" data-indice="' + i + '" name="' + nombre('comentario') + '" maxlength="255" value="' + preTexto(l.comentario) + '"' + bloqueo + '></td>' +
            '<td class="text-end">' + unidades + '</td>' +
            '<td class="text-center">' + dias + '</td>' +
            '<td><input type="text" inputmode="decimal" class="form-control form-control-sm text-end pre-campo-linea" data-campo="precio" data-indice="' + i + '" name="' + nombre('precio') + '" value="' + preCampo(l.precio) + '"' + bloqueo + '></td>' +
            '<td><input type="text" inputmode="decimal" class="form-control form-control-sm text-end pre-campo-linea" data-campo="descuento" data-indice="' + i + '" name="' + nombre('descuento') + '" value="' + preCampo(l.descuento) + '"' + bloqueo + '></td>' +
            '<td>' + iva + '</td>' +
            '<td class="text-end fw-semibold pre-importe-linea" data-indice="' + i + '"></td>' +
            '<td>' + (editable && l.tipo !== 'alquiler' ? '<button type="button" class="btn btn-outline-danger btn-sm" title="Quitar la línea" onclick="quitarLineaPresupuesto(' + i + ')"><i class="fa-solid fa-xmark"></i></button>' : '') + '</td>' +
            '</tr>');
    });
    cuerpo.find('.pre-campo-linea').on('input change', function () {
        var l = lineasPresupuesto()[$(this).data('indice')];
        var campo = $(this).data('campo');
        l[campo] = (campo === 'descripcion' || campo === 'comentario') ? $(this).val() : (preNumero($(this).val()) || 0);
        recalcularPresupuesto();
    });
    cuerpo.find('.pre-por-dia').on('change', function () {
        lineasPresupuesto()[$(this).data('indice')].por_dia = this.checked ? 1 : 0;
        recalcularPresupuesto();
    });

    // Desplegable de extras: los del catálogo que aún no están en el presupuesto.
    var select = $('#pre_nuevo_extra');
    if (select.length) {
        select.find('option:not(:first)').remove();
        var usados = lineas.filter(l => l.tipo === 'extra').map(l => parseInt(l.id_extra, 10));
        (form.data('catalogoExtras') || []).forEach(function (e) {
            if (usados.indexOf(parseInt(e.id_extra, 10)) === -1) {
                select.append($('<option>').val(e.id_extra).text(e.nombre + ' · ' + preEuros(e.precio) + ' ' + (e.modo === 'dia' ? 'por día' : 'por reserva')));
            }
        });
    }
    recalcularPresupuesto();
}

/** Días, importes de cada línea, totales por IVA y km incluidos. */
function recalcularPresupuesto() {
    var dias = diasFormularioPresupuesto();
    $('#pre_dias').val(dias || '—');
    var grupos = {}, base = 0, cuota = 0;
    lineasPresupuesto().forEach(function (l, i) {
        var r = calcularLineaPresupuestoJs(l, dias);
        $('.pre-importe-linea[data-indice="' + i + '"]').text(preEuros(r.base));
        $('.pre-dias-linea[data-indice="' + i + '"]').text(l.por_dia ? (dias || '—') : (l.tipo === 'libre' ? '' : '—'));
        var clave = parseFloat(l.tipo_iva || 0).toFixed(2);
        grupos[clave] = grupos[clave] || {base: 0, cuota: 0};
        grupos[clave].base += r.base;
        grupos[clave].cuota += r.cuota;
        base += r.base;
        cuota += r.cuota;
    });
    var cuerpo = $('#pre_totales tbody').empty();
    Object.keys(grupos).sort((a, b) => b - a).forEach(function (clave) {
        var g = grupos[clave];
        cuerpo.append('<tr><td>' + clave.replace('.', ',') + ' %</td><td>' + preEuros(g.base) + '</td><td>' + preEuros(g.cuota) + '</td><td>' + preEuros(g.base + g.cuota) + '</td></tr>');
    });
    $('#pre_total_base').text(preEuros(base));
    $('#pre_total_cuota').text(preEuros(cuota));
    $('#pre_total').text(preEuros(base + cuota));
    infoKmPresupuesto();
}

function anadirExtraPresupuesto() {
    var id = parseInt($('#pre_nuevo_extra').val(), 10);
    var e = (formularioPresupuesto().data('catalogoExtras') || []).find(x => parseInt(x.id_extra, 10) === id);
    if (!e) {
        return;
    }
    lineasPresupuesto().push({
        tipo: 'extra', id_extra: id, descripcion: e.nombre, comentario: '', por_dia: e.modo === 'dia' ? 1 : 0,
        unidades: 1, precio: parseFloat(e.precio) || 0, descuento: 0, tipo_iva: ivaPorDefectoPresupuesto()
    });
    pintarLineasPresupuesto();
}

function anadirLineaLibrePresupuesto() {
    if (lineasPresupuesto().length >= PRESUPUESTO_CONFIG.lineasMaximas) {
        return;
    }
    lineasPresupuesto().push({tipo: 'libre', id_extra: null, descripcion: '', comentario: '', por_dia: 0, unidades: 1, precio: 0, descuento: 0, tipo_iva: ivaPorDefectoPresupuesto()});
    pintarLineasPresupuesto();
    $('#pre_lineas tr:last input[data-campo="descripcion"]').trigger('focus');
}

/** El IVA de la línea de alquiler (normalmente el general). */
function ivaPorDefectoPresupuesto() {
    var alquiler = lineasPresupuesto().find(l => l.tipo === 'alquiler');
    return alquiler ? alquiler.tipo_iva : 21;
}

function quitarLineaPresupuesto(indice) {
    lineasPresupuesto().splice(indice, 1);
    pintarLineasPresupuesto();
}

function moverLineaPresupuesto(indice, sentido) {
    var lineas = lineasPresupuesto(), destino = indice + sentido;
    if (destino < 0 || destino >= lineas.length) {
        return;
    }
    var l = lineas.splice(indice, 1)[0];
    lineas.splice(destino, 0, l);
    pintarLineasPresupuesto();
}

/* ---------------------------------------------------------------------- */
/* ACCIONES                                                                */
/* ---------------------------------------------------------------------- */

function pintarAccionesPresupuesto(id, form) {
    var caja = $('#acciones_presupuesto').empty();
    var estado = form.data('estado');
    var boton = (clase, icono, texto, accion, titulo) => $('<button type="button" class="btn ' + clase + '"' + (titulo ? ' title="' + titulo + '"' : '') + '>')
        .html('<i class="fa-solid ' + icono + '"></i>' + (texto ? '&nbsp;' + texto : '')).on('click', accion);
    if (estado === 'pendiente') {
        if (PRESUPUESTO_CONFIG.puedeAceptar) {
            caja.append(boton('btn-primary', 'fa-check', 'Aceptar y crear reserva', () => aceptarPresupuesto(id)));
        }
        if (PRESUPUESTO_CONFIG.puedeEditar) {
            caja.append(boton('btn-outline-secondary', 'fa-ban', 'Rechazar', () => cambiarEstadoPresupuesto(id, 'rechazado')));
        }
    } else if (estado === 'rechazado' && PRESUPUESTO_CONFIG.puedeEditar) {
        caja.append(boton('btn-outline-secondary', 'fa-rotate-left', 'Volver a abrir', () => cambiarEstadoPresupuesto(id, 'pendiente')));
    } else if (estado === 'aceptado' && form.data('idReserva') && PRESUPUESTO_CONFIG.puedeVerReservas) {
        caja.append(boton('btn-outline-primary', 'fa-calendar-check', 'Abrir la reserva nº ' + form.data('idReserva'), function () {
            $('#modal_editar_presupuesto').modal('hide');
            modalEditarReserva(form.data('idReserva'));
        }));
    }
    caja.append(boton('btn-outline-dark', 'fa-file-pdf', 'PDF', () => pdfPresupuesto(id)));
    if (PRESUPUESTO_CONFIG.puedeCrear || PRESUPUESTO_CONFIG.puedeEditar) {
        caja.append(boton('btn-outline-primary', 'fa-envelope', 'Enviar por email', () => enviarEmailPresupuestoAbierto(id)));
    }
    if (PRESUPUESTO_CONFIG.puedeBorrar && (estado === 'pendiente' || estado === 'rechazado')) {
        caja.append(boton('btn-outline-danger', 'fa-trash-can', '', () => borrarPresupuesto(id), 'Borrar el presupuesto'));
    }
}

/** PDF: si hay cambios que se pueden guardar, se guardan antes. */
function pdfPresupuesto(id) {
    var url = 'presupuestos/presupuesto_pdf.php?id_presupuesto=' + id;
    if (formularioPresupuesto().attr('data-editable') != 1) {
        window.open(url, '_blank');
        return;
    }
    var ventana = window.open('', '_blank');   // se abre ya para que el navegador no la bloquee
    editarPresupuesto(function () {
        if (ventana) {
            ventana.location = url;
        } else {
            window.open(url, '_blank');
        }
    });
}

/**
 * Aceptar: guarda los cambios, pide el vehículo (entre los libres del tipo en esas fechas)
 * y crea la reserva confirmada.
 */
function aceptarPresupuesto(id) {
    if (!$('#pre_cliente').val()) {
        Swal.fire({
            title: 'El presupuesto no tiene cliente',
            html: 'Para aceptarlo y crear la reserva, elija el cliente en el formulario o pulse <b>Nuevo cliente</b> para darlo de alta.',
            icon: 'info', confirmButtonText: 'Entendido'
        }).then(() => $('#pre_cliente').select2('open'));
        return;
    }
    var seguir = function () {
        var datos = {
            id_tipo_vehiculo: $('#pre_tipo').val() || 0, id_vehiculo: $('#pre_vehiculo').val() || 0,
            fecha_recogida: $('#pre_recogida').val(), fecha_devolucion: $('#pre_devolucion').val()
        };
        $.getJSON('presupuestos/acciones/disponibilidad_presupuesto.php', datos, function (r) {
            if (r.error) {
                Swal.fire({title: r.error, icon: 'error'});
                return;
            }
            var libres = r.libres.slice();
            var elegido = String(datos.id_vehiculo || '');
            if (elegido !== '0' && elegido !== '' && r.vehiculo && r.vehiculo.disponible && !libres.some(v => String(v.id) === elegido)) {
                libres.unshift({id: elegido, text: $('#pre_vehiculo option:selected').text()});
            }
            if (!libres.length) {
                Swal.fire({title: 'No hay vehículo libre', text: 'Ningún vehículo de este tipo está libre en esas fechas. Cambie las fechas o el tipo.', icon: 'error'});
                return;
            }
            var html = '<div class="text-start"><label class="form-label" for="swal_vehiculo_presupuesto">Vehículo de la reserva</label>' +
                '<select id="swal_vehiculo_presupuesto" class="form-select">' +
                libres.map(v => '<option value="' + v.id + '"' + (String(v.id) === elegido ? ' selected' : '') + '>' + preTexto(v.text) + '</option>').join('') +
                '</select><div class="small text-muted mt-2">Se creará una reserva <b>confirmada</b> con los precios, los extras y las demás líneas del presupuesto. ' +
                'El conductor se asigna después, en la reserva.</div>' +
                (elegido && r.vehiculo && !r.vehiculo.disponible ? '<div class="small text-danger mt-2">El vehículo del presupuesto ya no está libre: elija otro.</div>' : '') + '</div>';
            Swal.fire({
                title: 'Aceptar el presupuesto ' + (formularioPresupuesto().data('numero') || ''), html: html, icon: 'question',
                showCancelButton: true, confirmButtonText: 'Aceptar y crear la reserva', cancelButtonText: 'Cancelar', focusConfirm: false,
                preConfirm: () => $('#swal_vehiculo_presupuesto').val()
            }).then(function (res) {
                if (!res.isConfirmed) {
                    return;
                }
                $.ajax({
                    url: 'presupuestos/acciones/aceptar_presupuesto.php', method: 'POST', dataType: 'json',
                    data: {id_presupuesto: id, id_vehiculo: res.value},
                    success: function (resp) {
                        if (!resp.success) {
                            Swal.fire({title: 'No se pudo aceptar', html: preTexto(resp.message), icon: 'error'});
                            return;
                        }
                        $('#modal_editar_presupuesto').modal('hide');
                        refrescarPresupuestos();
                        Swal.fire({
                            title: resp.message, icon: 'success', showCancelButton: PRESUPUESTO_CONFIG.puedeVerReservas,
                            showConfirmButton: PRESUPUESTO_CONFIG.puedeVerReservas, confirmButtonText: 'Abrir la reserva', cancelButtonText: 'Cerrar'
                        }).then(r2 => {
                            if (r2.isConfirmed) {
                                modalEditarReserva(resp.id_reserva);
                            }
                        });
                    },
                    error: xhr => errorAjaxPresupuesto(xhr, 'No se pudo aceptar el presupuesto.')
                });
            });
        });
    };
    // Primero se guardan los cambios del formulario (la reserva se crea con lo guardado).
    if (formularioPresupuesto().attr('data-editable') == 1) {
        editarPresupuesto(seguir);
    } else {
        seguir();
    }
}

function cambiarEstadoPresupuesto(id, estado) {
    Swal.fire({
        title: estado === 'rechazado' ? '¿Rechazar el presupuesto?' : '¿Volver a abrir el presupuesto?',
        text: estado === 'rechazado' ? 'Quedará en el historial. Se puede volver a abrir.' : 'Volverá a estar pendiente y se podrá cambiar.',
        icon: 'question', showCancelButton: true, confirmButtonText: 'Sí', cancelButtonText: 'No'
    }).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        $.ajax({
            url: 'presupuestos/acciones/cambiar_estado_presupuesto.php', method: 'POST', dataType: 'json',
            data: {id_presupuesto: id, estado: estado},
            success: function (resp) {
                Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
                if (resp.success) {
                    refrescarPresupuestos();
                    modalEditarPresupuesto(id);
                }
            },
            error: xhr => errorAjaxPresupuesto(xhr)
        });
    });
}

function borrarPresupuesto(id) {
    Swal.fire({
        title: '¿Borrar el presupuesto?', text: 'Se borra del todo. Para conservarlo en el historial, recházelo.',
        icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, borrar', cancelButtonText: 'No'
    }).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        $.ajax({
            url: 'presupuestos/acciones/borrar_presupuesto.php', method: 'POST', dataType: 'json', data: {id_presupuesto: id},
            success: function (resp) {
                Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
                if (resp.success) {
                    $('#modal_editar_presupuesto').modal('hide');
                    refrescarPresupuestos();
                }
            },
            error: xhr => errorAjaxPresupuesto(xhr, 'No se pudo borrar.')
        });
    });
}

/* ---------------------------------------------------------------------- */
/* PRESUPUESTO SIN CLIENTE Y NUEVO CLIENTE                                 */
/* ---------------------------------------------------------------------- */

/** Los datos de contacto solo se piden mientras el presupuesto no tiene cliente. */
function mostrarContactoPresupuesto() {
    $('#pre_contacto').toggleClass('d-none', !!$('#pre_cliente').val());
}

/**
 * Abre el alta de cliente (con las fotos del DNI y del carné) en otra ventana. Al
 * crearlo, esa ventana llama a clienteCreadoDesdeVentana() y queda vinculado aquí.
 * Los datos de contacto que ya se hayan escrito se pasan al alta.
 */
function nuevoClientePresupuesto() {
    sessionStorage.setItem('nuevo_cliente', true);
    sessionStorage.setItem('nuevo_cliente_datos', JSON.stringify({
        nombre: $.trim($('#pre_contacto_nombre').val() || ''),
        telefono: $.trim($('#pre_contacto_telefono').val() || ''),
        email: $.trim($('#pre_contacto_email').val() || '')
    }));
    var ventana = window.open('inicio.php?page=clientes/listado', '',
        'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
    sessionStorage.removeItem('nuevo_cliente');
    sessionStorage.removeItem('nuevo_cliente_datos');
    if (!ventana) {
        Swal.fire({title: 'El navegador ha bloqueado la ventana', text: 'Permita las ventanas emergentes de esta página e inténtelo de nuevo.', icon: 'warning', confirmButtonText: 'Cerrar'});
    }
}

/** La llama la ventana de clientes al crear uno: se elige en el presupuesto abierto. */
window.clienteCreadoDesdeVentana = function (id, nombre) {
    var select = $('#pre_cliente');
    if (!select.length || select.prop('disabled') || formularioPresupuesto().attr('data-editable') != 1) {
        return;
    }
    select.find('option[value="' + parseInt(id, 10) + '"]').remove();
    select.append(new Option(nombre, id, true, true)).trigger('change');
    $('#pre_avisos_cliente').empty();
    Swal.fire({
        title: 'Cliente vinculado',
        text: nombre + ' ya está elegido en el presupuesto. Pulse Guardar para conservarlo.',
        icon: 'success', confirmButtonText: 'Entendido'
    });
};
/* ---------------------------------------------------------------------- */
/* ENVIAR POR EMAIL                                                        */
/* ---------------------------------------------------------------------- */

/** Desde el presupuesto abierto: si se puede cambiar, se guarda antes (el PDF sale con lo que se ve). */
function enviarEmailPresupuestoAbierto(id) {
    var recargar = () => modalEditarPresupuesto(id);
    if (formularioPresupuesto().attr('data-editable') != 1) {
        emailPresupuesto(id, recargar);
        return;
    }
    editarPresupuesto(() => emailPresupuesto(id, recargar));
}

/**
 * Pregunta a qué email enviarlo (por defecto, el del cliente o el de contacto) y con qué
 * mensaje, y envía el PDF. alTerminar se llama al acabar (enviado o no). aviso: texto
 * previo (p. ej. "Presupuesto creado").
 */
function emailPresupuesto(id, alTerminar, aviso) {
    var terminar = typeof alTerminar === 'function' ? alTerminar : function () {};
    $.post('presupuestos/acciones/enviar_presupuesto.php', {id_presupuesto: id, solo_destinatario: 1}, null, 'json').done(function (d) {
        if (!d.success) {
            Swal.fire({title: d.message, icon: 'error', confirmButtonText: 'Cerrar'}).then(terminar);
            return;
        }
        var envioAnterior = d.fecha_envio
            ? '<div class="small text-muted mb-2">Ya se envió a ' + preTexto(d.email_envio) + ' el ' + preFechaHora(d.fecha_envio) + '.</div>' : '';
        Swal.fire({
            title: 'Enviar el presupuesto ' + preTexto(d.numero),
            html: (aviso ? '<div class="alert alert-success py-1 small">' + preTexto(aviso) + '</div>' : '') + envioAnterior +
                '<div class="text-start">' +
                '<label class="form-label small mb-1" for="swal_email_presupuesto">Email' + (d.nombre ? ' de ' + preTexto(d.nombre) : '') + ':</label>' +
                '<input type="email" id="swal_email_presupuesto" class="form-control mb-2" value="' + preTexto(d.email || '') + '">' +
                '<label class="form-label small mb-1" for="swal_mensaje_presupuesto">Mensaje <small class="text-muted">(opcional, se añade al texto del email)</small>:</label>' +
                '<textarea id="swal_mensaje_presupuesto" class="form-control" rows="3" maxlength="2000"></textarea>' +
                '<div class="small text-muted mt-2"><i class="fa-solid fa-paperclip"></i> Se adjunta el presupuesto en PDF.</div>' +
                '</div>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-paper-plane"></i> Enviar',
            cancelButtonText: 'No enviar',
            showLoaderOnConfirm: true,
            didOpen: () => $('#swal_email_presupuesto').trigger('focus'),
            preConfirm: function () {
                var email = $.trim($('#swal_email_presupuesto').val());
                if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
                    Swal.showValidationMessage('Escriba un email válido.');
                    return false;
                }
                return $.post('presupuestos/acciones/enviar_presupuesto.php', {
                    id_presupuesto: id, email: email, mensaje: $('#swal_mensaje_presupuesto').val()
                }, null, 'json').then(function (r) {
                    if (!r.success) {
                        Swal.showValidationMessage(preTexto(r.message));
                        return false;
                    }
                    return r;
                }, function () {
                    Swal.showValidationMessage('No se pudo enviar el email.');
                    return false;
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then(function (resultado) {
            if (resultado.isConfirmed && resultado.value) {
                refrescarPresupuestos();
                Swal.fire({title: resultado.value.message, icon: 'success', timer: 2000, showConfirmButton: false}).then(terminar);
            } else {
                terminar();
            }
        });
    }).fail(xhr => errorAjaxPresupuesto(xhr, 'No se pudo preparar el envío.'));
}
