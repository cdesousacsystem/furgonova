function modalEditarPagoCliente(idPago, idCliente, ventana) {
    if (!ventana) {
        sessionStorage.setItem('id_pago_editar_cliente', idPago);
        sessionStorage.setItem('id_cliente_pago_editar', idCliente);
        const nuevaVentana = window.open('inicio.php?page=clientes/listado', '',
            'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
        sessionStorage.removeItem('id_pago_editar_cliente');
        sessionStorage.removeItem('id_cliente_pago_editar');
        if (!nuevaVentana) {
            Swal.fire({ icon: 'error', text: 'Permite las ventanas emergentes para editar este pago.' });
        }
        return;
    }

    const modal = $('#modal_editar_pago_cliente');
    const cuerpo = $('#body_modal_editar_pago_cliente');
    const titulo = $('#titulo_editar_pago_cliente');
    const botonGuardar = $('#guardar_editar_pago');
    titulo.text('Editar pago');
    cuerpo.text('Cargando pago…');
    botonGuardar.prop('disabled', true);
    modal.modal('show');

    $.ajax({
        url: 'clientes/editar_pago_cliente.php',
        method: 'POST',
        dataType: 'html',
        data: { id_pago: idPago, id_cliente: idCliente }
    }).done(function (html) {
        cuerpo.html(html);
        const formulario = cuerpo.find('#form_editar_pago_cliente');
        if (formulario.length) {
            const datos = formulario[0].dataset;
            titulo.text('Editar pago nº ' + datos.numeroPago + ' [' + datos.paciente + ']');
            iniciarEditorPagoCliente(formulario, modal);
            botonGuardar.prop('disabled', false);
        }
    }).fail(function () {
        cuerpo.text('No se pudo cargar el editor de pagos.');
    });
}

function iniciarEditorPagoCliente(formulario, modal) {
    const botonGuardar = $('#guardar_editar_pago');
    const resultado = $('#resultado_editar_pago');
    const selectorTratamiento = $('#pago_tratamiento');
    const importe = $('#pago_importe_tratamiento');
    const descuento = $('#pago_descuento');
    const debe = $('#pago_debe');
    const paga = $('#pago_paga');
    const centimosCampo = campo => Math.round((campo[0].valueAsNumber || 0) * 100);
    let cargoCentimos = centimosCampo(debe);

    function mostrarPendiente() {
        debe.val(((cargoCentimos - centimosCampo(paga)) / 100).toFixed(2));
    }

    mostrarPendiente();
    paga.on('input', mostrarPendiente);
    debe.on('input', function () {
        cargoCentimos = centimosCampo(debe) + centimosCampo(paga);
    });

    let peticionTratamiento = null;

    function selectorRemoto(elementos, url, placeholder, separable = true) {
        elementos.select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: modal,
            placeholder,
            allowClear: separable,
            ajax: {
                url,
                dataType: 'json',
                delay: 250,
                data: parametros => ({ q: parametros.term || '' }),
                processResults: datos => ({ results: datos })
            }
        });
    }

    function calcularDebe() {
        const base = importe[0].valueAsNumber;
        const porcentaje = descuento[0].valueAsNumber;
        if (Number.isFinite(base) && Number.isFinite(porcentaje) && descuento[0].checkValidity()) {
            const centimos = Math.round(Math.abs(base) * 100);
            const descuentoEnPuntos = Math.round(porcentaje * 100);
            const neto = Math.round(centimos * (10000 - descuentoEnPuntos) / 10000);
            cargoCentimos = Math.sign(base) * neto;
            mostrarPendiente();
        }
    }

    function mostrarResultado(mensaje, exito = false) {
        resultado.text(mensaje).toggleClass('text-danger', !exito).toggleClass('text-success', exito).prop('hidden', false);
    }

    selectorRemoto($('.pago-usuario'), 'usuarios/acciones/select2_usuarios.php', 'Seleccionar usuario');
    selectorRemoto($('#pago_facturacion'), 'clientes/acciones/select2_clientes.php', 'Seleccionar cliente', false);
    selectorRemoto($('#pago_forma_pago'), 'formas_pago/acciones/select2_formas_pago.php', 'Seleccionar forma de pago');
    selectorRemoto(selectorTratamiento, 'tratamientos/acciones/select2_tratamientos.php', 'Buscar tratamiento por nombre o código', false);
    $('#pago_piezas').select2({
        theme: 'bootstrap-5', width: '100%', dropdownParent: modal, placeholder: 'Seleccionar piezas'
    });
    importe.add(descuento).on('input', calcularDebe);

    selectorTratamiento.on('select2:select', function (evento) {
        if (peticionTratamiento) {
            peticionTratamiento.abort();
        }
        botonGuardar.prop('disabled', true);
        resultado.prop('hidden', true);
        peticionTratamiento = $.getJSON('tratamientos/acciones/obtener_detalle_tratamiento.php', { id: evento.params.data.id });
        peticionTratamiento.done(function (tratamiento) {
            if (tratamiento.error) {
                mostrarResultado('No se pudo cargar el tratamiento seleccionado.');
                return;
            }
            $('#pago_codigo_articulo').val(tratamiento.codigo_articulo);
            $('#pago_descripcion').val(tratamiento.descripcion1);
            importe.val(Number(tratamiento.pvp1).toFixed(2));
            calcularDebe();
        }).fail(function (_, estado) {
            if (estado !== 'abort') {
                mostrarResultado('No se pudo cargar el tratamiento seleccionado.');
            }
        }).always(function () {
            peticionTratamiento = null;
            botonGuardar.prop('disabled', false);
        });
    });

    formulario.on('submit', function (evento) {
        evento.preventDefault();
        if (botonGuardar.prop('disabled')) {
            return;
        }
        const datos = new FormData(this);
        datos.set('debe', (cargoCentimos / 100).toFixed(2));
        for (const campo of ['id_colaborador', 'id_auxiliar', 'forma_pago']) {
            datos.set(campo, datos.get(campo) || '0');
        }
        datos.set('piezas', ($('#pago_piezas').val() || []).join(','));
        botonGuardar.prop('disabled', true);
        selectorTratamiento.prop('disabled', true);
        resultado.prop('hidden', true);

        $.ajax({
            url: 'clientes/acciones/pagos_cliente.php',
            method: 'POST',
            data: datos,
            contentType: false,
            processData: false,
            dataType: 'json'
        }).done(function () {
            mostrarResultado('Pago guardado.', true);
            if (window.opener && !window.opener.closed) {
                window.opener.postMessage({ tipo: 'pagoClienteGuardado', cliente: datos.get('id_cliente') }, window.location.origin);
                window.close();
            }
        }).fail(function (xhr) {
            mostrarResultado(xhr.responseJSON?.message || 'No se pudo guardar el pago.');
        }).always(function () {
            botonGuardar.prop('disabled', false);
            selectorTratamiento.prop('disabled', false);
        });
    });

}
