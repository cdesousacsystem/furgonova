<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title" style="margin: 0;">Listado de Pacientes</h5>
            <?php if (comprobarPermiso('crear_cliente')): ?>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div id="btn_visibilidad" class="mb-0"></div>
                    <button class="btn btn-primary"
                            onclick="reorganizarTabla()"><i
                                class="fa-solid fa-rotate-left" title="Reiniciar Preferencias de la tabla"></i>
                    </button>
                    <button class="btn btn-warning"
                            onclick="modalExportar()"><i class="fa-solid fa-file-export"></i>&nbsp;Exportar
                    </button>
                    <button class="btn btn-info"
                            onclick="modalImportar()"><i class="fa-solid fa-file-import"></i>&nbsp;Importar
                    </button>
                    <button class="btn btn-success"
                            onclick="sessionStorage.setItem('nuevo_cliente', true);modalNuevoCliente(false)"><i
                                class="fa-solid fa-plus"></i>&nbsp;Nuevo paciente
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_clientes" class="table table-striped">
        </table>
    </div>
</div>
<!-- Modal compartir bono-->
<div class="modal" id="modal_compartir_bono" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Compartir bono</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_compartir_bono">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="guardarClienteCompartirBono(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Crear Cliente-->
<div class="modal" id="modal_nuevo_cliente" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de pacientes nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_cliente">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, true)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Editar Cliente-->
<div class="modal" id="modal_editar_cliente" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar paciente[<span id="nombre_cliente"></span>]</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_cliente">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_cliente')): ?>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Editar Pago -->
<div class="modal" id="modal_editar_pago_cliente" tabindex="-1" aria-labelledby="titulo_editar_pago_cliente"
     aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content bg-white">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_editar_pago_cliente">Editar pago</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_pago_cliente"></div>
            <div class="modal-footer">
                <div class="w-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();">
                        <i class="fa-solid fa-xmark"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="guardar_editar_pago" form="form_editar_pago_cliente" disabled>
                        <i class="fa-solid fa-floppy-disk"></i> Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal for Article Details -->
<div class="modal" id="articuloModal" tabindex="-1" aria-labelledby="articuloModalLabel" aria-hidden="true"
     style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="articuloModalLabel">Detalles del Artículo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="articuloModalBody" style="max-height: 70vh; overflow-y: auto;">
                <!-- Article details will be loaded here -->
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i
                                class="fa-solid fa-times"></i>&nbsp;Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Ver ventas-->
<div class="modal" id="modal_ver_ventas" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Ventas paciente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_ver_ventas">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Volver
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Historial Clinico -->
<div class="modal" id="modal_historial_clinico_detalle" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Historial Clínico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_historial_clinico_detalle">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cerrar
                    </button>
                    <button type="button" class="btn btn-success" onclick="guardarHistorialClinicoDetalleContenido(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Exportar-->
<div class="modal" id="modal_exportar" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Exportar datos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_exportar">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-exportar" onclick="exportarDatos(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Exportar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Importar-->
<div class="modal" id="modal_importar" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Importar datos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_importar">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-importar" onclick="importarDatos(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Importar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal bonos sessiones gastadas -->
<div class="modal" id="modal_sesiones_gastadas_bono" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Sesiones bonos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_sesiones_gastadas_bono">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <!-- <button type="button" class="btn btn-success" onclick="guardarClienteCompartirBono(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button> -->
                </div>
            </div>
        </div>
    </div>
</div>
<!-- modal sesiones volantes gastadas -->
<div class="modal" id="modal_sesiones_gastadas_volante" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Sesiones volantes</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_sesiones_gastadas_volante">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="clientes/editar_pago_cliente.js?v=<?php echo filemtime(__DIR__ . '/editar_pago_cliente.js'); ?>"></script>
<script src="clientes/pagos_cliente.js?v=<?php echo filemtime(__DIR__ . '/pagos_cliente.js'); ?>"></script>
<script>
    //VARIABLES NECESARIAS
    var table = $('#tabla_clientes');
    let contactosList = [];
    let contactosListEditar = [];
    let dtoFamiliasList = [];
    let dtoArticulosList = [];
    let ventanasAbiertas = [];

    //METODOS GENERALES
    $(document).ready(function () {
        const idPagoEditar = sessionStorage.getItem('id_pago_editar_cliente');
        const idClientePagoEditar = sessionStorage.getItem('id_cliente_pago_editar');
        if (idPagoEditar && idClientePagoEditar) {
            sessionStorage.removeItem('id_pago_editar_cliente');
            sessionStorage.removeItem('id_cliente_pago_editar');
            modalEditarPagoCliente(idPagoEditar, idClientePagoEditar, true);
            return;
        }

        iniciarTabla();
        const ultimoIdCliente = sessionStorage.getItem('id_cliente');
        const tabInicialCliente = sessionStorage.getItem('abrir_tab_cliente');
        const nuevoCliente = sessionStorage.getItem('nuevo_cliente');
        const verVentasCliente = sessionStorage.getItem('codigo_clientes_ventas');
        const idBonoCompartir = sessionStorage.getItem('id_bono_compartir');
        const idSesionesGastadasBono = sessionStorage.getItem('id_sesiones_gastadas_bono');
        const idSesionesGastadasVolante = sessionStorage.getItem('id_sesiones_gastadas_volante');
        const idClienteCompartir = sessionStorage.getItem('id_cliente_compartir');
        if (ultimoIdCliente) {
            modalEditarCliente(ultimoIdCliente, true, tabInicialCliente);
            sessionStorage.removeItem('id_cliente');
            sessionStorage.removeItem('abrir_tab_cliente');
        }
        if (nuevoCliente) {
            modalNuevoCliente(true);
            sessionStorage.removeItem('nuevo_cliente');
        }
        if (verVentasCliente) {
            verVentas(verVentasCliente, true);
            sessionStorage.removeItem('codigo_clientes_ventas');
        }
        if (idBonoCompartir) {
            modalCompartirBono(idBonoCompartir, idClienteCompartir, true);
            sessionStorage.removeItem('id_bono_compartir');
        }
        if (idSesionesGastadasBono) {
            modalSesionesGastadas(idSesionesGastadasBono, true);
            sessionStorage.removeItem('id_sesiones_gastadas_bono');
        }
        if (idSesionesGastadasVolante) {
            modalSesionesVolantesGastadas(idSesionesGastadasVolante, true);
            sessionStorage.removeItem('id_sesiones_gastadas_volante');
        }

        sessionStorage.removeItem('id_cliente');
        sessionStorage.removeItem('nuevo_cliente');
        sessionStorage.removeItem('codigo_clientes_ventas');
        sessionStorage.removeItem('id_bono_compartir');
        sessionStorage.removeItem('id_cliente_compartir');
        sessionStorage.removeItem('id_sesiones_gastadas_bono');
        sessionStorage.removeItem('id_sesiones_gastadas_volante');

        obtenerPreferenciasColumnas(table.DataTable());

        table.on('column-reorder.dt column-visibility.dt', function () {
            //esperamos un segundo para guardar las preferencias
            guardarPreferenciasColumnas(table.DataTable());
        });
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_cliente')):?>
        display = "";
        <?php else:?>
        display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            processing: true,
            serverSide: true,
            ajax: "clientes/acciones/listar_clientes.php",
            colReorder: true, // Permitir reordenar columnas
            columns: [
                {data: "nombre", title: "Nombre"},
                {data: "apellidos", title: "Apellidos"},
                {data: "cif", title: "CIF/NIF"},
                {data: "direccion", title: "Dirección"},
                {data: "poblacion", title: "Población"},
                {data: "telefono", title: "Teléfono"},
                {
                    data: null, name: "movil", title: "Móvil",
                    render: function (data, type, row, meta) {
                        let movil = row.movil || '';
                        // Si hay teléfono y/o móvil, mostrar ambos con enlace WhatsApp
                        let whatsappIcon = '<img src="img/whatsapp.jpg" width="20px">';
                        let movilHtml = '';

                        if (movil) {
                            movilHtml = '<span style="white-space:nowrap;">' + movil
                                + ' <a title="Mensaje" href="#" onclick="window.open(`citas/body_elegir_plantilla_whatsapp.php?telefono=' + movil.replace(/\D/g, '') + '`, \'_blank\', \'width=650,height=100\'); return false;">' + whatsappIcon + '</a></span>';
                        }

                        if (movilHtml) {
                            return movilHtml;
                        } else {
                            return '';
                        }
                    }
	                },
	                {data: "email", title: "Email"},
	                {
	                    data: null,
                        name: "pagos_pendientes",
	                    title: "Estado financiero",
	                    render: function (data, type, row) {
	                        let total = parseFloat(row.total_adeudado || 0);
	                        let pagado = parseFloat(row.pagos_realizados || 0);
	                        let pendiente = parseFloat(row.pagos_pendientes || 0);
	                        let clasePendiente = pendiente > 0 ? 'text-danger fw-bold' : 'text-success fw-bold';

	                        return `<div style="min-width:150px;">
	                                    <div>Total: ${formatearEuros(total)}</div>
	                                    <div>Pagado: ${formatearEuros(pagado)}</div>
	                                    <div class="${clasePendiente}">Pendiente: ${formatearEuros(pendiente)}</div>
	                                </div>`;
	                    }
	                },
	                {
	                    data: "codigo_cliente", title: "Acciones", orderable: false, searchable: false,
                    render: function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarCliente('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarCliente('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
                                </div>
                            `;
                    }
                }
            ],
            language: {
                sProcessing: "Procesando...",
                sLengthMenu: "Mostrar _MENU_ registros",
                sZeroRecords: "No se encontraron resultados",
                sEmptyTable: "Ningún dato disponible en esta tabla",
                sInfo: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                sInfoEmpty: "Mostrando registros del 0 al 0 de un total de 0 registros",
                sInfoFiltered: "(filtrado de un total de _MAX_ registros)",
                sSearch: "Buscar:",
                sInfoThousands: ",",
                sLoadingRecords: "Cargando...",
                oPaginate: {
                    sFirst: "Primero",
                    sLast: "Último",
                    sNext: "Siguiente",
                    sPrevious: "Anterior"
                },
                oAria: {
                    sSortAscending: ": Activar para ordenar la columna de manera ascendente",
                    sSortDescending: ": Activar para ordenar la columna de manera descendente"
                },
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'

            },
            dom: "<'row'<'col-sm-12 col-md-10'l><'col-sm-12 col-md-2 text-end'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 text-end mt-2'p>>",
            buttons: ['colvis'], // Botón para elegir columnas
            initComplete: function () {
                // Mover el contenedor de los botones al div personalizado
                table.DataTable().buttons().container().appendTo('#btn_visibilidad');
            }
        });

        $('#tabla_clientes tbody').on('click', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            ultimoCodigoCliente = data.codigo_cliente; // Almacenar el último código del cliente
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
            $('#botones_superiores').find('button').prop('disabled', false);
        });
        $('#tabla_clientes tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            ultimoCodigoCliente = data.codigo_cliente; // Almacenar el último código del cliente
            modalEditarCliente(ultimoCodigoCliente, false); // Abrir el modal de edición con el código del cliente
        });
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload(null, false);
    }

    function recargarSeccionFichaPaciente(idSeccion) {
        const idCliente = $('#id_cliente').val();
        const seccionActual = document.getElementById(idSeccion);
        if (!idCliente || !seccionActual) {
            return null;
        }

        const acordeonesAbiertos = Array.from(seccionActual.querySelectorAll('.accordion-collapse.show')).map(function (acordeon) {
            return acordeon.id;
        });

        return $.ajax({
            url: 'clientes/body_editar_cliente.php',
            method: 'POST',
            dataType: 'json',
            data: {
                id_cliente: idCliente
            }
        }).done(function (resp) {
            if (!resp || !resp.htmlContent) {
                return;
            }

            const documentoActualizado = new DOMParser().parseFromString(resp.htmlContent, 'text/html');
            const seccionActualizada = documentoActualizado.getElementById(idSeccion);
            if (!seccionActualizada) {
                return;
            }

            seccionActual.innerHTML = seccionActualizada.innerHTML;
            acordeonesAbiertos.forEach(function (idAcordeon) {
                const acordeon = seccionActual.querySelector('#' + idAcordeon);
                const botonAcordeon = seccionActual.querySelector('[data-bs-target="#' + idAcordeon + '"]');
                if (acordeon) {
                    acordeon.classList.add('show');
                }
                if (botonAcordeon) {
                    botonAcordeon.classList.remove('collapsed');
                    botonAcordeon.setAttribute('aria-expanded', 'true');
                }
            });
        });
    }

    function actualizarListadoFichaPaciente(tipoListado, boton) {
        const idCliente = $('#id_cliente').val();
        if (!idCliente) {
            return;
        }

        const $boton = $(boton);
        const $icono = $boton.find('i');
        $boton.prop('disabled', true);
        $icono.addClass('fa-spin');

        let peticion = null;
        switch (tipoListado) {
            case 'ventas':
                peticion = recargarSeccionFichaPaciente('ventas');
                break;
            case 'propuestas':
                peticion = recargarSeccionFichaPaciente('propuesta-tto');
                break;
            case 'planes':
                peticion = recargarSeccionFichaPaciente('plan-tto');
                break;
            case 'documentacion':
                peticion = listarDirectorios($('#ruta_actual').val() || '');
                break;
            case 'bonos':
                peticion = renderBonos(idCliente);
                break;
            case 'volantes':
                peticion = renderVolantes(idCliente);
                break;
            case 'historial-citas':
                peticion = cargarHistorialCitas();
                break;
            case 'historial-clinico':
                peticion = cargarHistorialClinico();
                break;
            case 'consentimientos':
                peticion = cargarConsentimientos();
                break;
            case 'deudas':
                peticion = cargarDeudasPaciente(idCliente);
                break;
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

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if ($('#nombre' + editar).val() === '') {
            validado = false;
        }
        if ($('#apellidos' + editar).val() === '') {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                guardarCliente();
            } else {
                editarCliente();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    function inicializarSelects(nuevo, modal) {
        var editar = "";
        var idTipo = "";

        if (!nuevo) {
            editar = "_e";
            idTipo = $('#tipo').val();
            idPreferenciaContacto = $('#id_preferencia_contacto').val();
            idFuenteCaptacion = $('#id_fuente_captacion').val();
            idClienteBonoCompartir = $('#codigo_cliente_compartir').val();
            idEspecialidad = $('#id_especialidad_historial').val();
        }

        var selectCliente = $('#cliente_copiar1');
        var selectCliente2 = $('#cliente_copiar2');
        var selectFamilia = $('#select-familia');
        var selectArticulo = $('#select-articulo');
        var selectTipo = $('#select-tipo' + editar);
        var selectBono = $('#select-bono' + editar);
        var selectPreferenciaContacto = $('#select_preferencia_contacto' + editar);
        var selectFuenteCaptacion = $('#select_fuente_captacion' + editar);
        var selectClienteBonoCompartir = $('#select_cliente_bono_compartir');
        var selectEspecialidadHistorialClinico = $('#select-especilidad_historial_clinico' + editar);
        var selectEspecialidadConsentimientos = $('#select-especilidad_consentimientos' + editar);
        var selectConsentimiento = $('#select-consentimiento' + editar);
        var selectTecnicoConsentimientos = $('#select-tecnico_consentimientos' + editar);
        var inputFechaInicioHistorialClinico = $('#input_fecha_inicio_historial_clinico' + editar);
        var inputFechaFinHistorialClinico = $('#input_fecha_fin_historial_clinico' + editar);
        var selectEspecialidadHistorial = $('#select-especilidad_historial' + editar);
        var inputFechaInicioHistorial = $('#input_fecha_inicio_historial' + editar);
        var inputFechaFinHistorial = $('#input_fecha_fin_historial' + editar);
        var selectEstadoHistorial = $('#select-estado_historial' + editar);



        selectCliente.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'clientes/acciones/select2_clientes.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectCliente2.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'clientes/acciones/select2_clientes.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectClienteBonoCompartir.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'clientes/acciones/select2_clientes.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectFamilia.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'familias/acciones/select2_familias.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectArticulo.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'tratamientos/acciones/select2_tratamientos.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectTipo.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'tipo_cliente/acciones/select2_tipo_cliente.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectBono.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'bonos/acciones/select2_bonos.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectPreferenciaContacto.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'preferencias_contacto/acciones/select2_preferencias_contacto.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectFuenteCaptacion.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'fuentes_captacion/acciones/select2_fuentes_captacion.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });
        selectEspecialidadHistorialClinico.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'especialidades/acciones/select2_especialidades.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });
        selectEspecialidadHistorial.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'especialidades/acciones/select2_especialidades.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });
        selectEspecialidadHistorialClinico.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'especialidades/acciones/select2_especialidades.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });
        selectEspecialidadConsentimientos.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'especialidades/acciones/select2_especialidades.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        }).change(function () {
            //cuando se cambia la especialidad, limpiamos el select de consentimiento y cargamos los consentimientos de esa especialidad
            selectConsentimiento.val(null).trigger('change');
        });
        selectConsentimiento.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
	            dropdownParent: modal,
            ajax: {
                url: 'clientes/acciones/select2_tipos_consentimientos.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term,
                        idEspecialidad: selectEspecialidadConsentimientos.val()
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        selectTecnicoConsentimientos.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'usuarios/acciones/select2_usuarios.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        q: params.term
                    };
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });

        if (!nuevo) {
            $.ajax({
                url: 'clientes/acciones/get_cliente_by_id.php',
                data: {id: idClienteBonoCompartir},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectClienteBonoCompartir.find("option[value='" + data.id + "']").length) {
                        selectClienteBonoCompartir.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectClienteBonoCompartir.append(newOption).trigger('change');
                    }
                }
            });
            $.ajax({
                url: 'tipo_cliente/acciones/get_tipo_cliente_by_id.php',
                data: {id: idTipo},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectTipo.find("option[value='" + data.id + "']").length) {
                        selectTipo.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectTipo.append(newOption).trigger('change');
                    }
                }
            });
            $.ajax({
                url: 'preferencias_contacto/acciones/get_preferencia_contacto_by_id.php',
                data: {id: idPreferenciaContacto},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectPreferenciaContacto.find("option[value='" + data.id + "']").length) {
                        selectPreferenciaContacto.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectPreferenciaContacto.append(newOption).trigger('change');
                    }
                }
            });
            $.ajax({
                url: 'fuentes_captacion/acciones/get_fuente_captacion_by_id.php',
                data: {id: idFuenteCaptacion},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectFuenteCaptacion.find("option[value='" + data.id + "']").length) {
                        selectFuenteCaptacion.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectFuenteCaptacion.append(newOption).trigger('change');
                    }
                }
            });
             $.ajax({
                url: 'especialidades/acciones/get_especialidad_by_id.php',
                data: {id: idEspecialidad},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectEspecialidadHistorial.find("option[value='" + data.id + "']").length) {
                        selectEspecialidadHistorial.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectEspecialidadHistorial.append(newOption).trigger('change');
                    }
                }
            });
        }
        selectEspecialidadHistorial.on('select2:select', function (e) {
            //cuando se cambia la especialidad, limpiamos el select de usuario y tratamiento
            cargarHistorialCitas();
        });
        inputFechaInicioHistorial.on('change', function () {
            cargarHistorialCitas();
        });
        inputFechaFinHistorial.on('change', function () {
            cargarHistorialCitas();
        });
        selectEstadoHistorial.on('change', function (e) {
            cargarHistorialCitas();
        });
    }

    /*---CONTACTOS DEL CLIENTE---*/

    function addContacto(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var contactoNombre = $('#nombre_contacto' + editar).val();
        var contactoTelefono = $('#telefono_contacto' + editar).val();
        var contactoEmail = $('#email_contacto' + editar).val();

        if (!contactoNombre && !contactoTelefono && !contactoEmail) {
            Swal.fire({
                title: 'Rellene al menos un campo del contacto.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        var contacto = {
            nombre: contactoNombre,
            telefono: contactoTelefono,
            email: contactoEmail
        };

        if (nuevo) {
            contactosList.push(contacto);
        } else {
            contactosListEditar.push(contacto);
        }
        renderContactos(nuevo);

        $('#nombre_contacto' + editar).val('');
        $('#telefono_contacto' + editar).val('');
        $('#email_contacto' + editar).val('');
    }

    function renderContactos(nuevo) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        $('#div_contactos' + editar).empty();
        const contactosData = [];

        if (nuevo) {
            contactosList.forEach(function (contacto, index) {
                $('#div_contactos' + editar).append(`
                    <tr id="contacto-${index}">
                        <td>${contacto.nombre}</td>
                        <td>${contacto.telefono}</td>
                        <td>${contacto.email}</td>
                        <td>
                            <button class="btn btn-danger" onclick="removeContacto(event, ${index}, true)"><i class="fa fa-trash"></i></button>
                        </div>
                    </tr>
                `);
                contactosData.push(contacto);
            });
        } else {
            contactosListEditar.forEach(function (contacto, index) {
                if (contacto.id != null) {
                    $('#div_contactos' + editar).append(`
                    <tr id="contacto-${index}">
                        <td>${contacto.nombre}</td>
                        <td>${contacto.telefono}</td>
                        <td>${contacto.email}</td>
                        <td>
                            <?php if (comprobarPermiso('borrar_contacto-cliente')): ?>
                            <button class="btn btn-danger" onclick="deleteContacto(event, ${contacto.id}, ${index})"><i class="fa fa-trash"></i></button>
                            <?php endif; ?>
                        </div>
                    </tr>
                `);
                } else {
                    $('#div_contactos' + editar).append(`
                    <tr id="contacto-${index}">
                        <td>${contacto.nombre}</td>
                        <td>${contacto.telefono}</td>
                        <td>${contacto.email}</td>
                        <td>
                            <button class="btn btn-danger" onclick="removeContacto(event, ${index}, false)"><i class="fa fa-trash"></i></button>
                        </div>
                    </tr>
                `);
                }
                contactosData.push(contacto);
            });
        }

        $('input[name="contactos"]').val(JSON.stringify(contactosData));
    }

    window.removeContacto = function (e, index, nuevo) {
        e.preventDefault();
        if (nuevo) {
            contactosList.splice(index, 1);
        } else {
            contactosListEditar.splice(index, 1);
        }
        renderContactos(nuevo);
    }

    function deleteContacto(e, id_contacto, index) {
        e.preventDefault();

        Swal.fire({
            title: "¿Está seguro de que desea borrar el contacto?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
	        }).then((result) => {
	            if (result.isConfirmed) {
	                $.ajax({
                    url: 'clientes/acciones/borrar_contacto.php',
                    method: 'POST',
                    data: {
                        "id_contacto": id_contacto
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: data.message,
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
	                            setTimeout(function () {
	                                removeContacto(e, index, false);
	                                Swal.close();
	                            }, 1500);
                        } else {
                            Swal.fire({
                                title: data.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                Swal.close();
                            }, 1500);
                        }
                    }
                });
            }
        });
    }

    /*-------------------------------------------------------*/

    /*---DESCUENTOS EN FAMILIAS---*/

    function addDtoFam(e) {
        e.preventDefault();

        var familiaId = $('#select-familia').val();
        var familiaNombre = $('#select-familia option:selected').text();
        var dto = $('#dto_familia').val();

        if (!familiaId || !dto) {
            Swal.fire({
                title: 'Debe seleccionar una familia y especificar un porcentaje.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        var dtoFamilia = {
            idFamilia: familiaId,
            nombre: familiaNombre,
            dto: dto
        };

        dtoFamiliasList.push(dtoFamilia);

        renderDtoFamilias();

        $('#select-familia').val(null).trigger('change');
        $('#dto_familia').val('');
    }

    function renderDtoFamilias() {
        $('#div_dto_familias').empty();
        const dtoFamiliasData = [];

        dtoFamiliasList.forEach(function (dtoFamilia, index) {
            if (dtoFamilia.id != null) {
                $('#div_dto_familias').append(`
                    <tr id="dtoFamilia-${index}">
                        <td>${dtoFamilia.nombre}</td>
                        <td>${dtoFamilia.dto}</td>
                        <td>
                            <?php if (comprobarPermiso('borrar_descuento-familia-cliente')): ?>
                            <button class="btn btn-danger" onclick="deleteDtoFamilia(event, ${dtoFamilia.id}, ${index})"><i class="fa fa-trash"></i></button>
                            <?php endif; ?>
                        </div>
                    </tr>
                `);
            } else {
                $('#div_dto_familias').append(`
                    <tr id="dtoFamilia-${index}">
                        <td>${dtoFamilia.nombre}</td>
                        <td>${dtoFamilia.dto}</td>
                        <td>
                            <button class="btn btn-danger" onclick="removeDtoFamilia(event, ${index})"><i class="fa fa-trash"></i></button>
                        </div>
                    </tr>
                `);
            }
            dtoFamiliasData.push(dtoFamilia);
        });

        $('input[name="dto_familias"]').val(JSON.stringify(dtoFamiliasData));
    }

    window.removeDtoFamilia = function (e, index) {
        e.preventDefault();

        dtoFamiliasList.splice(index, 1);

        renderDtoFamilias();
    }

    function deleteDtoFamilia(e, id_descuento, index) {
        e.preventDefault();

        Swal.fire({
            title: "¿Está seguro de que desea borrar el descuento?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
	        }).then((result) => {
	            if (result.isConfirmed) {
	                $.ajax({
                    url: 'clientes/acciones/borrar_dto_familia.php',
                    method: 'POST',
                    data: {
                        "id_descuento": id_descuento
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: data.message,
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                removeDtoFamilia(e, index);
                                Swal.close();
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: data.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                Swal.close();
                            }, 1500);
                        }
                    }
                });
            }
        });
    }

    function copiarDtoFamilias(e) {
        e.preventDefault();

        var idCliente = $('#cliente_copiar1').val();
        var idClienteActual = $('#id_cliente').val();

        if (!idCliente) {
            Swal.fire({
                title: 'Debe seleccionar un cliente primero.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        } else {
            $.ajax({
                url: 'clientes/acciones/copiar_dto_familia.php',
                method: 'POST',
                data: {
                    "id_cliente": idCliente,
                    "id_cliente_actual": idClienteActual
                },
                success: function (resp) {
                    var data = JSON.parse(resp);

                    if (data.success) {
                        Swal.fire({
                            title: data.message,
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });

                        var dtoFamilias = data.data;

                        dtoFamilias.forEach(function (dtoFam) {
                            var itemFam = {
                                id: dtoFam.id,
                                idFamilia: dtoFam.id_familia,
                                nombre: dtoFam.nombre,
                                dto: dtoFam.dto
                            };

                            dtoFamiliasList.push(dtoFam)
                        });

                        setTimeout(function () {
                            renderDtoFamilias();
                            Swal.close();
                        }, 1500);
                    } else {
                        Swal.fire({
                            title: data.message,
                            icon: 'error',
                            confirmButtonText: 'Ok!'
                        });
                        setTimeout(function () {
                            Swal.close();
                        }, 1500);
                    }
                }
            });
        }
    }

    /*-------------------------------------------------------*/

    /*---DESCUENTOS EN ARTICULOS---*/

    function addDtoArt(e) {
        e.preventDefault();

        var articuloId = $('#select-articulo').val();
        var articuloNombre = $('#select-articulo option:selected').text();
        var dto = $('#dto_articulo').val();
        var valor = $('#dto_articulo_valor').val();

        if (!articuloId || (!dto && !valor) || (dto && valor)) {
            Swal.fire({
                title: 'Debe seleccionar un artículo y especificar solo un porcentaje o un valor, no ambos.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        var dtoArticulo = {
            idArticulo: articuloId,
            nombre: articuloNombre,
            dto: dto,
            valor: valor,
        };

        dtoArticulosList.push(dtoArticulo);

        renderDtoArticulos();

        $('#select-articulo').val(null).trigger('change');
        $('#dto_articulo').val('');
        $('#dto_articulo_valor').val('');
    }

    function renderDtoArticulos() {
        $('#div_dto_articulos').empty();
        const dtoArticulosData = [];

        dtoArticulosList.forEach(function (dtoArticulo, index) {
            if (dtoArticulo.id != null) {
                $('#div_dto_articulos').append(`
                    <tr id="dtoArticulo-${index}">
                        <td>${dtoArticulo.nombre}</td>
                        <td>${dtoArticulo.dto}</td>
                        <td>${dtoArticulo.valor}</td>
                        <td>
                            <?php if (comprobarPermiso('borrar_descuento-articulo-cliente')): ?>
                            <button class="btn btn-danger" onclick="deleteDtoArticulo(event, ${dtoArticulo.id}, ${index})"><i class="fa fa-trash"></i></button>
                            <?php endif; ?>
                        </div>
                    </tr>
                `);
            } else {
                $('#div_dto_articulos').append(`
                    <tr id="dtoArticulo-${index}">
                        <td>${dtoArticulo.nombre}</td>
                        <td>${dtoArticulo.dto}</td>
                        <td>${dtoArticulo.valor}</td>
                        <td>
                            <button class="btn btn-danger" onclick="removeDtoArticulo(event, ${index})"><i class="fa fa-trash"></i></button>
                        </div>
                    </tr>
                `);
            }
            dtoArticulosData.push(dtoArticulo);
        });

        $('input[name="dto_articulos"]').val(JSON.stringify(dtoArticulosData));
    }

    window.removeDtoArticulo = function (e, index) {
        e.preventDefault();

        dtoArticulosList.splice(index, 1);

        renderDtoArticulos();
    }

    function deleteDtoArticulo(e, id_descuento, index) {
        e.preventDefault();

        Swal.fire({
            title: "¿Está seguro de que desea borrar el descuento?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'clientes/acciones/borrar_dto_articulo.php',
                    method: 'POST',
                    data: {
                        "id_descuento": id_descuento
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: data.message,
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                removeDtoArticulo(e, index);
                                Swal.close();
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: data.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                Swal.close();
                            }, 1500);
                        }
                    }
                });
            }
        });
    }

    function copiarDtoArticulos(e) {
        e.preventDefault();

        var idCliente = $('#cliente_copiar2').val();
        var idClienteActual = $('#id_cliente').val();

        if (!idCliente) {
            Swal.fire({
                title: 'Debe seleccionar un cliente primero.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        } else {
            $.ajax({
                url: 'clientes/acciones/copiar_dto_articulo.php',
                method: 'POST',
                data: {
                    "id_cliente": idCliente,
                    "id_cliente_actual": idClienteActual
                },
                success: function (resp) {
                    var data = JSON.parse(resp);

                    if (data.success) {
                        Swal.fire({
                            title: data.message,
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });

                        var dtoArticulos = data.data;

                        dtoArticulos.forEach(function (dtoArt) {
                            var itemArt = {
                                id: dtoArt.id,
                                idArticulo: dtoArt.id_articulo,
                                nombre: dtoArt.nombre,
                                dto: dtoArt.dto,
                                valor: dtoArt.valor
                            };

                            dtoArticulosList.push(dtoArt)
                        });

                        setTimeout(function () {
                            renderDtoArticulos();
                            Swal.close();
                        }, 1500);
                    } else {
                        Swal.fire({
                            title: data.message,
                            icon: 'error',
                            confirmButtonText: 'Ok!'
                        });
                        setTimeout(function () {
                            Swal.close();
                        }, 1500);
                    }
                }
            });
        }
    }

    /*-------------------------------------------------------*/

    function cargarDatosCliente(e, nombre, nif, tel, cp, direccion, poblacion, provincia) {
        e.preventDefault();

        $('#nom_factura').val(nombre);
        $('#cif_factura').val(nif);
        $('#tel_factura').val(tel);
        $('#cp_factura').val(cp);
        $('#direccion_factura').val(direccion);
        $('#poblacion_factura').val(poblacion);
        $('#provincia_factura').val(provincia);
    }

    function verFactura(e, id) {
        e.preventDefault();
        // Guardar el código cliente en sessionStorage
        sessionStorage.setItem('id_factura', id);
        // Redirigir a la página
        window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
        //borramos el item de sessionStorage
        sessionStorage.removeItem('id_factura');

    }

    function imprimirFacturas(e, id) {
        e.preventDefault();

        window.open('facturas/acciones/imprimir_factura.php?id_factura=10&tipo=factura?id_factura=' + id + '&tipo=factura', 'opopop', 'width=800,height=600,scrollbars=yes');
    }

    function verPpto(e, id) {
        e.preventDefault();
        // Guardar el código cliente en sessionStorage
        sessionStorage.setItem('id_presupuesto', id);
        // Redirigir a la página
        window.open('inicio.php?page=presupuesto/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
        //borramos el item de sessionStorage
        sessionStorage.removeItem('id_presupuesto');

    }

	    function imprimirPptos(e, id) {
	        e.preventDefault();
	
	        window.open('presupuesto/acciones/imprimir_presupuesto.php?id_presupuesto=' + id + '&tipo=presupuesto', 'opopop', 'width=800,height=600,scrollbars=yes');
	    }

	    function abrirPropuestaTratamiento(id) {
	        sessionStorage.setItem('id_propuesta_tratamiento', id);
	        window.open('inicio.php?page=propuestas_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
	        sessionStorage.removeItem('id_propuesta_tratamiento');
	    }

	    function crearPropuestaTratamientoDesdeCliente(codigoCliente) {
	        Swal.fire({
	            title: 'Estas a punto de crear una nueva propuesta de tratamiento',
	            icon: 'info',
	            showCancelButton: true,
	            confirmButtonText: 'Crear',
	            cancelButtonText: 'Cancelar'
	        }).then((result) => {
	            if (!result.isConfirmed) {
	                return;
	            }

	            $.ajax({
	                url: 'propuestas_tratamiento/acciones/crear_propuesta_desde_clientes.php',
	                method: 'POST',
	                data: {
	                    codigo_cliente: codigoCliente
	                },
	                success: function (resp) {
	                    var data = JSON.parse(resp);
	                    if (data.success) {
	                        Swal.fire({
	                            title: 'Propuesta creada correctamente.',
	                            icon: 'success',
	                            confirmButtonText: 'Ok!'
	                        });
	                        setTimeout(function () {
	                            abrirPropuestaTratamiento(data.id_propuesta_tratamiento);
	                        }, 1000);
	                    } else {
	                        Swal.fire({
	                            title: 'Error al crear la propuesta.',
	                            text: data.message,
	                            icon: 'error',
	                            confirmButtonText: 'Cerrar'
	                        });
	                    }
	                }
	            });
	        });
	    }

	    function abrirPlanTratamientoCliente(idPlanTratamiento) {
	        const idPlan = parseInt(idPlanTratamiento, 10);
	        if (!idPlan) {
	            return;
	        }

	        sessionStorage.setItem('id_plan_tratamiento', idPlan);
	        window.open('inicio.php?page=planes_tratamiento/listado', 'plan_tratamiento_' + idPlan, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
	        sessionStorage.removeItem('id_plan_tratamiento');
	    }

	    function crearPlanTratamientoDesdePresupuestoCliente(idPresupuesto) {
	        Swal.fire({
	            title: 'Estas a punto de crear un plan de tratamiento desde el presupuesto',
	            icon: 'info',
	            showCancelButton: true,
	            confirmButtonText: 'Crear',
	            cancelButtonText: 'Cancelar'
	        }).then((result) => {
	            if (!result.isConfirmed) {
	                return;
	            }

	            $.ajax({
	                url: 'presupuesto/acciones/generar_plan_tratamiento.php',
	                method: 'POST',
	                dataType: 'json',
	                data: {
	                    id_presupuesto: idPresupuesto
	                }
	            }).done(function (data) {
	                if (!data || !data.success) {
	                    Swal.fire({
	                        title: 'Error al crear el plan de tratamiento.',
	                        text: data && data.message ? data.message : 'No se ha podido generar el plan de tratamiento.',
	                        icon: 'error',
	                        confirmButtonText: 'Cerrar'
	                    });
	                    return;
	                }

	                if (data.already_exists) {
	                    abrirPlanTratamientoCliente(data.id_plan_tratamiento);
	                    return;
	                }

	                Swal.fire({
	                    title: 'Plan de tratamiento creado correctamente.',
	                    icon: 'success',
	                    confirmButtonText: 'Abrir plan'
	                }).then(function () {
	                    abrirPlanTratamientoCliente(data.id_plan_tratamiento);
	                });
	            }).fail(function (xhr) {
	                const respuesta = xhr.responseJSON || {};
	                Swal.fire({
	                    title: 'Error al crear el plan de tratamiento.',
	                    text: respuesta.message || 'El servidor no ha podido generar el plan de tratamiento.',
	                    icon: 'error',
	                    confirmButtonText: 'Cerrar'
	                });
	            });
	        });
	    }

	    function crearPresupuestoDesdePropuestaCliente(idPropuestaTratamiento) {
	        Swal.fire({
	            title: 'Estas a punto de crear un presupuesto',
	            icon: 'info',
	            showCancelButton: true,
	            confirmButtonText: 'Crear',
	            cancelButtonText: 'Cancelar'
	        }).then((result) => {
	            if (!result.isConfirmed) {
	                return;
	            }

	            $.ajax({
	                url: 'presupuesto/acciones/crear_presupuesto_desde_propuestas_tratamiento.php',
	                method: 'POST',
	                data: {
	                    id_propuesta_tratamiento: idPropuestaTratamiento
	                },
	                success: function (resp) {
	                    var data = JSON.parse(resp);
	                    if (data.success) {
	                        Swal.fire({
	                            title: 'Presupuesto creado correctamente.',
	                            icon: 'success',
	                            confirmButtonText: 'Ok!'
	                        });
	                        setTimeout(function () {
	                            sessionStorage.setItem('id_presupuesto', data.id_presupuesto);
	                            window.open('inicio.php?page=presupuesto/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
	                            sessionStorage.removeItem('id_presupuesto');
	                        }, 1000);
	                    } else {
	                        Swal.fire({
	                            title: 'Error al crear el presupuesto.',
	                            text: data.message,
	                            icon: 'error',
	                            confirmButtonText: 'Cerrar'
	                        });
	                    }
	                }
	            });
	        });
	    }
	
	    function verAviso(e, id) {
        e.preventDefault();
        // Guardar el código cliente en sessionStorage
        sessionStorage.setItem('id_aviso', id);
        // Redirigir a la página
        window.open('inicio.php?page=aviso/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
        //borramos el item de sessionStorage
        sessionStorage.removeItem('id_aviso');

    }

    //METODOS PARA CREAR CLIENTES
    function modalNuevoCliente(ventana) {
        var modal = $('#modal_nuevo_cliente');

        $.ajax({
            url: 'clientes/body_crear_cliente.php',
            method: 'POST',
            success: function (resp) {
                //script para autocompletar el codigo postal
                $(document).ready(function () {
                    $('#cp').simpleAutoComplete('clientes/acciones/insertar_cep_ajax.php', {
                        autoCompleteClassName: 'autocomplete',
                        selectedClassName: 'sel',
                        attrCallBack: 'rel',
                        identifier: 't_municipios.CodPostal'
                    }, codigoCallback);
                });

                function codigoCallback(par) {
                    $("#cp").val(par[0]);
                    $("#provincia").val(par[1]);
                    $("#poblacion").val(par[2]);
                    document.getElementById('direccion').focus();
                }

                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nuevo_cliente').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
                    //borramos el sessionStorage
                    sessionStorage.removeItem('nuevo_cliente');
                }

                inicializarSelects(true, modal);
            }
        });
    }

    function guardarCliente() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_cliente');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        //meter dentro de formadata contactos

        $.ajax({
            url: 'clientes/acciones/crear_cliente.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;


                    $('#modal_nuevo_cliente').modal('hide');

                    modalEditarCliente(ultimoId, true);

                    Swal.fire({
                        title: '¡Cliente creado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    setTimeout(function () {
                        Swal.close();
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1500);
                } else {
                    Swal.fire({
                        title: response.mensaje,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
            }
        });
    }

    //METODOS PARA EDITAR CLIENTES
    function modalEditarCliente(id, ventana, tabInicial) {
        contactosListEditar = [];
        dtoFamiliasList = [];
        dtoArticulosList = [];
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_cliente") && v.document.getElementById("id_cliente").value == id) {
                    ventanaExistente = v;
                    break;
                }
            } catch (e) {
                // Puede fallar si la ventana está en otra página o no cargada aún
            }
        }

        if (ventanaExistente && !ventana) {
            ventanaExistente.focus();
            return;
        }
        var modal = $('#modal_editar_cliente');
        if (ventana) {
            $.ajax({
                url: 'clientes/body_editar_cliente.php',
                method: 'POST',
                data: {
                    "id_cliente": id,
                },
                success: function (response) {
                    //script para autocompletar el codigo postal
                    $(document).ready(function () {
                        $('#cp_e').simpleAutoComplete('clientes/acciones/insertar_cep_ajax.php', {
                            autoCompleteClassName: 'autocomplete',
                            selectedClassName: 'sel',
                            attrCallBack: 'rel',
                            identifier: 't_municipios.CodPostal'
                        }, codigoCallback);
                    });

                    function codigoCallback(par) {
                        $("#cp_e").val(par[0]);
                        $("#provincia_e").val(par[1]);
                        $("#poblacion_e").val(par[2]);
                        document.getElementById('direccion_e').focus();
                    }

                    // Parsear la respuesta JSON
                    var resp = JSON.parse(response);

                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_editar_cliente').trigger('reiniciarPagosCliente').html(resp.htmlContent);
                    // Mostrar el modal
                    modal.modal('show');
                    setTimeout(function () {
                        if (resp.avisos !== "") {
                            alert('AVISO: ' + resp.avisos);
                        }
                        if (resp.bloqueo_ventas === "s") {
                            alert('Este paciente tiene bloqueadas las ventas.');
                        }
                    }, 500);

                    //ponemos el nombre del cliente en el titulo del modal
                    $('#nombre_cliente').text(resp.nombre_cliente);
                    inicializarSelects(false, modal);
                    listarDirectorios('');
                    renderBonos(id);
                    if (tabInicial === 'bonos') {
                        var botonTabBonos = document.getElementById('bonos-tab');
                        if (botonTabBonos && window.bootstrap) {
                            bootstrap.Tab.getOrCreateInstance(botonTabBonos).show();
                        }
                    }
                    renderVolantes(id);
	                    cargarHistorialClinico();
	                    cargarHistorialCitas();
	                    cargarConsentimientos();
	                    cargarDeudasPaciente();
	                    window.onfocus = function () {
	                        renderBonos(id);
	                        renderVolantes(id);
	                        cargarHistorialClinico();
	                        cargarConsentimientos();
	                        cargarDeudasPaciente();
	                    }
	                }
	            });
        } else {
            sessionStorage.setItem('id_cliente', id);
            //abrimos una ventana nueva
            let nuevaVentana = window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            //borramos el sessionStorage
            sessionStorage.removeItem('id_cliente');
        }
    }

    function modalCompartirBono(id, id_cliente, ventana) {
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_bono_compartir") && v.document.getElementById("id_bono_compartir").value == id) {
                    ventanaExistente = v;
                    break;
                }
            } catch (e) {
                // Puede fallar si la ventana está en otra página o no cargada aún
            }
        }

        if (ventanaExistente && !ventana) {
            ventanaExistente.focus();
            return;
        }
        if (ventana) {
            var modal = $('#modal_compartir_bono');

            $.ajax({
                url: 'clientes/body_compartir_bono.php',
                method: 'POST',
                data: {
                    "id_bono_compartir": id,
                    "id_cliente": id_cliente
                },
                success: function (response) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_compartir_bono').html(response);
                    // Mostrar el modal
                    modal.modal('show');
                    inicializarSelects(false, modal);
                }
            });
        } else {
            sessionStorage.setItem('id_bono_compartir', id);
            sessionStorage.setItem('id_cliente_compartir', id_cliente);

            let ventanaBono = window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=600,height=300');
            if (ventanaBono) {
                ventanasAbiertas.push(ventanaBono);
            }
            sessionStorage.removeItem('id_bono_compartir');
            sessionStorage.removeItem('id_cliente_compartir');
        }
    }

    function guardarClienteCompartirBono(e, nuevo) {
        e.preventDefault();
        var editar = "";
        if (!nuevo) {
            editar = "_e"
        }
        var form = document.getElementById('form_compartir_bono');
        var formData = new FormData(form);
        $.ajax({
            url: 'clientes/acciones/compartir_bono.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Bono compartido correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                } else {
                    Swal.fire({
                        title: response.mensaje,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
                if (typeof window.opener !== "undefined" && window.opener !== null) {
                    window.opener.renderBonos(response.id_cliente);
                }
            }
        });
    }
    function editarCliente() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_cliente');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'clientes/acciones/editar_cliente.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Cliente actualizado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                        Swal.close();
                    }, 1500);
                } else {
                    Swal.fire({
                        title: response.mensaje,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
            }
        });
    }

    //BORRAR CLIENTE
    function borrarCliente(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el cliente?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'clientes/acciones/borrar_cliente.php',
                    method: 'POST',
                    data: {
                        "id_cliente": id
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: data.message,
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                refrescarTabla();
                                Swal.close();
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: data.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                refrescarTabla();
                                Swal.close();
                            }, 1500);
                        }
                    }
                });
            }
        });
    }

    function nuevaOrden(codigoCliente) {
        Swal.fire({
            title: 'Estas a punto de crear una nueva orden para el cliente seleccionado',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'ordenes_trabajo/acciones/crear_orden_desde_clientes.php',
                    method: 'POST',
                    data: {
                        "codigo_cliente": codigoCliente
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Orden creada correctamente!',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });

                            setTimeout(function () {
                                // Guardar el código cliente en sessionStorage
                                sessionStorage.setItem('id_aviso', data.id_aviso);
                                // Redirigir a la página
                                window.location.href = 'inicio.php?page=ordenes_trabajo/listado';
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: 'Error al crear la orden',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

    function verVentas(codigoCliente, ventana) {
        $.ajax({
            url: 'clientes/acciones/ver_ventas_cliente.php',
            method: 'POST',
            data: {
                "codigo_cliente": codigoCliente
            },
            success: function (resp) {

                // var data = JSON.parse(resp);
                // console.log(data);
                //muetra el modal con los datos
                if (ventana) {
                    $('#modal_ver_ventas').modal('show');
                    $('#body_modal_ver_ventas').html(resp);
                } else {
                    sessionStorage.setItem('codigo_clientes_ventas', codigoCliente);
                    window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
                    sessionStorage.removeItem('codigo_clientes_ventas');
                }


            }
        });
    }


    function nuevoPresupuesto(codigoCliente) {
        Swal.fire({
            title: 'Estas a punto de crear un nuevo presupuesto',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'presupuesto/acciones/crear_presupuestos_desde_clientes.php',
                    method: 'POST',
                    data: {
                        "codigo_cliente": codigoCliente
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Presupuesto creado correctamente!',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });

                            setTimeout(function () {
                                // Guardar el código cliente en sessionStorage
                                sessionStorage.setItem('id_presupuesto', data.id_presupuesto);
                                // Redirigir a la página
                                // window.location.href = 'inicio.php?page=presupuesto/listado';
                                window.open('inicio.php?page=presupuesto/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                                sessionStorage.removeItem('id_presupuesto');
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: 'Error al crear el presupuesto',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

    //nueva factura
    function nuevaFactura(codigoCliente) {
        Swal.fire({
            title: 'Estas a punto de crear una nueva factura',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'facturas/acciones/crear_factura_desde_clientes.php',
                    method: 'POST',
                    data: {
                        "codigo_cliente": codigoCliente
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Factura creada correctamente!',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });

                            setTimeout(function () {
                                // Guardar el código cliente en sessionStorage
                                sessionStorage.setItem('id_factura', data.id_factura);
                                // Redirigir a la página
                                // window.location.href = 'inicio.php?page=facturas/listado';
                                window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                                sessionStorage.removeItem('id_factura');
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: 'Error al crear la factura',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

    function nuevaFacturaDigi(codigoCliente) {
        Swal.fire({
            title: 'Estas a punto de crear una nueva factura DIGINOVA',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'facturas_b/acciones/crear_factura_desde_clientes.php',
                    method: 'POST',
                    data: {
                        "codigo_cliente": codigoCliente
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Factura creada correctamente!',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });

                            setTimeout(function () {
                                // Guardar el código cliente en sessionStorage
                                sessionStorage.setItem('id_factura', data.id_factura);
                                // Redirigir a la página
                                // window.location.href = 'inicio.php?page=facturas_b/listado';
                                window.open('inicio.php?page=facturas_b/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                                sessionStorage.removeItem('id_factura');
                            }, 1500);
                        } else {
                            Swal.fire({
                                title: 'Error al crear la orden',
                                text: data.message,
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }


    //FUNCIONES PARA REORGANIZAR TABLAS
    function obtenerPreferenciasColumnas(table) {
        $.ajax({
            url: 'preferencias_tablas/obtener_preferencias_columnas.php',
            data: {
                tabla: 'clientes'
            },
            method: 'GET',
            async: false, //esto hace que la funcion espere a que termine la peticion antes de continuar
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    const orden = JSON.parse(response.orden);
                    const visibilidad = JSON.parse(response.visibilidad);

                    // Aplicar el orden de columnas
                    table.colReorder.order(orden, true);

                    // Aplicar la visibilidad de columnas
                    visibilidad.forEach((visible, index) => {
                        table.column(index).visible(visible);
                    });
                    //arreglamos para que
                } else {
                    console.log('No se encontraron preferencias de columnas');
                }
            }
        });
    }

    function guardarPreferenciasColumnas(table) {
        // Obtener orden (si ColReorder está disponible) y visibilidad de columnas
        let orden = [];
        try {
            orden = table.colReorder.order();
        } catch (e) {
            console.warn('No se pudo obtener el orden de columnas:', e);
        }

        let visibilidad = [];
        try {
            const visApi = table.columns().visible();
            // Si tiene toArray (API), convertir, si no asumir que es array
            visibilidad = (typeof visApi.toArray === 'function') ? visApi.toArray() : Array.from(visApi);
        } catch (e) {
            console.error('Error al obtener la visibilidad de columnas:', e);
        }
        console.log('Orden de columnas:', orden);
        console.log('Visibilidad de columnas:', visibilidad);
        $.ajax({
            url: 'preferencias_tablas/guardar_preferencias_columnas.php',
            method: 'POST',
            async: false, //esto hace que la funcion espere a que termine la peticion antes de continuar
            data: {
                orden: JSON.stringify(orden),
                visibilidad: JSON.stringify(visibilidad),
                tabla: 'clientes'
            },
            success: function (response) {
                const resp = JSON.parse(response);
                if (resp.success) {
                    console.log('Preferencias de columnas guardadas correctamente');
                } else {
                    console.log('Error al guardar las preferencias de columnas');
                }
            }
        });
    }

    function reorganizarTabla() {
        $.ajax({
            url: 'preferencias_tablas/borrar_preferencias_columnas.php',
            data: {
                tabla: 'clientes'
            },
            method: 'POST',
            success: function (response) {
                const res = JSON.parse(response);
                if (res.success) {
                    Swal.fire({
                        title: 'Preferencias de tabla reiniciadas',
                        icon: 'success',
                        confirmButtonText: 'Ok'
                    });
                } else {
                    Swal.fire({
                        title: res.message,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                }
                setTimeout(function () {
                    //reiniciamos los ordenes y visivilidades originales
                    window.location.reload();
                }, 1500);
            }
        });
    }

    //FIN FUNCIONES PARA REORGANIZAR TABLAS

    function listarDirectorios(url) {
        return $.ajax({
            url: 'clientes/acciones/listar_directorios.php',
            method: 'POST',
            data: {
                id_cliente: $('#id_cliente').val(),
                url: url,
                _: Date.now()
            },
            success: function (response) {
                $('#lista_directorios').html(response);
            }
        });
    }

    function crearDirectorio() {
        $.ajax({
            url: 'clientes/acciones/crear_directorio.php',
            method: 'POST',
            data: {
                nuevo_directorio: $('#nuevo_directorio').val(),
                id_cliente: $('#id_cliente').val(),
                url: $('#ruta_actual').val()
            },
            success: function (response) {
                resp = JSON.parse(response);
                var urlActual = $('#ruta_actual').val() || '';
                if (resp.success == true) {
                    Swal.fire({
                        title: resp.message,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#nuevo_directorio').val('');
                } else {
                    Swal.fire({
                        title: resp.message,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
                refrescarDirectorios(resp.url !== undefined ? resp.url : urlActual);
            }
        });
    }

    function refrescarDirectorios(url) {
        listarDirectorios(url);
        setTimeout(function () {
            listarDirectorios(url);
        }, 300);
    }

    function crearArchivo() {
        var formData = new FormData();
        formData.append('nuevo_archivo', $('#nuevo_archivo')[0].files[0]);
        formData.append('id_cliente', $('#id_cliente').val());
        formData.append('url', $('#ruta_actual').val());

        $.ajax({
            url: 'clientes/acciones/crear_archivo.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                resp = JSON.parse(response);
                var urlActual = $('#ruta_actual').val() || '';
                if (resp.success == true) {
                    Swal.fire({
                        title: resp.message,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#nuevo_archivo').val('');
                } else {
                    Swal.fire({
                        title: resp.message,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
                refrescarDirectorios(resp.url !== undefined ? resp.url : urlActual);
            }
        });
    }

    function borrarArchivo(url) {
        Swal.fire({
            title: '¿Estás seguro de que deseas eliminar el archivo ?',
            text: "¡Esta acción no se puede deshacer!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminarlo',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'clientes/acciones/borrar_archivo.php',
                    method: 'POST',
                    data: {
                        id_cliente: $('#id_cliente').val(),
                        url: url
                    },
                    success: function (response) {
                        resp = JSON.parse(response);
                        var urlActual = $('#ruta_actual').val() || '';
                        if (resp.success == true) {
                            Swal.fire({
                                title: resp.message,
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
                        } else {
                            Swal.fire({
                                title: resp.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                        }
                        refrescarDirectorios(resp.url !== undefined ? resp.url : urlActual);
                    }
                });
            }
        });
    }

    function descargarArchivo(url) {
        console.log(url);
        var link = document.createElement('a');
        link.href = 'clientes/documentacion/' + $('#id_cliente').val() + '/' + url;
        link.download = url.split('/').pop(); // El nombre del archivo será el último segmento de la URL
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function addBono(e, idCliente) {
        e.preventDefault();

        let idBono = $('#select-bono_e').val();

        if (idBono !== null) {
            $.ajax({
                url: 'clientes/acciones/insertar_bono.php',
                method: 'POST',
                data: {
                    "id_cliente": idCliente,
                    "id_bono": idBono
                },
                success: function (resp) {
                    var response = JSON.parse(resp);

                    if (response.success) {
	                        $('#select-bono_e').val(null).trigger('change');
	
	                        renderBonos(idCliente);
	                        cargarDeudasPaciente(idCliente);
	                    } else {
                        Swal.fire({
                            title: 'Error al añadir bono.',
                            text: response.message,
                            icon: 'error',
                            confirmButtonText: 'Cerrar'
                        });
                    }
                }
            });
        } else {
            Swal.fire({
                title: 'Seleccione un bono primero.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

	    function renderBonos(idCliente) {
        let divBonos = $('#div_bonos');

        return $.ajax({
            url: 'clientes/acciones/listar_bonos_cliente.php',
            method: 'POST',
            data: {
                "id_cliente": idCliente
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    divBonos.empty();
                    divBonos.append(response.bonos);
                }
            }
        });
    }

    function renderVolantes(idCliente) {
        let divVolantes = $('#div_volantes');

        return $.ajax({
            url: 'clientes/acciones/listar_volantes_cliente.php',
            method: 'POST',
            data: {
                "id_cliente": idCliente
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    divVolantes.empty();
                    divVolantes.append(response.volantes);
                }
            }
        });
    }

    function calcularRestantes(index) {
        var $fila = $('#div_bonos tr').eq(index);

        var sesiones_totales = parseInt($fila.find('td').eq(3).find('input').val());
        var sesiones_gastadas = parseInt($fila.find('td').eq(4).find('input').val());

        $fila.find('td').eq(5).find('input').val(sesiones_totales - sesiones_gastadas);
    }

    function saveBonoEdicion(e, index, idDetalle, idCliente) {
        e.preventDefault();

        var $fila = $('#div_bonos tr').eq(index);

        // Recoger los datos editados de la fila
        var registro = {
            sesiones_totales: $fila.find('td').eq(3).find('input').val(),
            sesiones_gastadas: $fila.find('td').eq(4).find('input').val(),
            sesiones_restantes: $fila.find('td').eq(5).find('input').val()
        };

        // Validar campos obligatorios
        if (!registro.sesiones_totales || !registro.sesiones_gastadas || !registro.sesiones_restantes) {
            Swal.fire({
                title: 'Rellene todos los campos.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        // Enviar los datos al servidor para guardar la edición
        $.ajax({
            type: 'POST',
            url: 'clientes/acciones/editar_registro.php',
            data: {
                "registro": JSON.stringify(registro),
                "id_registro": idDetalle
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: 'Línea editada correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    });
	                    setTimeout(function () {
	                        renderBonos(idCliente);
	                        cargarDeudasPaciente(idCliente);
	                        Swal.close();
	                    }, 1000);
                } else {
                    Swal.fire({
                        title: 'Error al editar línea.',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    function deleteBono(e, id_registro, idCliente) {
        e.preventDefault();

        Swal.fire({
            title: "¿Está seguro de que desea borrar el registro?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'clientes/acciones/borrar_registro.php',
                    method: 'POST',
                    data: {
                        "id_registro": id_registro,
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: 'Registro eliminado correctamente',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });
	                            setTimeout(function () {
	                                renderBonos(idCliente)
	                                cargarDeudasPaciente(idCliente);
	                                Swal.close();
	                            }, 1500);
                        } else {
                            Swal.fire({
                                title: data.message,
                                icon: 'error',
                                confirmButtonText: 'Ok!'
                            });
                            setTimeout(function () {
                                Swal.close();
                            }, 1500);
                        }
                    }
                });
            }
        });
    }

    function calcularEdad(fechaNacimiento, nuevo) {
        let editar = "";
        if (!nuevo) {
            editar = "_e";
        }

        if (fechaNacimiento) {
            // Calcular edad a partir de la fecha de nacimiento
            var hoy = new Date();
            var nacimiento = new Date(fechaNacimiento);
            var edad = hoy.getFullYear() - nacimiento.getFullYear();
            var m = hoy.getMonth() - nacimiento.getMonth();
            if (m < 0 || (m === 0 && hoy.getDate() < nacimiento.getDate())) {
                edad--;
            }
            // Si existe el campo edad, lo rellenamos
            var campoEdad = document.getElementById('edad' + editar);
            if (campoEdad) {
                campoEdad.value = edad;
            }
        }
    }

        function cargarHistorialClinico(){
        var idEspecialidad = $('#select-especilidad_historial_clinico_e').val();
        var fechaInicio = $('#input_fecha_inicio_historial_clinico_e').val();
        var fechaFin = $('#input_fecha_fin_historial_clinico_e').val();
        var idCita = $('#id_cita').val();
        var idCliente = $('#id_cliente').val();
        return $.ajax({
            url: 'citas/acciones/obtener_historial_clinico.php',
            method: 'POST',
            data: {
                idEspecialidad: idEspecialidad,
                idCliente: idCliente,
                fechaInicio: fechaInicio,
                fechaFin: fechaFin,
                idCita: idCita,
                idCliente: idCliente
            },
            dataType: 'json',
            success: function (resp) {
                $('#div_cargar_historial_clinico_citas').html(resp.html);

            }
        });
    }
    
    function addHistorialClinico(idCita){
        //obtenemos los datos del historial clinico
        var descripcion = $('#descripcion_añadir_historial_clinico_e').val();
        var tipo = $('#tipo_añadir_historial_clinico_e').val();
        var idEspecialidad = $('#select-especilidad_historial_clinico_e').val();
        var idCliente = $('#id_cliente').val();
        //si idCita no viene poner a 0
        if (!idCita) {
            idCita = 0;
        }


        $.ajax({
            url: 'citas/acciones/insertar_historial_clinico.php',
            method: 'POST',
            data: {
                idCita: idCita,
                descripcion: descripcion,
                tipo: tipo,
                idEspecialidad: idEspecialidad,
                idCliente: idCliente
            },
            dataType: 'json',
            success: function (resp) {
                if(resp.success){
                    $('#descripcion_añadir_historial_clinico_e').val('');
                    $('#tipo_añadir_historial_clinico_e').val('');
                    cargarHistorialClinico();
                }else{
                    Swal.fire({
                        title: 'Error al añadir el historial clínico, seleccione una especialidad.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    function cargarConsentimientos(){
        var idEspecialidad = $('#select-especilidad_consentimientos_e').val();
		        var idTipoConsentimiento = $('#select-consentimiento_e').val();
        var idCliente = $('#id_cliente').val();

        return $.ajax({
            url: 'clientes/acciones/obtener_consentimientos_cliente.php',
            method: 'POST',
            data: {
                idEspecialidad: idEspecialidad,
	            idTipoConsentimiento: idTipoConsentimiento,
                idCliente: idCliente
            },
            dataType: 'json',
            success: function (resp) {
                $('#div_cargar_consentimientos_clientes').html(resp.html);
            }
        });
    }
    
	    function añadirConsentimiento(idCliente){
	        var idEspecialidad = $('#select-especilidad_consentimientos_e').val();
	        var idTipoConsentimiento = $('#select-consentimiento_e').val();
	        var consentimientoData = $('#select-consentimiento_e').select2('data');
            var idTecnicoConsentimiento = $('#select-tecnico_consentimientos_e').val();
	        var tipoConsentimiento = consentimientoData.length ? consentimientoData[0].text : '';

	        if (!idCliente) {
	            idCliente = $('#id_cliente').val();
        }

        $.ajax({
            url: 'clientes/acciones/insertar_consentimiento_cliente.php',
            method: 'POST',
            data: {
		                idCliente: idCliente,
		                idEspecialidad: idEspecialidad,
		                idTipoConsentimiento: idTipoConsentimiento,
		                tipoConsentimiento: tipoConsentimiento,
                        idTecnicoConsentimiento: idTecnicoConsentimiento
	            },
	            dataType: 'json',
	            success: function (resp) {
	                if(resp.success){
                        $('#select-especilidad_consentimientos_e').val(null).trigger('change');
	                    $('#select-consentimiento_e').val(null).trigger('change');
                        $('#select-tecnico_consentimientos_e').val(null).trigger('change');
	                    cargarConsentimientos();
	                }else{
	                    Swal.fire({
	                        title: 'Error al añadir el consentimiento, revise especialidad y consentimiento.',
	                        icon: 'error',
	                        confirmButtonText: 'Cerrar'
	                    });
                }
            }
        });
    }

    function editarDetalleConsentimiento(e, id_detalle){
        e.preventDefault();
        var fecha = $('#fecha_linea_consentimiento_' + id_detalle).val();
        var tipoConsentimiento = $('#tipo_linea_consentimiento_' + id_detalle).val();
        var firmado = $('#firmado_linea_consentimiento_' + id_detalle).val();

        $.ajax({
            url: 'clientes/acciones/editar_linea_consentimiento_cliente.php',
            method: 'POST',
            data: {
	                idDetalle: id_detalle,
	                fecha: fecha,
	                tipoConsentimiento: tipoConsentimiento,
	                firmado: firmado
            },
            dataType: 'json',
            success: function (resp) {
                if(resp.success){
                    Swal.fire({
                        title: 'Consentimiento editado correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar',
                        timer: 2000,
                        timerProgressBar: true
                    });
                    cargarConsentimientos();
                }else{
                    Swal.fire({
                        title: 'Error al editar el consentimiento.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    function eliminarDetalleConsentimiento(e, id_detalle){
        e.preventDefault();
        Swal.fire({
            title: '¿Está seguro de que desea eliminar este consentimiento?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'No, cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'clientes/acciones/eliminar_linea_consentimiento_cliente.php',
                    method: 'POST',
                    data: {
                        idDetalle: id_detalle
                    },
                    dataType: 'json',
                    success: function (resp) {
                        if(resp.success){
                            Swal.fire({
                                title: 'Consentimiento eliminado correctamente.',
                                icon: 'success',
                                confirmButtonText: 'Cerrar',
                                timer: 2000,
                                timerProgressBar: true
                            });
                            cargarConsentimientos();
                        }else{
                            Swal.fire({
                                title: 'Error al eliminar el consentimiento.',
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

	function editarDetalleHistorialClinico(e, id_detalle){
        e.preventDefault();
        //obtenemos los parametros de fecha hora descripcion y tipo
        var fecha = $('#fecha_linea_historial_clinico_'+id_detalle).val();
        var descripcion = $('#descripcion_linea_historial_clinico_'+id_detalle).val();
        var tipo = $('#tipo_linea_historial_clinico_'+id_detalle).val();
        var hora = $('#hora_linea_historial_clinico_'+id_detalle).val();

        $.ajax({
            url: 'citas/acciones/editar_linea_historial_clinico.php',
            method: 'POST',
            data: {
                idDetalle: id_detalle,
                fecha: fecha,
                descripcion: descripcion,
                tipo: tipo,
                hora: hora
            },
            dataType: 'json',
            success: function (resp) {
                if(resp.success){
                    Swal.fire({
                        title: 'Detalle de historial clínico editado correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar',
                        timer: 2000,
                        timerProgressBar: true
                    });
                    cargarHistorialClinico();
                }else{
                    Swal.fire({
                        title: 'Error al editar el historial clínico.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }
    function eliminarDetalleHistorialClinico(e, id_detalle){
        e.preventDefault();
        Swal.fire({
            title: '¿Está seguro de que desea eliminar este detalle del historial clínico?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'No, cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'citas/acciones/eliminar_linea_historial_clinico.php',
                    method: 'POST',
                    data: {
                        idDetalle: id_detalle
                    },
                    dataType: 'json',
                    success: function (resp) {
                        if(resp.success){
                            Swal.fire({
                                title: 'Detalle de historial clínico eliminado correctamente.',
                                icon: 'success',
                                confirmButtonText: 'Cerrar',
                                timer: 2000,
                                timerProgressBar: true
                            });
                            cargarHistorialClinico();
                        }else{
                            Swal.fire({
                                title: 'Error al eliminar el historial clínico.',
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

    function abrirFichaHistorialClinico(e, id, ventana){
        const nombreVentana = 'historial_clinico_' + id;
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);

        for (let v of ventanasAbiertas) {
            try {
                if (v.name === nombreVentana) {
                    ventanaExistente = v;
                    break;
                }
            } catch (err) {
                // Puede fallar si la ventana está en otra página o no cargada aún
            }
        }

        if (ventanaExistente && !ventana) {
            ventanaExistente.focus();
            return;
        }

        var modal = $('#modal_historial_clinico_detalle');

        if (ventana) {
            $.ajax({
                url: 'citas/body_historial_clinico_detalle.php',
                method: 'POST',
                data: {idHistorialClinico: id},
                success: function (resp) {
                    $('#body_modal_historial_clinico_detalle').html(resp);
                    modal.modal('show');
                }
            });
        } else {
            if (e && typeof e.preventDefault === 'function') {
                e.preventDefault();
            }

            sessionStorage.setItem('id_historial_clinico', id);
            // Abrimos una nueva ventana y guardamos la referencia
            let nuevaVentana = window.open('inicio.php?page=citas/listado', nombreVentana, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
                nuevaVentana.focus();
            }
            sessionStorage.removeItem('id_historial_clinico');
        }
    }


    //FUNCIONES IMPORTAR/EXPORTAR
    function modalExportar() {
        var modal = $('#modal_exportar');

        $.ajax({
            url: 'clientes/body_exportar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_exportar').html(response);
                // Mostrar el modal
                modal.modal('show');

                var selectPreferenciaContacto = $('#select_preferencia_contacto_exportar');
                var selectFuenteCaptacion = $('#select_fuente_captacion_exportar');

                selectPreferenciaContacto.select2({
                    theme: "bootstrap-5",
                    width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
                    placeholder: $(this).data('placeholder'),
                    allowClear: true,
                    dropdownParent: modal,
                    ajax: {
                        url: 'preferencias_contacto/acciones/select2_preferencias_contacto.php',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return {
                                q: params.term
                            };
                        },
                        processResults: function (data) {
                            return {
                                results: data
                            };
                        },
                        cache: true
                    }
                });

                selectFuenteCaptacion.select2({
                    theme: "bootstrap-5",
                    width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
                    placeholder: $(this).data('placeholder'),
                    allowClear: true,
                    dropdownParent: modal,
                    ajax: {
                        url: 'fuentes_captacion/acciones/select2_fuentes_captacion.php',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return {
                                q: params.term
                            };
                        },
                        processResults: function (data) {
                            return {
                                results: data
                            };
                        },
                        cache: true
                    }
                });
            }
        });
    }

    function exportarDatos(e) {
        e.preventDefault();
        document.getElementById('form_exportar').submit();
    }

    function modalImportar(tipo) {
        var modal = $('#modal_importar');

        $.ajax({
            url: 'clientes/body_importar.php',
            method: 'POST',
            data: {
                "tipo": tipo
            },
            success: function (response) {
                $('#body_modal_importar').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function importarDatos(e) {
        e.preventDefault();
        // Obtener el formulario
        var form = document.getElementById('form_importar');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'clientes/acciones/importar_datos.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Importación realizada correctamente!',
                        text: `Insertados: ${response.insertados}
                               Actualizados: ${response.actualizados}
                               Errores: ${response.errores}`,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#modal_importar').modal('hide');
                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                    }, 1000);
                } else {
                    Swal.fire({
                        title: '¡Error!',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }
    function modalSesionesGastadas(idBono, ventana) {
         // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_sesiones_gastadas_bono") && v.document.getElementById("id_sesiones_gastadas_bono").value == idBono) {
                    ventanaExistente = v;
                    break;
                }
            } catch (e) {
                // Puede fallar si la ventana está en otra página o no cargada aún
            }
        }

        if (ventanaExistente && !ventana) {
            ventanaExistente.focus();
            return;
        }
        if (ventana) {
            var modal = $('#modal_sesiones_gastadas_bono');

            $.ajax({
                url: 'clientes/body_bonos_sesiones_gastadas.php',
                method: 'POST',
                data: {
                    "id_bono": idBono
                },
                success: function (response) {
                    response = JSON.parse(response);
                    $('#body_modal_sesiones_gastadas_bono').html(response.html);
                    // Mostrar el modal
                    modal.modal('show');
                }
            });
        }else{
            sessionStorage.setItem('id_sesiones_gastadas_bono', idBono);
            // Abrimos una nueva ventana y guardamos la referencia
            let nuevaVentana = window.open('inicio.php?page=clientes/listado', 'sesiones_gastadas_bono_' + idBono, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
                nuevaVentana.focus();
            }
            sessionStorage.removeItem('id_sesiones_gastadas_bono');
        }
    }

    function modalSesionesVolantesGastadas(idVolante, ventana) {
         // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_sesiones_gastadas_volante") && v.document.getElementById("id_sesiones_gastadas_volante").value == idVolante) {
                    ventanaExistente = v;
                    break;
                }
            } catch (e) {
                // Puede fallar si la ventana está en otra página o no cargada aún
            }
        }

        if (ventanaExistente && !ventana) {
            ventanaExistente.focus();
            return;
        }
        if (ventana) {
            var modal = $('#modal_sesiones_gastadas_volante');

            $.ajax({
                url: 'clientes/body_volantes_sesiones_gastadas.php',
                method: 'POST',
                data: {
                    "id_volante": idVolante
                },
                success: function (response) {
                    response = JSON.parse(response);
                    $('#body_modal_sesiones_gastadas_volante').html(response.html);
                    // Mostrar el modal
                    modal.modal('show');
                }
            });
        }else{
            sessionStorage.setItem('id_sesiones_gastadas_volante', idVolante);
            // Abrimos una nueva ventana y guardamos la referencia
            let nuevaVentana = window.open('inicio.php?page=clientes/listado', 'sesiones_gastadas_volante_' + idVolante, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
                nuevaVentana.focus();
            }
            sessionStorage.removeItem('id_sesiones_gastadas_volante');
        }
    }

    function abrirCitaBonosGastados(idCita, ventana) {
        //obtenemos el id_cita y la almacenamos en sessionStorage para abrir la cita en la ventana de citas
        sessionStorage.setItem('id_cita', idCita);
        if (ventana) {
           window.open('inicio.php?page=citas/listado', 'cita_' + idCita, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
        }
        //borramos  
        sessionStorage.removeItem('id_cita');
    }
    function cargarHistorialCitas() {
        var idEspecialidad = $('#select-especilidad_historial_e').val();
        var idCliente = $('#id_cliente').val();
        var fechaInicio = $('#input_fecha_inicio_historial_e').val();
        var fechaFin = $('#input_fecha_fin_historial_e').val();
        var estadoCita = $('#select-estado_historial_e').val();
        return $.ajax({
            url: 'citas/acciones/obtener_historial_citas.php',
            method: 'POST',
            data: {
                idEspecialidad: idEspecialidad,
                idCliente: idCliente,
                fechaInicio: fechaInicio,
                fechaFin: fechaFin,
                estadoCita: estadoCita
            },
            success: function (resp) {
                $('#div_cargar_historial_citas').html(resp);

            }
        });
    }
    function abrirCita(idCita) {
        sessionStorage.setItem('id_cita', idCita);
        window.open('inicio.php?page=citas/listado', 'cita_' + idCita, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
        sessionStorage.removeItem('id_cita');
    }
	    function firmarConsentimientoPorTecnico(e, id_consentimiento){
	        if (e && e.preventDefault) {
	            e.preventDefault();
	        }

	        var idCliente = $('#id_cliente').val();
	        var haFirmado = false;
	        var canvas = null;
	        var context = null;

	        Swal.fire({
	            title: 'Firma del técnico',
	            html: '<div style="display:flex;justify-content:center;">' +
	                '<canvas id="lienzo_firma_tecnico" width="420" height="420" style="width:min(100%,420px);aspect-ratio:1/1;border:2px solid #111;background:#fff;touch-action:none;"></canvas>' +
	                '</div>',
	            showCancelButton: true,
	            confirmButtonText: 'Guardar firma',
	            cancelButtonText: 'Cancelar',
	            didOpen: function () {
	                canvas = document.getElementById('lienzo_firma_tecnico');
	                context = canvas.getContext('2d');
	                var dibujando = false;
	                var ultimoX = 0;
	                var ultimoY = 0;

	                function prepararLienzo() {
	                    context.fillStyle = '#ffffff';
	                    context.fillRect(0, 0, canvas.width, canvas.height);
	                    context.strokeStyle = '#111111';
	                    context.lineWidth = 3;
	                    context.lineCap = 'round';
	                    context.lineJoin = 'round';
	                }

	                function obtenerPosicion(evento) {
	                    var rect = canvas.getBoundingClientRect();
	                    var punto = evento.touches ? evento.touches[0] : evento;

	                    return {
	                        x: (punto.clientX - rect.left) * (canvas.width / rect.width),
	                        y: (punto.clientY - rect.top) * (canvas.height / rect.height)
	                    };
	                }

	                function comenzarTrazo(evento) {
	                    evento.preventDefault();
	                    dibujando = true;
	                    var posicion = obtenerPosicion(evento);
	                    ultimoX = posicion.x;
	                    ultimoY = posicion.y;
	                }

	                function trazar(evento) {
	                    if (!dibujando) {
	                        return;
	                    }

	                    evento.preventDefault();
	                    var posicion = obtenerPosicion(evento);
	                    context.beginPath();
	                    context.moveTo(ultimoX, ultimoY);
	                    context.lineTo(posicion.x, posicion.y);
	                    context.stroke();
	                    ultimoX = posicion.x;
	                    ultimoY = posicion.y;
	                    haFirmado = true;
	                }

	                function terminarTrazo(evento) {
	                    if (evento) {
	                        evento.preventDefault();
	                    }
	                    dibujando = false;
	                }

	                prepararLienzo();
	                canvas.addEventListener('mousedown', comenzarTrazo);
	                canvas.addEventListener('mousemove', trazar);
	                canvas.addEventListener('mouseup', terminarTrazo);
	                canvas.addEventListener('mouseleave', terminarTrazo);
	                canvas.addEventListener('touchstart', comenzarTrazo, { passive: false });
	                canvas.addEventListener('touchmove', trazar, { passive: false });
	                canvas.addEventListener('touchend', terminarTrazo, { passive: false });
	            },
	            preConfirm: function () {
	                if (!haFirmado) {
	                    Swal.showValidationMessage('Debes dibujar la firma antes de guardar.');
	                    return false;
	                }

	                return $.ajax({
	                    url: 'clientes/acciones/guardar_firma_tecnico_consentimiento.php',
	                    method: 'POST',
	                    dataType: 'json',
	                    data: {
	                        id_cliente: idCliente,
	                        id_consentimiento: id_consentimiento,
	                        firma_base64: canvas.toDataURL('image/png')
	                    }
	                }).then(function (resp) {
	                    if (!resp.success) {
	                        Swal.showValidationMessage(resp.message || 'No se pudo guardar la firma.');
	                        return false;
	                    }

	                    return resp;
	                }).catch(function () {
	                    Swal.showValidationMessage('No se pudo guardar la firma.');
	                    return false;
	                });
	            }
	        }).then(function (result) {
	            if (result.isConfirmed) {
	                Swal.fire({
	                    title: 'Firma del técnico guardada correctamente.',
	                    icon: 'success',
	                    confirmButtonText: 'Cerrar',
	                    timer: 2000,
	                    timerProgressBar: true
	                });
                    cargarConsentimientos();
	            }
	        });
	    }

	    function cargarDeudasPaciente(idCliente) {
	        if (!idCliente) {
	            idCliente = $('#id_cliente').val();
	        }
	        if (!idCliente) {
	            return;
	        }

		        return $.ajax({
		            url: 'clientes/acciones/obtener_deudas_cliente.php',
		            method: 'POST',
		            dataType: 'json',
		            data: {
		                id_cliente: idCliente,
		                fecha_inicio: $('#deuda_fecha_inicio_e').val(),
		                fecha_fin: $('#deuda_fecha_fin_e').val()
		            },
	            success: function (resp) {
	                if (!resp.success) {
	                    $('#div_deudas_paciente').html('<div class="text-center text-danger p-3">No se pudieron cargar las deudas.</div>');
	                    return;
	                }

		                $('#div_deudas_paciente').html(resp.html);
		                iniciarTablaDeudasPaciente();
		                $('#deuda_total_adeudado_e').text(resp.resumen_formateado.total_adeudado);
	                $('#deuda_pagos_realizados_e').text(resp.resumen_formateado.pagos_realizados);
	                $('#deuda_pagos_pendientes_e').text(resp.resumen_formateado.pagos_pendientes);
	                $('#total_adeudado_e').val(resp.resumen_formateado.total_adeudado.replace(' €', ''));
	                $('#pagos_realizados_e').val(resp.resumen_formateado.pagos_realizados.replace(' €', ''));
	                $('#pagos_pendientes_e').val(resp.resumen_formateado.pagos_pendientes.replace(' €', ''));

	                if (table && $.fn.DataTable.isDataTable(table)) {
	                    table.DataTable().ajax.reload(null, false);
	                }
	            }
		        });
		    }

		    function iniciarTablaDeudasPaciente() {
		        var tablaDeudas = $('#tabla_deudas_paciente');
		        if (!tablaDeudas.length || !$.fn.DataTable) {
		            return;
		        }

		        if ($.fn.DataTable.isDataTable(tablaDeudas)) {
		            tablaDeudas.DataTable().destroy();
		        }

		        var datatableDeudas = tablaDeudas.DataTable({
		            paging: false,
		            searching: false,
		            info: false,
		            ordering: true,
		            order: [[0, 'desc']],
		            columnDefs: [
		                { targets: [0, 3, 4], orderable: true },
		                { targets: [1, 2, 5], orderable: false }
		            ],
		            language: {
		                "sZeroRecords": "No se encontraron resultados",
		                "sEmptyTable": "Sin movimientos de deuda.",
		                "oAria": {
		                    "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
		                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
		                }
		            }
		        });

		        tablaDeudas.off('click.detallePresupuesto', '.desplegar-presupuesto-deuda')
		            .on('click.detallePresupuesto', '.desplegar-presupuesto-deuda', function () {
		                var boton = $(this);
		                var fila = boton.closest('tr');
		                var registro = datatableDeudas.row(fila);
		                var abierto = registro.child.isShown();
		                if (abierto) {
		                    registro.child.hide();
		                } else {
		                    var plantilla = fila.find('template.detalle-presupuesto-deuda')[0];
		                    if (!plantilla) {
		                        return;
		                    }
		                    registro.child(plantilla.innerHTML).show();
		                }
		                boton.attr('aria-expanded', abierto ? 'false' : 'true');
		                boton.find('.indicador-despliegue').html(abierto ? '&#9656;' : '&#9662;');
		            });
		    }

		    function limpiarFiltrosDeudasPaciente() {
		        $('#deuda_fecha_inicio_e').val('');
		        $('#deuda_fecha_fin_e').val('');
		        cargarDeudasPaciente();
		    }

		    function abrirDocumentoDeuda(tipoDocumento, idDocumento) {
		        idDocumento = parseInt(idDocumento || 0);

		        switch (tipoDocumento) {
		            case 'cobro':
		                sessionStorage.setItem('id_cobro', idDocumento);
		                window.open('inicio.php?page=cobros/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
		                sessionStorage.removeItem('id_cobro');
		                break;
		            case 'factura':
		                sessionStorage.setItem('id_factura', idDocumento);
		                window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
		                sessionStorage.removeItem('id_factura');
		                break;
		            case 'cita':
		                sessionStorage.setItem('id_cita', idDocumento);
		                window.open('inicio.php?page=citas/listado', 'cita_' + idDocumento, 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800');
		                sessionStorage.removeItem('id_cita');
		                break;
		            case 'bono':
		                $('#bonos-tab').tab('show');
		                renderBonos($('#id_cliente').val());
		                break;
		            case 'plan_tratamiento':
		                sessionStorage.setItem('id_plan_tratamiento', idDocumento);
		                window.open('inicio.php?page=planes_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
		                sessionStorage.removeItem('id_plan_tratamiento');
		                break;
		        }
		    }

		    function formatearEuros(valor) {
	        valor = parseFloat(valor || 0);
	        return valor.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €';
	    }
        function cobrarBono(idBono, idCliente) {
            $.ajax({
                url: 'clientes/acciones/cobrar_bono.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    id_bono: idBono,
                    id_cliente: idCliente
                },
                success: function (resp) {
                    if (resp.success) {
                        Swal.fire({
                            title: 'Bono cobrado correctamente.',
                            icon: 'success',
                            confirmButtonText: 'Cerrar',
                            timer: 2000,
                            timerProgressBar: true
                        });
                        //abrimos el bono generado
                        if (resp.id_cobro) {
                            verCobroBono(resp.id_cobro);
                        }
                        //listamos de nuevo los bonos para actualizar el estado
                        renderBonos(idCliente);
                        cargarDeudasPaciente(idCliente);
                    } else {
                        cerrarVentanaDocumento(ventanaDocumento);
                        Swal.fire({
                            title: 'Error al cobrar el bono.',
                            text: resp.message || 'Inténtalo de nuevo.',
                            icon: 'error',
                            confirmButtonText: 'Cerrar'
                        });
                    }
                }
            });
        }
         function verCobroBono(idCobro) {
            sessionStorage.setItem('id_cobro', idCobro);
            window.open('inicio.php?page=cobros/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
            sessionStorage.removeItem('id_cobro');
        }
	</script>
