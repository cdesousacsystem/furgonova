/*
 * Pestaña de documentación de una ficha (clientes, vehículos...).
 * La página que lo carga define antes la configuración, por ejemplo:
 *   var DOCUMENTACION_FICHA = {acciones: 'clientes/acciones/', parametroId: 'id_cliente', campoId: '#id_cliente'};
 * Endpoints esperados en esa carpeta: listar_directorios, crear_directorio,
 * crear_archivo, borrar_archivo y descargar_archivo (ver includes/documentacion.php).
 */
function documentacionDatos(extra) {
    var datos = {};
    datos[DOCUMENTACION_FICHA.parametroId] = $(DOCUMENTACION_FICHA.campoId).val();
    return $.extend(datos, extra || {});
}

function listarDirectorios(url) {
    return $.ajax({
        url: DOCUMENTACION_FICHA.acciones + 'listar_directorios.php',
        method: 'POST',
        data: documentacionDatos({url: url, _: Date.now()}),
        success: function (response) {
            $('#lista_directorios').html(response);
        }
    });
}

function refrescarDocumentacion(boton) {
    var $icono = $(boton).prop('disabled', true).find('i').addClass('fa-spin');
    listarDirectorios($('#ruta_actual').val() || '').always(function () {
        $(boton).prop('disabled', false);
        $icono.removeClass('fa-spin');
    });
}

function mostrarResultadoDocumentacion(resp) {
    Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', confirmButtonText: 'Ok!'});
    listarDirectorios(resp.url !== undefined && resp.url !== null ? resp.url : ($('#ruta_actual').val() || ''));
}

function errorDocumentacion(xhr) {
    var resp = xhr.responseJSON || {};
    Swal.fire({title: resp.message || 'No se pudo completar la operación.', icon: 'error', confirmButtonText: 'Cerrar'});
}

function crearDirectorio() {
    $.ajax({
        url: DOCUMENTACION_FICHA.acciones + 'crear_directorio.php',
        method: 'POST',
        dataType: 'json',
        data: documentacionDatos({nuevo_directorio: $('#nuevo_directorio').val(), url: $('#ruta_actual').val()}),
        success: function (resp) {
            if (resp.success) {
                $('#nuevo_directorio').val('');
            }
            mostrarResultadoDocumentacion(resp);
        },
        error: errorDocumentacion
    });
}

function crearArchivo() {
    var archivo = $('#nuevo_archivo')[0].files[0];
    if (!archivo) {
        Swal.fire({title: 'Seleccione un archivo.', icon: 'error', confirmButtonText: 'Ok!'});
        return;
    }
    var formData = new FormData();
    formData.append('nuevo_archivo', archivo);
    formData.append(DOCUMENTACION_FICHA.parametroId, $(DOCUMENTACION_FICHA.campoId).val());
    formData.append('url', $('#ruta_actual').val());
    $.ajax({
        url: DOCUMENTACION_FICHA.acciones + 'crear_archivo.php',
        method: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function (resp) {
            if (resp.success) {
                $('#nuevo_archivo').val('');
            }
            mostrarResultadoDocumentacion(resp);
        },
        error: errorDocumentacion
    });
}

function borrarArchivo(url) {
    Swal.fire({
        title: '¿Eliminar "' + url.replace(/\/$/, '').split('/').pop() + '"?',
        text: "¡Esta acción no se puede deshacer!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar'
    }).then(function (result) {
        if (!result.isConfirmed) {
            return;
        }
        $.ajax({
            url: DOCUMENTACION_FICHA.acciones + 'borrar_archivo.php',
            method: 'POST',
            dataType: 'json',
            data: documentacionDatos({url: url}),
            success: mostrarResultadoDocumentacion,
            error: errorDocumentacion
        });
    });
}

function descargarArchivo(url) {
    // Los documentos no son accesibles directamente: se sirven con sesión.
    window.open(DOCUMENTACION_FICHA.acciones + 'descargar_archivo.php?' + $.param(documentacionDatos({url: url})), '_blank');
}
