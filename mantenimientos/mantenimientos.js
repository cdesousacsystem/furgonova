/*
 * Mantenimientos: modales de alta y de edición y utilidades de presentación.
 * Lo carga mantenimientos/modal_mantenimiento.php, que define ESTADOS_MANTENIMIENTO
 * y MANTENIMIENTO_CONFIG. Cada página asigna MANTENIMIENTO_CONFIG.alGuardar(resp),
 * que recibe la respuesta de guardar o borrar (incluye resp.vehiculo con
 * km_actuales, estado y fecha_itv ya actualizados).
 */

function mantTexto(valor) {
    return $('<div>').text(valor === null || valor === undefined ? '' : valor).html();
}

function mantFecha(fecha) {
    if (!fecha) {
        return '';
    }
    var p = String(fecha).substring(0, 10).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : fecha;
}

function mantKm(km) {
    return km === null || km === undefined || km === '' ? '' : parseInt(km, 10).toLocaleString('es-ES') + ' km';
}

function mantEuros(valor) {
    return valor === null || valor === undefined || valor === '' ? '' :
        parseFloat(valor).toLocaleString('es-ES', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' €';
}

function badgeEstadoMantenimiento(estado) {
    var e = ESTADOS_MANTENIMIENTO[estado] || [estado, 'bg-light text-dark'];
    return '<span class="badge ' + e[1] + '">' + mantTexto(e[0]) + '</span>';
}

/** Celda "Próximo": fecha y/o km del siguiente. */
function celdaProximoMantenimiento(m) {
    var partes = [];
    if (m.proxima_fecha) {
        partes.push(mantFecha(m.proxima_fecha));
    }
    if (m.proximo_km) {
        partes.push(mantKm(m.proximo_km));
    }
    return partes.length ? partes.join('<br>') : '<span class="text-muted">—</span>';
}

/** Badge de un aviso de vencimiento (lista de vencimientos). */
function badgeAviso(aviso) {
    if (aviso.programado) {
        return '<span class="badge bg-info text-dark">Programado</span>';
    }
    return aviso.estado === 'vencido'
        ? '<span class="badge bg-danger">Vencido</span>'
        : '<span class="badge bg-warning text-dark">Próximo</span>';
}

/**
 * CREAR. Abre el modal de alta. opciones:
 *   {id_vehiculo, id_tipo_mantenimiento, fijar_vehiculo, estado, descripcion, fecha_inicio}
 */
function modalNuevoMantenimiento(opciones) {
    opciones = opciones || {};
    $.ajax({
        url: 'mantenimientos/body_crear_mantenimiento.php',
        method: 'POST',
        data: {
            id_vehiculo: opciones.id_vehiculo || 0,
            id_tipo_mantenimiento: opciones.id_tipo_mantenimiento || 0,
            fijar_vehiculo: opciones.fijar_vehiculo ? 1 : 0
        },
        success: function (html) {
            $('#body_modal_nuevo_mantenimiento').html(html);
            if (opciones.estado) {
                $('#mant_estado').val(opciones.estado);
            }
            if (opciones.descripcion) {
                $('#mant_descripcion').val(opciones.descripcion);
            }
            if (opciones.fecha_inicio) {
                $('#mant_fecha_inicio').val(opciones.fecha_inicio); // desde el calendario de la flota
            }
            prepararFormularioMantenimiento($('#modal_nuevo_mantenimiento'));
        },
        error: errorAbrirMantenimiento
    });
}

/** EDITAR. Abre el modal de edición de un mantenimiento. */
function modalEditarMantenimiento(id) {
    $.ajax({
        url: 'mantenimientos/body_editar_mantenimiento.php',
        method: 'POST',
        data: {id_mantenimiento: id},
        success: function (html) {
            $('#body_modal_editar_mantenimiento').html(html);
            $('#btn_modal_editar_mantenimiento').toggle(MANTENIMIENTO_CONFIG.puedeEditar);
            prepararFormularioMantenimiento($('#modal_editar_mantenimiento'));
        },
        error: errorAbrirMantenimiento
    });
}

function errorAbrirMantenimiento(xhr) {
    Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo abrir el mantenimiento.', icon: 'error'});
}

/** Selectores, rótulos y avisos del formulario recién cargado; muestra el modal. */
function prepararFormularioMantenimiento(modal) {
    if ($('#mant_vehiculo').is('select')) {
        $('#mant_vehiculo').select2({
            theme: 'bootstrap-5', dropdownParent: modal, width: '100%', placeholder: 'Matrícula, marca o modelo',
            ajax: {
                url: 'vehiculos/acciones/select2_vehiculos.php', dataType: 'json', delay: 250,
                data: params => ({q: params.term || '', incluir_bajas: 1}),
                processResults: data => ({results: data})
            }
        }).on('select2:select', function (e) {
            $(this).find('option:selected').attr('data-km', e.params.data.km_actuales);
            actualizarKmVehiculoMantenimiento();
        });
    }
    $('#mant_taller').select2({
        theme: 'bootstrap-5', dropdownParent: modal, width: '100%', allowClear: true, placeholder: 'Sin taller',
        ajax: {
            url: 'proveedores/acciones/select2_proveedores.php', dataType: 'json', delay: 250,
            data: params => ({q: params.term || ''}),
            processResults: data => ({results: data})
        }
    });
    cambiarEstadoMantenimiento();
    actualizarKmVehiculoMantenimiento();
    modal.modal('show');
}

// Encima de otro modal (la ficha del vehículo) el fondo debe tapar también la ficha.
$(document).on('shown.bs.modal', '#modal_nuevo_mantenimiento, #modal_editar_mantenimiento', function () {
    $('.modal-backdrop').last().css('z-index', 1060);
    $(this).css('z-index', 1065);
});
// Los dos formularios usan los mismos id: al cerrar un modal se vacía para que no se repitan.
$(document).on('hidden.bs.modal', '#modal_nuevo_mantenimiento, #modal_editar_mantenimiento', function () {
    $(this).find('.modal-body').empty();
});

function kmActualesVehiculoMantenimiento() {
    var campo = $('#mant_vehiculo');
    var km = campo.is('select') ? campo.find('option:selected').attr('data-km') : campo.attr('data-km');
    return km === undefined || km === '' ? null : parseInt(km, 10);
}

function actualizarKmVehiculoMantenimiento() {
    var km = kmActualesVehiculoMantenimiento();
    $('#mant_km').attr('placeholder', km === null ? '' : 'Actuales: ' + km.toLocaleString('es-ES'));
    sugerirProximoMantenimiento();
}

/** Rótulos de las fechas según el estado. */
function cambiarEstadoMantenimiento() {
    var estado = $('#mant_estado').val();
    var rotulos = {
        programado: ['Fecha prevista', 'Fin previsto:'],
        en_curso: ['Entrada en taller', 'Salida prevista:'],
        realizado: ['Fecha', 'Fecha de fin:']
    }[estado] || ['Fecha', 'Fecha de fin:'];
    $('#etiqueta_fecha_inicio').html(rotulos[0] + '<span class="required">*</span>:');
    $('#etiqueta_fecha_fin').text(rotulos[1]);
    sugerirProximoMantenimiento();
}

/** Explica qué pasará al guardar: cálculo del próximo, ITV, estado del vehículo. */
function sugerirProximoMantenimiento() {
    var tipo = $('#mant_tipo option:selected');
    var estado = $('#mant_estado').val();
    var notas = [];
    if (estado === 'en_curso') {
        notas.push('Mientras esté en curso, el vehículo figurará <b>En taller</b>.');
    }
    if (estado === 'realizado') {
        var intervaloMeses = parseInt(tipo.data('meses'), 10);
        var intervaloKm = parseInt(tipo.data('km'), 10);
        var calculo = [];
        var referencia = $('#mant_fecha_fin').val() || $('#mant_fecha_inicio').val();
        if (!$('#mant_proxima_fecha').val() && intervaloMeses && referencia) {
            var f = new Date(referencia + 'T00:00:00');
            var dia = f.getDate();
            f.setMonth(f.getMonth() + intervaloMeses);
            if (f.getDate() !== dia) {
                f.setDate(0);
            }
            calculo.push('fecha ' + f.toLocaleDateString('es-ES', {day: '2-digit', month: '2-digit', year: 'numeric'}));
        }
        var km = parseInt(String($('#mant_km').val()).replace(/\D/g, ''), 10);
        if (!$('#mant_proximo_km').val() && intervaloKm && km) {
            calculo.push((km + intervaloKm).toLocaleString('es-ES') + ' km');
        }
        if (calculo.length) {
            notas.push('Si deja vacío el próximo, se calculará: <b>' + calculo.join(' · ') + '</b>.');
        }
        if (tipo.data('itv') == 1) {
            notas.push('Es la ITV: la próxima fecha pasará a ser la <b>fecha de ITV</b> del vehículo.');
        }
        notas.push('Los km del vehículo se actualizarán si estos son mayores.');
    }
    $('#mant_sugerencia').html(notas.join(' '));
}

function validarFormularioMantenimiento() {
    if (!$('#mant_vehiculo').val()) {
        Swal.fire({title: 'Elija el vehículo.', icon: 'error', confirmButtonText: 'Cerrar'});
        return false;
    }
    if (!$('#mant_tipo').val() && !$.trim($('#mant_descripcion').val())) {
        Swal.fire({title: 'Indique el tipo de mantenimiento o una descripción.', icon: 'error', confirmButtonText: 'Cerrar'});
        return false;
    }
    return true;
}

function enviarFormularioMantenimiento(url, formulario, modal) {
    $.ajax({
        url: url,
        method: 'POST',
        dataType: 'json',
        data: formulario.serialize(),
        success: function (resp) {
            if (!resp.success) {
                Swal.fire({title: resp.message, icon: 'error', confirmButtonText: 'Cerrar'});
                return;
            }
            modal.modal('hide');
            Swal.fire({title: resp.message, icon: 'success', timer: 1500, showConfirmButton: false});
            MANTENIMIENTO_CONFIG.alGuardar(resp);
        },
        error: function (xhr) {
            Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo guardar.', icon: 'error'});
        }
    });
}

/** CREAR: guarda el alta. */
function guardarMantenimiento() {
    if (validarFormularioMantenimiento()) {
        enviarFormularioMantenimiento('mantenimientos/acciones/crear_mantenimiento.php', $('#form_crear_mantenimiento'), $('#modal_nuevo_mantenimiento'));
    }
}

/** EDITAR: guarda los cambios. */
function editarMantenimiento() {
    if (validarFormularioMantenimiento()) {
        enviarFormularioMantenimiento('mantenimientos/acciones/editar_mantenimiento.php', $('#form_editar_mantenimiento'), $('#modal_editar_mantenimiento'));
    }
}

/** BORRAR */
function borrarMantenimiento(id) {
    Swal.fire({
        title: '¿Borrar este mantenimiento?',
        text: 'Los km y la fecha de ITV que ya se aplicaron al vehículo no se deshacen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, borrar',
        cancelButtonText: 'No'
    }).then(function (r) {
        if (!r.isConfirmed) {
            return;
        }
        $.ajax({
            url: 'mantenimientos/acciones/borrar_mantenimiento.php',
            method: 'POST',
            dataType: 'json',
            data: {id_mantenimiento: id},
            success: function (resp) {
                Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
                if (resp.success) {
                    MANTENIMIENTO_CONFIG.alGuardar(resp);
                }
            },
            error: function (xhr) {
                Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo borrar.', icon: 'error'});
            }
        });
    });
}
