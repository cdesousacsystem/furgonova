/*
 * Pestaña CONDUCTORES de la ficha de cliente (clientes/tabs_editar/tab_conductores.php).
 * Endpoints: clientes/acciones/listar_conductores.php, crear_conductor.php, editar_conductor.php, borrar_conductor.php.
 */
var conductoresCliente = {};

function escaparHtml(valor) {
    return String(valor === null || valor === undefined ? '' : valor)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function fechaDmy(fecha) {
    if (!fecha || fecha === '0000-00-00') {
        return '';
    }
    var partes = fecha.split('-');
    return partes[2] + '/' + partes[1] + '/' + partes[0];
}

function permisoConductores(accion) {
    return $('#panel_conductores').data('puede-' + accion) === 1;
}

function inicializarConductores(modal) {
    $('#conductor_carnet_tipo').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'B, C1...',
        closeOnSelect: false,
        dropdownParent: modal
    });
    cargarConductores();
}

function cargarConductores() {
    var idCliente = $('#id_cliente').val();
    if (!idCliente || !$('#tabla_conductores').length) {
        return null;
    }
    return $.ajax({
        url: 'clientes/acciones/listar_conductores.php',
        method: 'GET',
        dataType: 'json',
        data: {id_cliente: idCliente, _: Date.now()}
    }).done(function (resp) {
        if (!resp.success) {
            $('#tabla_conductores tbody').html('<tr><td colspan="9" class="text-center text-danger">' + escaparHtml(resp.message) + '</td></tr>');
            return;
        }
        renderConductores(resp.data);
    }).fail(function () {
        $('#tabla_conductores tbody').html('<tr><td colspan="9" class="text-center text-danger">No se pudieron cargar los conductores.</td></tr>');
    });
}

function renderConductores(lista) {
    conductoresCliente = {};
    $('#conductores-tab').html('CONDUCTORES' + (lista.length ? ' <span class="badge bg-secondary">' + lista.length + '</span>' : ''));

    if (!lista.length) {
        $('#tabla_conductores tbody').html('<tr><td colspan="9" class="text-center text-muted">Este cliente todavía no tiene conductores.</td></tr>');
        return;
    }

    var estadosCarnet = {
        vigente: ['bg-success', 'Vigente'],
        caduca_pronto: ['bg-warning text-dark', 'Caduca pronto'],
        caducado: ['bg-danger', 'Caducado'],
        sin_datos: ['bg-secondary', 'Sin fecha']
    };
    var filas = lista.map(function (c) {
        conductoresCliente[c.id_conductor] = c;
        var etiquetas = '';
        if (c.principal) {
            etiquetas += ' <span class="badge bg-primary">Principal</span>';
        }
        if (!c.activo) {
            etiquetas += ' <span class="badge bg-secondary">Inactivo</span>';
        }
        var estado = estadosCarnet[c.estado_carnet] || estadosCarnet.sin_datos;
        var caducidad = '<span class="badge ' + estado[0] + '">' + estado[1] + '</span> ' + fechaDmy(c.carnet_fecha_caducidad);
        var antiguedad = c.antiguedad_carnet === null ? '' : c.antiguedad_carnet + (c.antiguedad_carnet === 1 ? ' año' : ' años');
        if (c.antiguedad_carnet !== null && c.antiguedad_carnet < 2) {
            antiguedad = '<span class="text-warning fw-bold" title="Menos de 2 años de carné">' + antiguedad + '</span>';
        }
        var contacto = [c.telefono, c.email].filter(Boolean).map(escaparHtml).join('<br>');
        var acciones = '';
        if (permisoConductores('editar')) {
            acciones += '<button type="button" class="btn btn-sm btn-warning" onclick="editarConductor(' + c.id_conductor + ')"><i class="fa-solid fa-pen-to-square"></i></button> ';
        }
        if (permisoConductores('borrar')) {
            acciones += '<button type="button" class="btn btn-sm btn-danger" onclick="borrarConductor(' + c.id_conductor + ')"><i class="fa-solid fa-trash-can"></i></button>';
        }
        return '<tr class="' + (c.activo ? '' : 'text-muted') + '">' +
            '<td>' + escaparHtml(c.nombre + ' ' + c.apellidos) + etiquetas + '</td>' +
            '<td>' + escaparHtml(c.tipo_documento) + ' ' + escaparHtml(c.documento) + '</td>' +
            '<td>' + (c.edad === null ? '' : c.edad) + '</td>' +
            '<td>' + escaparHtml(c.carnet_tipo) + (c.carnet_numero ? '<br><small>' + escaparHtml(c.carnet_numero) + '</small>' : '') + '</td>' +
            '<td>' + antiguedad + '</td>' +
            '<td>' + caducidad + '</td>' +
            '<td><small>' + contacto + '</small></td>' +
            '<td>' + fotosConductorCelda(c) + '</td>' +
            '<td class="text-end text-nowrap">' + acciones + '</td>' +
            '</tr>';
    });
    $('#tabla_conductores tbody').html(filas.join(''));
}

function rellenarFormularioConductor(c) {
    $('#conductor_id').val(c.id_conductor || 0);
    $('#conductor_nombre').val(c.nombre || '');
    $('#conductor_apellidos').val(c.apellidos || '');
    $('#conductor_tipo_documento').val(c.tipo_documento || 'DNI');
    $('#conductor_documento').val(c.documento || '');
    $('#conductor_nacionalidad').val(c.nacionalidad || '');
    $('#conductor_fecha_nacimiento').val(c.fecha_nacimiento || '');
    $('#conductor_telefono').val(c.telefono || '');
    $('#conductor_email').val(c.email || '');
    $('#conductor_carnet_numero').val(c.carnet_numero || '');
    $('#conductor_carnet_tipo').val(c.carnet_tipo ? c.carnet_tipo.split(',') : ['B']).trigger('change');
    $('#conductor_carnet_fecha_expedicion').val(c.carnet_fecha_expedicion || '');
    $('#conductor_carnet_fecha_caducidad').val(c.carnet_fecha_caducidad || '');
    $('#conductor_principal').prop('checked', !!c.principal);
    $('#conductor_activo').prop('checked', c.activo === undefined ? true : !!c.activo);
    $('#conductor_obs').val(c.obs || '');
    pintarFotosActualesConductor(c);
    actualizarFotosConductor();
}

function abrirFormularioConductor(titulo) {
    $('#titulo_conductor').text(titulo);
    $('#card_conductor').removeClass('d-none');
    $('#conductor_nombre').trigger('focus');
}

function nuevoConductor() {
    rellenarFormularioConductor({});
    abrirFormularioConductor('Nuevo conductor');
}

function editarConductor(id) {
    var conductor = conductoresCliente[id];
    if (!conductor) {
        return;
    }
    rellenarFormularioConductor(conductor);
    abrirFormularioConductor('Editar conductor: ' + conductor.nombre + ' ' + conductor.apellidos);
}

function cerrarFormularioConductor() {
    $('#card_conductor').addClass('d-none');
    rellenarFormularioConductor({});
}

/** Rellena el formulario con los datos generales del cliente (cuando él mismo conduce). */
function copiarClienteAConductor() {
    var tipoDocumento = $('#tipo_documento_e').val();
    if (tipoDocumento === 'CIF') {
        Swal.fire({
            title: 'El cliente es una empresa',
            text: 'Un conductor tiene que ser una persona. Añada los datos de quien vaya a conducir.',
            icon: 'info',
            confirmButtonText: 'Cerrar'
        });
        return;
    }
    var documento = $('#nif_e').val();
    $('#conductor_nombre').val($('#nombre_e').val());
    $('#conductor_apellidos').val($('#apellidos_e').val());
    $('#conductor_tipo_documento').val(tipoDocumento || 'DNI');
    $('#conductor_documento').val(documento);
    $('#conductor_nacionalidad').val($('#nacionalidad_e').val());
    $('#conductor_fecha_nacimiento').val($('#fecha_nacimiento_e').val());
    $('#conductor_telefono').val($('#movil_e').val() || $('#telefono_e').val());
    $('#conductor_email').val($('#email_e').val());
    // En el carné español el número coincide con el DNI/NIE.
    if (!$('#conductor_carnet_numero').val() && (tipoDocumento === 'DNI' || tipoDocumento === 'NIE')) {
        $('#conductor_carnet_numero').val(documento);
    }
    actualizarFotosConductor();
    if ($('#card_conductor').hasClass('d-none')) {
        abrirFormularioConductor('Nuevo conductor');
    }
}

function guardarConductor() {
    var datos = {
        id_conductor: $('#conductor_id').val(),
        id_cliente: $('#id_cliente').val(),
        nombre: $('#conductor_nombre').val(),
        apellidos: $('#conductor_apellidos').val(),
        tipo_documento: $('#conductor_tipo_documento').val(),
        documento: $('#conductor_documento').val(),
        nacionalidad: $('#conductor_nacionalidad').val(),
        fecha_nacimiento: $('#conductor_fecha_nacimiento').val(),
        telefono: $('#conductor_telefono').val(),
        email: $('#conductor_email').val(),
        carnet_numero: $('#conductor_carnet_numero').val(),
        carnet_tipo: ($('#conductor_carnet_tipo').val() || []).join(','),
        carnet_fecha_expedicion: $('#conductor_carnet_fecha_expedicion').val(),
        carnet_fecha_caducidad: $('#conductor_carnet_fecha_caducidad').val(),
        principal: $('#conductor_principal').is(':checked') ? 1 : 0,
        activo: $('#conductor_activo').is(':checked') ? 1 : 0,
        obs: $('#conductor_obs').val()
    };

    if (!$.trim(datos.nombre) || !$.trim(datos.apellidos) || !$.trim(datos.documento)) {
        Swal.fire({title: 'Rellene el nombre, los apellidos y el documento del conductor.', icon: 'error', confirmButtonText: 'Cerrar'});
        return;
    }

    // Con las fotos del DNI y del carné (conductor_foto_<clave>).
    var formData = new FormData();
    $.each(datos, function (campo, valor) {
        formData.append(campo, valor === null || valor === undefined ? '' : valor);
    });
    $('#fotos_identidad_conductor input[type=file]').each(function () {
        if (this.files && this.files[0]) {
            formData.append(this.id, this.files[0]);
        }
    });

    var esCliente = conductorEsElClienteFormulario();
    var boton = $('#btn_guardar_conductor').prop('disabled', true);
    $.ajax({
        url: parseInt(datos.id_conductor, 10) > 0 ? 'clientes/acciones/editar_conductor.php' : 'clientes/acciones/crear_conductor.php',
        method: 'POST',
        dataType: 'json',
        data: formData,
        processData: false,
        contentType: false
    }).done(function (resp) {
        if (resp.success) {
            Swal.fire({title: resp.message, icon: 'success', timer: 1500, showConfirmButton: false});
            cerrarFormularioConductor();
            cargarConductores();
            if (esCliente && typeof refrescarFotosFicha === 'function') {
                refrescarFotosFicha(); // las fotos subidas aquí son las del cliente
            }
            if (typeof window.opener !== 'undefined' && window.opener !== null && typeof window.opener.refrescarTabla === 'function') {
                window.opener.refrescarTabla();
            }
        } else {
            Swal.fire({title: resp.message, icon: 'error', confirmButtonText: 'Cerrar'});
        }
    }).fail(function (xhr) {
        var resp = xhr.responseJSON || {};
        Swal.fire({title: resp.message || 'No se pudo guardar el conductor.', icon: 'error', confirmButtonText: 'Cerrar'});
    }).always(function () {
        boton.prop('disabled', false);
    });
}

function borrarConductor(id) {
    var conductor = conductoresCliente[id];
    if (!conductor) {
        return;
    }
    Swal.fire({
        title: '¿Borrar a ' + conductor.nombre + ' ' + conductor.apellidos + ' como conductor?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, borrar',
        cancelButtonText: 'No'
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }
        $.ajax({
            url: 'clientes/acciones/borrar_conductor.php',
            method: 'POST',
            dataType: 'json',
            data: {id_conductor: id, id_cliente: $('#id_cliente').val()}
        }).done(function (resp) {
            Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', timer: resp.success ? 1500 : undefined});
            if (resp.success && String($('#conductor_id').val()) === String(id)) {
                cerrarFormularioConductor();
            }
            cargarConductores();
            if (resp.success && typeof window.opener !== 'undefined' && window.opener !== null && typeof window.opener.refrescarTabla === 'function') {
                window.opener.refrescarTabla();
            }
        }).fail(function (xhr) {
            var resp = xhr.responseJSON || {};
            Swal.fire({title: resp.message || 'No se pudo borrar el conductor.', icon: 'error', confirmButtonText: 'Cerrar'});
        });
    });
}

/* ------------------------------------------------------------------ */
/* FOTOS DEL DNI Y DEL CARNÉ (alta, ficha y conductores)               */
/* ------------------------------------------------------------------ */

/**
 * Muestra u oculta el bloque de fotos según el tipo de documento: una empresa (CIF)
 * no tiene, y el pasaporte no tiene trasera (no se marca como obligatoria).
 */
function actualizarFotosIdentidad(selector, tipoDocumento, sinObligatorias) {
    var bloque = $(selector);
    tipoDocumento = String(tipoDocumento || 'DNI').toUpperCase();
    bloque.toggleClass('d-none', tipoDocumento === 'CIF');
    bloque.find('[data-foto-identidad]').each(function () {
        var clave = $(this).data('foto-identidad');
        var obligatoria = !sinObligatorias && (clave !== 'dni_trasera' || tipoDocumento === 'DNI' || tipoDocumento === 'NIE');
        $(this).find('.foto-requerida').toggleClass('d-none', !obligatoria);
    });
}

/** ¿El conductor del formulario es el propio cliente? (mismo documento que el de la ficha) */
function conductorEsElClienteFormulario() {
    var normalizar = function (valor) { return String(valor || '').toUpperCase().replace(/[^A-Z0-9]/g, ''); };
    var documento = normalizar($('#conductor_documento').val());
    return documento !== '' && documento === normalizar($('#nif_e').val());
}

function actualizarFotosConductor() {
    var esCliente = conductorEsElClienteFormulario();
    actualizarFotosIdentidad('#fotos_identidad_conductor', $('#conductor_tipo_documento').val(), esCliente || !$('#conductor_activo').is(':checked'));
    $('#conductor_fotos_ayuda').html(esCliente
        ? '<span class="text-success"><i class="fa-solid fa-user-check"></i> El conductor es el propio cliente: se usan las fotos de la pestaña GENERAL.</span> Si sube alguna aquí, sustituye a la del cliente.'
        : 'Foto o PDF de cada cara. El conductor no es el cliente: hay que subir sus propias fotos.');
}

/** Enlaces "Ver la actual" de las fotos del conductor que se está editando. */
function pintarFotosActualesConductor(c) {
    var url = 'clientes/acciones/ver_foto_identidad.php?id_cliente=' + encodeURIComponent($('#id_cliente').val())
        + (c.es_cliente ? '' : '&id_conductor=' + encodeURIComponent(c.id_conductor));
    $('#fotos_identidad_conductor [data-foto-identidad]').each(function () {
        var clave = $(this).data('foto-identidad');
        $(this).find('input[type=file]').val('');
        $(this).find('.foto-actual').html(c.fotos && c.fotos[clave]
            ? '<a href="' + url + '&clave=' + clave + '" target="_blank" class="text-success"><i class="fa-solid fa-circle-check"></i> Ver la actual</a>'
              + (c.es_cliente ? ' <span class="text-muted">(del cliente)</span>' : '')
            : '');
    });
}

/** Celda "Fotos" de la tabla de conductores: completas, del cliente o las que faltan. */
function fotosConductorCelda(c) {
    var faltan = c.fotos_faltan || [];
    if (faltan.length) {
        var nombres = {dni_frontal: 'DNI frontal', dni_trasera: 'DNI trasera', carnet_frontal: 'carné frontal', carnet_trasera: 'carné trasera'};
        return '<span class="badge bg-warning text-dark" title="Faltan: ' + escaparHtml(faltan.map(function (k) { return nombres[k] || k; }).join(', ')) + '">'
            + '<i class="fa-solid fa-triangle-exclamation"></i> Faltan ' + faltan.length + '</span>';
    }
    return '<span class="badge bg-success"><i class="fa-solid fa-id-card"></i> ' + (c.es_cliente ? 'Las del cliente' : 'Completas') + '</span>';
}

/**
 * Vuelve a pintar el bloque de fotos de la pestaña GENERAL (tras subirlas al guardar
 * el cliente o desde un conductor que es el propio cliente).
 */
function refrescarFotosFicha() {
    var idCliente = $('#id_cliente').val();
    if (!idCliente || !$('#fotos_identidad_ficha').length) {
        return;
    }
    $.getJSON('clientes/acciones/listar_fotos_identidad.php', {id_cliente: idCliente, _: Date.now()}, function (resp) {
        if (!resp.success) {
            return;
        }
        var url = 'clientes/acciones/ver_foto_identidad.php?id_cliente=' + encodeURIComponent(idCliente);
        $('#fotos_identidad_ficha [data-foto-identidad]').each(function () {
            var clave = $(this).data('foto-identidad');
            $(this).find('input[type=file]').val('');
            $(this).find('.foto-actual').html(resp.fotos[clave]
                ? '<a href="' + url + '&clave=' + clave + '" target="_blank" class="text-success"><i class="fa-solid fa-circle-check"></i> Ver la actual</a> <span class="text-muted">(suba otra para cambiarla)</span>'
                : '');
        });
        $('#fotos_identidad_ficha .aviso-fotos-faltan').toggleClass('d-none', !resp.faltan.length);
    });
}
