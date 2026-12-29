<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title" style="margin: 0;">Listado de clientes</h5>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div id="btn_visibilidad" class="mb-0"></div>
                <button class="btn btn-primary" onclick="reorganizarTabla()" title="Reiniciar preferencias de la tabla">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
                <?php if (comprobarPermiso('crear_cliente')): ?>
                    <button class="btn btn-warning" onclick="modalExportar()"><i class="fa-solid fa-file-export"></i>&nbsp;Exportar</button>
                    <button class="btn btn-info" onclick="modalImportar()"><i class="fa-solid fa-file-import"></i>&nbsp;Importar</button>
                    <button class="btn btn-success" onclick="sessionStorage.setItem('nuevo_cliente', true); modalNuevoCliente(false)">
                        <i class="fa-solid fa-plus"></i>&nbsp;Nuevo cliente
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <table id="tabla_clientes" class="table table-striped">
        </table>
    </div>
</div>

<!-- Modal Crear Cliente (se abre en una ventana aparte) -->
<div class="modal" id="modal_nuevo_cliente" tabindex="-1" aria-labelledby="titulo_nuevo_cliente" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_nuevo_cliente">Nuevo cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_cliente"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();">
                        <i class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, true)">
                        <i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ficha de Cliente (se abre en una ventana aparte) -->
<div class="modal" id="modal_editar_cliente" tabindex="-1" aria-labelledby="titulo_editar_cliente" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_editar_cliente">Cliente [<span id="nombre_cliente"></span>]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_cliente"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();">
                        <i class="fa-solid fa-xmark"></i>&nbsp;Cerrar
                    </button>
                    <?php if (comprobarPermiso('editar_cliente')): ?>
                        <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)">
                            <i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar cliente
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Exportar -->
<div class="modal" id="modal_exportar" tabindex="-1" aria-labelledby="titulo_exportar" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_exportar">Exportar clientes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_exportar"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn-exportar" onclick="exportarDatos(event)"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Exportar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Importar -->
<div class="modal" id="modal_importar" tabindex="-1" aria-labelledby="titulo_importar" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_importar">Importar clientes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="body_modal_importar"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" id="btn-importar" onclick="importarDatos(event)"><i class="fa-solid fa-floppy-disk"></i>&nbsp;Importar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!--
    Facturación (Fase 5): las pestañas de ventas, deudas y pagos, el modal de editar
    pago (clientes/editar_pago_cliente.js, clientes/pagos_cliente.js) y las acciones
    de presupuesto/factura desde el cliente se retiraron de esta pantalla en la Fase 1.
    Su versión anterior está en el commit 5842d79.
-->
<script src="clientes/conductores.js?v=<?php echo filemtime(__DIR__ . '/conductores.js'); ?>"></script>
<script>
    var table = $('#tabla_clientes');
    var ventanasAbiertas = [];
    var PUEDE_BORRAR_CLIENTE = <?php echo comprobarPermiso('borrar_cliente') ? 'true' : 'false'; ?>;
    var OPCIONES_VENTANA_FICHA = 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800';

    $(document).ready(function () {
        iniciarTabla();

        // La ficha y el alta se abren en una ventana nueva que vuelve a cargar esta
        // página; sessionStorage le dice qué tiene que mostrar.
        const idCliente = sessionStorage.getItem('id_cliente');
        const tabInicial = sessionStorage.getItem('abrir_tab_cliente');
        const nuevoCliente = sessionStorage.getItem('nuevo_cliente');
        sessionStorage.removeItem('id_cliente');
        sessionStorage.removeItem('abrir_tab_cliente');
        sessionStorage.removeItem('nuevo_cliente');

        if (idCliente) {
            modalEditarCliente(idCliente, true, tabInicial);
        } else if (nuevoCliente) {
            modalNuevoCliente(true);
        }

        obtenerPreferenciasColumnas(table.DataTable());
        table.on('column-reorder.dt column-visibility.dt', function () {
            guardarPreferenciasColumnas(table.DataTable());
        });
    });

    /* ------------------------------------------------------------------ */
    /* LISTADO                                                             */
    /* ------------------------------------------------------------------ */
    function enlaceWhatsapp(movil) {
        var numero = String(movil || '').replace(/\D/g, '');
        if (!numero) {
            return '';
        }
        if (numero.length === 9) {
            numero = '34' + numero; // móvil español sin prefijo
        }
        return ' <a title="Abrir WhatsApp" href="https://wa.me/' + numero + '" target="_blank" rel="noopener" onclick="event.stopPropagation();">' +
            '<img src="img/whatsapp.jpg" width="20" alt="WhatsApp"></a>';
    }

    function iniciarTabla() {
        table.DataTable({
            processing: true,
            serverSide: true,
            ajax: "clientes/acciones/listar_clientes.php",
            colReorder: true,
            order: [[0, 'asc']],
            columns: [
                {data: "nombre", name: "nombre", title: "Nombre", render: $.fn.dataTable.render.text()},
                {data: "apellidos", name: "apellidos", title: "Apellidos", render: $.fn.dataTable.render.text()},
                {
                    data: "cif", name: "cif", title: "Documento",
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return data;
                        }
                        return data ? '<small class="text-muted">' + escaparHtml(row.tipo_documento) + '</small> ' + escaparHtml(data) : '';
                    }
                },
                {data: "direccion", name: "direccion", title: "Dirección", render: $.fn.dataTable.render.text()},
                {data: "poblacion", name: "poblacion", title: "Población", render: $.fn.dataTable.render.text()},
                {data: "telefono", name: "telefono", title: "Teléfono", render: $.fn.dataTable.render.text()},
                {
                    data: "movil", name: "movil", title: "Móvil",
                    render: function (data, type) {
                        if (type !== 'display') {
                            return data;
                        }
                        return data ? '<span style="white-space:nowrap;">' + escaparHtml(data) + enlaceWhatsapp(data) + '</span>' : '';
                    }
                },
                {data: "email", name: "email", title: "Email", render: $.fn.dataTable.render.text()},
                {
                    data: "num_conductores", name: "num_conductores", title: "Conductores", searchable: false,
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return data;
                        }
                        var numero = parseInt(data || 0, 10);
                        var insignia = numero > 0
                            ? '<span class="badge bg-primary">' + numero + '</span>'
                            : '<span class="badge bg-light text-muted border" title="Sin conductores activos">0</span>';
                        if (row.bloquear_ventas === 's') {
                            insignia += ' <span class="badge bg-danger" title="Reservas bloqueadas">Bloqueado</span>';
                        }
                        return insignia;
                    }
                },
                {
                    data: "codigo_cliente", name: "codigo_cliente", title: "Acciones", orderable: false, searchable: false,
                    render: function (data) {
                        var id = parseInt(data, 10);
                        return '<div style="display: flex; gap: 5px;">' +
                            '<button class="btn btn-warning" onclick="modalEditarCliente(' + id + ', false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>' +
                            '<button class="btn btn-info" title="Conductores" onclick="modalEditarCliente(' + id + ', false, \'conductores\')"><i class="fa-solid fa-id-card"></i></button>' +
                            (PUEDE_BORRAR_CLIENTE ? '<button class="btn btn-danger" onclick="borrarCliente(' + id + ')"><i class="fa-solid fa-trash-can"></i> Borrar</button>' : '') +
                            '</div>';
                    }
                }
            ],
            language: {
                sProcessing: "Procesando...",
                sLengthMenu: "Mostrar _MENU_ registros",
                sZeroRecords: "No se encontraron resultados",
                sEmptyTable: "Ningún cliente registrado",
                sInfo: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                sInfoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                sInfoFiltered: "(filtrado de un total de _MAX_ registros)",
                sSearch: "Buscar:",
                sInfoThousands: ",",
                sLoadingRecords: "Cargando...",
                oPaginate: {sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior"},
                oAria: {
                    sSortAscending: ": Activar para ordenar la columna de manera ascendente",
                    sSortDescending: ": Activar para ordenar la columna de manera descendente"
                },
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            },
            dom: "<'row'<'col-sm-12 col-md-10'l><'col-sm-12 col-md-2 text-end'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 text-end mt-2'p>>",
            buttons: ['colvis'],
            initComplete: function () {
                table.DataTable().buttons().container().appendTo('#btn_visibilidad');
            }
        });

        $('#tabla_clientes tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });
        $('#tabla_clientes tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data();
            if (data) {
                modalEditarCliente(data.codigo_cliente, false);
            }
        });
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload(null, false);
    }

    /* ------------------------------------------------------------------ */
    /* FICHA                                                               */
    /* ------------------------------------------------------------------ */
    function actualizarListadoFichaCliente(tipoListado, boton) {
        const $boton = $(boton);
        const $icono = $boton.find('i');
        $boton.prop('disabled', true);
        $icono.addClass('fa-spin');

        let peticion = null;
        if (tipoListado === 'documentacion') {
            peticion = listarDirectorios($('#ruta_actual').val() || '');
        } else if (tipoListado === 'conductores') {
            peticion = cargarConductores();
        }

        const finalizar = function () {
            $boton.prop('disabled', false);
            $icono.removeClass('fa-spin');
        };
        if (peticion && typeof peticion.always === 'function') {
            peticion.always(finalizar);
        } else {
            finalizar();
        }
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();
        var sufijo = nuevo ? '' : '_e';
        if ($.trim($('#nombre' + sufijo).val()) === '') {
            Swal.fire({title: 'El nombre del cliente es obligatorio.', icon: 'error', confirmButtonText: 'Cerrar'});
            return;
        }
        if (nuevo) {
            guardarCliente();
        } else {
            editarCliente();
        }
    }

    function select2Remoto(select, url, modal) {
        select.select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: select.data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {q: params.term};
                },
                processResults: function (data) {
                    return {results: data};
                },
                cache: true
            }
        });
    }

    /** Pone en un select2 remoto la opción guardada (id) pidiendo su texto al servidor. */
    function select2Preseleccionar(select, url, id) {
        if (!id || id === '0') {
            return;
        }
        $.ajax({url: url, data: {id: id}, dataType: 'json'}).done(function (data) {
            if (!data || !data.id) {
                return;
            }
            if (!select.find("option[value='" + data.id + "']").length) {
                select.append(new Option(data.text, data.id, true, true));
            }
            select.val(data.id).trigger('change');
        });
    }

    function inicializarSelects(nuevo, modal) {
        var sufijo = nuevo ? '' : '_e';
        var selectTipo = $('#select-tipo' + sufijo);
        var selectPreferencia = $('#select_preferencia_contacto' + sufijo);
        var selectFuente = $('#select_fuente_captacion' + sufijo);

        select2Remoto(selectTipo, 'tipo_cliente/acciones/select2_tipo_cliente.php', modal);
        select2Remoto(selectPreferencia, 'preferencias_contacto/acciones/select2_preferencias_contacto.php', modal);
        select2Remoto(selectFuente, 'fuentes_captacion/acciones/select2_fuentes_captacion.php', modal);

        if (!nuevo) {
            select2Preseleccionar(selectTipo, 'tipo_cliente/acciones/get_tipo_cliente_by_id.php', $('#tipo').val());
            select2Preseleccionar(selectPreferencia, 'preferencias_contacto/acciones/get_preferencia_contacto_by_id.php', $('#id_preferencia_contacto').val());
            select2Preseleccionar(selectFuente, 'fuentes_captacion/acciones/get_fuente_captacion_by_id.php', $('#id_fuente_captacion').val());
        }
    }

    /** Autocompletado de provincia y población a partir del código postal. */
    function autocompletarCodigoPostal(sufijo) {
        $('#cp' + sufijo).simpleAutoComplete('clientes/acciones/insertar_cep_ajax.php', {
            autoCompleteClassName: 'autocomplete',
            selectedClassName: 'sel',
            attrCallBack: 'rel',
            identifier: 't_municipios.CodPostal'
        }, function (par) {
            $('#cp' + sufijo).val(par[0]);
            $('#provincia' + sufijo).val(par[1]);
            $('#poblacion' + sufijo).val(par[2]);
            $('#direccion' + sufijo).trigger('focus');
        });
    }

    /** Copia los datos generales a la pestaña "Datos de factura". */
    function cargarDatosCliente(e) {
        e.preventDefault();
        $('#nom_factura').val($.trim($('#nombre_e').val() + ' ' + $('#apellidos_e').val()));
        $('#cif_factura').val($('#nif_e').val());
        $('#tel_factura').val($('#telefono_e').val() || $('#movil_e').val());
        $('#cp_factura').val($('#cp_e').val());
        $('#direccion_factura').val($('#direccion_e').val());
        $('#poblacion_factura').val($('#poblacion_e').val());
        $('#provincia_factura').val($('#provincia_e').val());
    }

    function calcularEdad(fechaNacimiento, nuevo) {
        var campoEdad = document.getElementById('edad' + (nuevo ? '' : '_e'));
        if (!campoEdad) {
            return;
        }
        if (!fechaNacimiento) {
            campoEdad.value = '';
            return;
        }
        var hoy = new Date();
        var nacimiento = new Date(fechaNacimiento);
        var edad = hoy.getFullYear() - nacimiento.getFullYear();
        var m = hoy.getMonth() - nacimiento.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nacimiento.getDate())) {
            edad--;
        }
        campoEdad.value = edad >= 0 ? edad : '';
    }

    function avisarDesdeOpener() {
        if (typeof window.opener !== "undefined" && window.opener !== null && typeof window.opener.refrescarTabla === 'function') {
            window.opener.refrescarTabla();
        }
    }

    function modalNuevoCliente(ventana) {
        if (!ventana) {
            window.open('inicio.php?page=clientes/listado', '', OPCIONES_VENTANA_FICHA);
            sessionStorage.removeItem('nuevo_cliente');
            return;
        }
        var modal = $('#modal_nuevo_cliente');
        $.ajax({
            url: 'clientes/body_crear_cliente.php',
            method: 'POST',
            success: function (resp) {
                $('#body_modal_nuevo_cliente').html(resp);
                modal.modal('show');
                autocompletarCodigoPostal('');
                inicializarSelects(true, modal);
            }
        });
    }

    function guardarCliente() {
        var formData = new FormData(document.getElementById('form_crear_cliente'));
        $.ajax({
            url: 'clientes/acciones/crear_cliente.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (response) {
                if (!response.success) {
                    Swal.fire({title: response.mensaje, icon: 'error', confirmButtonText: 'Ok!'});
                    return;
                }
                $('#modal_nuevo_cliente').modal('hide');
                // Al crear el cliente se abre su ficha en la pestaña de conductores.
                modalEditarCliente(response.ultimoId, true, 'conductores');
                Swal.fire({
                    title: '¡Cliente creado correctamente!',
                    text: 'Ahora puede añadir sus conductores.',
                    icon: 'success',
                    timer: 2000,
                    showConfirmButton: false
                });
                avisarDesdeOpener();
            }
        });
    }

    function modalEditarCliente(id, ventana, tabInicial) {
        if (!ventana) {
            // Si la ficha de este cliente ya está abierta en otra ventana, se le da el foco.
            ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
            for (let v of ventanasAbiertas) {
                try {
                    var campoId = v.document.getElementById("id_cliente");
                    if (campoId && campoId.value == id) {
                        v.focus();
                        return;
                    }
                } catch (e) {
                    // la ventana todavía no ha cargado
                }
            }
            sessionStorage.setItem('id_cliente', id);
            if (tabInicial) {
                sessionStorage.setItem('abrir_tab_cliente', tabInicial);
            }
            let nuevaVentana = window.open('inicio.php?page=clientes/listado', '', OPCIONES_VENTANA_FICHA);
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            sessionStorage.removeItem('id_cliente');
            sessionStorage.removeItem('abrir_tab_cliente');
            return;
        }

        var modal = $('#modal_editar_cliente');
        $.ajax({
            url: 'clientes/body_editar_cliente.php',
            method: 'POST',
            dataType: 'json',
            data: {id_cliente: id},
            success: function (resp) {
                if (!resp.success) {
                    Swal.fire({title: resp.mensaje || 'No se pudo abrir el cliente.', icon: 'error', confirmButtonText: 'Cerrar'})
                        .then(function () { window.close(); });
                    return;
                }
                $('#body_modal_editar_cliente').html(resp.htmlContent);
                $('#nombre_cliente').text(resp.nombre_cliente);
                modal.modal('show');

                autocompletarCodigoPostal('_e');
                inicializarSelects(false, modal);
                inicializarConductores(modal);
                listarDirectorios('');

                if (tabInicial && document.getElementById(tabInicial + '-tab')) {
                    bootstrap.Tab.getOrCreateInstance(document.getElementById(tabInicial + '-tab')).show();
                }

                var avisos = [];
                if (resp.avisos) {
                    avisos.push(escaparHtml(resp.avisos));
                }
                if (resp.bloqueo_ventas === 's') {
                    avisos.push('<strong>Este cliente tiene las reservas bloqueadas.</strong>');
                }
                if (avisos.length) {
                    setTimeout(function () {
                        Swal.fire({title: 'Aviso', html: avisos.join('<br><br>'), icon: 'warning', confirmButtonText: 'Entendido'});
                    }, 400);
                }
            },
            error: function (xhr) {
                var resp = xhr.responseJSON || {};
                Swal.fire({title: resp.message || 'No se pudo abrir el cliente.', icon: 'error', confirmButtonText: 'Cerrar'});
            }
        });
    }

    function editarCliente() {
        var formData = new FormData(document.getElementById('form_editar_cliente'));
        $.ajax({
            url: 'clientes/acciones/editar_cliente.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    $('#nombre_cliente').text($.trim($('#nombre_e').val() + ' ' + $('#apellidos_e').val()));
                    Swal.fire({title: '¡Cliente actualizado correctamente!', icon: 'success', timer: 1500, showConfirmButton: false});
                    avisarDesdeOpener();
                } else {
                    Swal.fire({title: response.mensaje, icon: 'error', confirmButtonText: 'Ok!'});
                }
            },
            error: function (xhr) {
                var resp = xhr.responseJSON || {};
                Swal.fire({title: resp.message || 'No se pudo guardar el cliente.', icon: 'error', confirmButtonText: 'Cerrar'});
            }
        });
    }

    function borrarCliente(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el cliente?",
            text: "Se borrarán también sus conductores y su documentación.",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'clientes/acciones/borrar_cliente.php',
                method: 'POST',
                dataType: 'json',
                data: {id_cliente: id},
                success: function (data) {
                    Swal.fire({title: data.message, icon: data.success ? 'success' : 'error', confirmButtonText: 'Ok!'});
                    refrescarTabla();
                },
                error: function (xhr) {
                    var resp = xhr.responseJSON || {};
                    Swal.fire({title: resp.message || 'No se pudo borrar el cliente.', icon: 'error', confirmButtonText: 'Cerrar'});
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* PREFERENCIAS DE COLUMNAS                                            */
    /* ------------------------------------------------------------------ */
    function obtenerPreferenciasColumnas(dataTable) {
        $.ajax({
            url: 'preferencias_tablas/obtener_preferencias_columnas.php',
            data: {tabla: 'clientes'},
            method: 'GET',
            async: false,
            dataType: 'json',
            success: function (response) {
                if (!response.success) {
                    return;
                }
                const orden = JSON.parse(response.orden);
                const visibilidad = JSON.parse(response.visibilidad);
                // Preferencias guardadas con otro número de columnas (versión anterior): se ignoran.
                if (orden.length !== dataTable.columns().count()) {
                    return;
                }
                dataTable.colReorder.order(orden, true);
                visibilidad.forEach((visible, index) => dataTable.column(index).visible(visible));
            }
        });
    }

    function guardarPreferenciasColumnas(dataTable) {
        let orden = [];
        let visibilidad = [];
        try {
            orden = dataTable.colReorder.order();
            const visApi = dataTable.columns().visible();
            visibilidad = (typeof visApi.toArray === 'function') ? visApi.toArray() : Array.from(visApi);
        } catch (e) {
            console.warn('No se pudieron leer las preferencias de columnas:', e);
            return;
        }
        $.ajax({
            url: 'preferencias_tablas/guardar_preferencias_columnas.php',
            method: 'POST',
            data: {orden: JSON.stringify(orden), visibilidad: JSON.stringify(visibilidad), tabla: 'clientes'}
        });
    }

    function reorganizarTabla() {
        $.ajax({
            url: 'preferencias_tablas/borrar_preferencias_columnas.php',
            data: {tabla: 'clientes'},
            method: 'POST',
            success: function (response) {
                const res = JSON.parse(response);
                Swal.fire({
                    title: res.success ? 'Preferencias de tabla reiniciadas' : res.message,
                    icon: res.success ? 'success' : 'error',
                    confirmButtonText: 'Ok'
                });
                setTimeout(function () {
                    window.location.reload();
                }, 1500);
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* DOCUMENTACIÓN                                                       */
    /* ------------------------------------------------------------------ */
    function listarDirectorios(url) {
        return $.ajax({
            url: 'clientes/acciones/listar_directorios.php',
            method: 'POST',
            data: {id_cliente: $('#id_cliente').val(), url: url, _: Date.now()},
            success: function (response) {
                $('#lista_directorios').html(response);
            }
        });
    }

    function mostrarResultadoDocumentacion(resp) {
        Swal.fire({title: resp.message, icon: resp.success ? 'success' : 'error', confirmButtonText: 'Ok!'});
        listarDirectorios(resp.url !== undefined && resp.url !== null ? resp.url : ($('#ruta_actual').val() || ''));
    }

    function crearDirectorio() {
        $.ajax({
            url: 'clientes/acciones/crear_directorio.php',
            method: 'POST',
            dataType: 'json',
            data: {
                nuevo_directorio: $('#nuevo_directorio').val(),
                id_cliente: $('#id_cliente').val(),
                url: $('#ruta_actual').val()
            },
            success: function (resp) {
                if (resp.success) {
                    $('#nuevo_directorio').val('');
                }
                mostrarResultadoDocumentacion(resp);
            }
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
        formData.append('id_cliente', $('#id_cliente').val());
        formData.append('url', $('#ruta_actual').val());
        $.ajax({
            url: 'clientes/acciones/crear_archivo.php',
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
            }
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
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: 'clientes/acciones/borrar_archivo.php',
                method: 'POST',
                dataType: 'json',
                data: {id_cliente: $('#id_cliente').val(), url: url},
                success: mostrarResultadoDocumentacion
            });
        });
    }

    function descargarArchivo(url) {
        // Los documentos no son accesibles directamente: se sirven con sesión.
        window.open('clientes/acciones/descargar_archivo.php?id_cliente=' + encodeURIComponent($('#id_cliente').val()) +
            '&url=' + encodeURIComponent(url), '_blank');
    }

    /* ------------------------------------------------------------------ */
    /* IMPORTAR / EXPORTAR                                                 */
    /* ------------------------------------------------------------------ */
    function modalExportar() {
        var modal = $('#modal_exportar');
        $.ajax({
            url: 'clientes/body_exportar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_exportar').html(response);
                modal.modal('show');
                select2Remoto($('#select_preferencia_contacto_exportar'), 'preferencias_contacto/acciones/select2_preferencias_contacto.php', modal);
                select2Remoto($('#select_fuente_captacion_exportar'), 'fuentes_captacion/acciones/select2_fuentes_captacion.php', modal);
            }
        });
    }

    function exportarDatos(e) {
        e.preventDefault();
        document.getElementById('form_exportar').submit();
    }

    function modalImportar() {
        $.ajax({
            url: 'clientes/body_importar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_importar').html(response);
                $('#modal_importar').modal('show');
            }
        });
    }

    function importarDatos(e) {
        e.preventDefault();
        var formData = new FormData(document.getElementById('form_importar'));
        $.ajax({
            url: 'clientes/acciones/importar_datos.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    Swal.fire({
                        title: '¡Importación realizada correctamente!',
                        html: 'Insertados: ' + response.insertados + '<br>Actualizados: ' + response.actualizados + '<br>Errores: ' + response.errores,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#modal_importar').modal('hide');
                    refrescarTabla();
                } else {
                    Swal.fire({title: '¡Error!', text: response.message, icon: 'error', confirmButtonText: 'Cerrar'});
                }
            }
        });
    }
</script>
