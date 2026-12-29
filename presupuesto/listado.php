<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Presupuestos</h5>
            <?php if (comprobarPermiso('crear_presupuesto')): ?>
                <div>
                    <button class="btn btn-primary" onclick="modalImportar('presupuesto')"><i
                                class="fa-solid fa-file-import"></i>
                        Importar
                    </button>
                    <button class="btn btn-success"
                            onclick="sessionStorage.setItem('nuevo_presupuesto', true);modalNuevoPresupuesto(false)"><i
                                class="fa-solid fa-plus"></i> Nuevo
                </div>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <!-- <div id="botones_superiores" style="display: none; justify-content: center;">
            <button class="btn btn-primary" id="nueva_albaran_boton_superior" style="margin-right: 10px;"><i
                        class="fa-solid"></i>&nbsp;Nuevo Albarán
            </button>
            <button class="btn btn-primary" id="nueva_factura_boton_superior" style="margin-right: 10px;"><i
                        class="fa-solid"></i>&nbsp;Nueva Factura
            </button>
        </div> -->
        <div style="overflow-x:auto;">
            <table id="tabla_presupuesto" class="table table-striped">
                <thead>
                <tr>
                    <th>Número</th>
                    <th>Código Cliente</th>
                    <th>Nombre Cliente</th>
                    <th>Valor</th>
                    <th>Fecha</th>
                    <!-- <th>Pedido</th> -->
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<!-- Modal Crear Presupuesto-->
<div class="modal" id="modal_nuevo_presupuesto" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de presupuesto nuevo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_presupuesto">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="boton_crear_presupuesto" onclick="comprobarDatos(event, true)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'detalles/script_detalles.php' ?>
<!-- Modal Editar Presupuesto-->
<div class="modal" id="modal_editar_presupuesto" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar presupuesto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_presupuesto">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button class="btn btn-primary" onclick="modalImportarLineas('presupuesto', null)"><i
                                class="fa-solid fa-file-import"></i> Importar
                    </button>
                    <button class="btn btn-primary" onclick="imprimirPresupuesto(null)"><i
                                class="fa-solid fa-print"></i> Imprimir
                    </button>
                    <button class="btn btn-dark" onclick="modalEnvioCorreo(null, 'presupuesto')"><i
                                class="fa-solid fa-envelope"></i> Email PP
                    </button>
                    <?php if (comprobarPermiso('editar_presupuesto')): ?>
                    <button type="button" class="btn btn-success" id="boton_guardar_presupuesto"
                            onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Envio Correo-->
<div class="modal" id="modal_envio_correo" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Envío presupuesto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_envio_correo">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-enviar" onclick="enviarCorreo(event)"><i
                                class="fa-solid fa-paper-plane"></i>&nbsp;Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Crear Cliente-->
<div class="modal" id="modal_nuevo_cliente" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Crear cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_cliente">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="comprobarDatosCliente(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Importar-->
<div class="modal" id="modal_importar" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" style="background-color: rgba(255,255,255,0.8)">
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
<!-- Modal Odontograma -->
<div class="modal" id="modal_odontograma" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Odontograma</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_odontograma">
            </div>
        </div>
    </div>
</div>
<!-- Modal Plan Trataniento -->
<div class="modal custom-modal" id="modal_plan_tratamiento" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" data-bs-backdrop="static" style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Generar plan de tratamiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_plan_tratamiento">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-importar" onclick="generarPlanTratamiento(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Generar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    //VARIABLES NECESARIAS
    var table = $('#tabla_presupuesto');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
        const ultimoIdPresupuesto = sessionStorage.getItem('id_presupuesto');
        const nuevoPresupuesto = sessionStorage.getItem('nuevo_presupuesto');
        if (ultimoIdPresupuesto) {
            modalEditarPresupuesto(ultimoIdPresupuesto, true);
            sessionStorage.removeItem('id_presupuesto');
        }
        if (nuevoPresupuesto) {
            modalNuevoPresupuesto(true);
            sessionStorage.removeItem('nuevo_presupuesto');
        }
        sessionStorage.removeItem('id_presupuesto');
        sessionStorage.removeItem('nuevo_presupuesto');

        window.addEventListener("focus", function(event) 
        { 
            refrescarTabla();
        });
    });

    function iniciarTabla() {
        table.DataTable({
            "processing": true,
            "serverSide": true,
            "ajax": "presupuesto/acciones/listar_presupuesto.php",
            "columns": [
                {"data": "numero_presupuesto"},
                {"data": "codigo_cliente"},
                {"data": "nombre_fiscal_cliente"},
                {"data": "total", "className": "text-end"},
                {"data": "fecha"},
                {"data": "estado"},
                {
                    "data": "id_presupuesto", "orderable": false, "searchable": false,
                    "render": function (data, type, row, meta) {


                        // Verificar si ya tiene factura
                        const tieneFactura = row.tiene_factura == 1;
                        const disabledFactura = tieneFactura ? 'disabled' : '';
                        const numeroFactura = row.numero_factura == 0 ? "Borrador "+row.numero_borrador : ("Factura "+row.numero_factura || '');
                        const titleFactura = tieneFactura ? `title="Ya convertido a factura: ${numeroFactura}"` : '';
                        const textoBotonFactura = tieneFactura ? ` ${numeroFactura}` : 'Factura';

                        return `<div style="display: flex; justify-content: center; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarPresupuesto('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-primary" onclick="imprimirPresupuesto('${data}')"><i class="fa-solid fa-print"></i> Imprimir</button>
                                    <button class="btn btn-dark" onclick="modalEnvioCorreo('${data}', 'presupuesto')"><i class="fa-solid fa-envelope"></i> Email PP</button>
                                    <?php if (comprobarPermiso('crear_factura-desde-presupuesto')): ?>
                                    <button class="btn btn-info" style="min-width:125px;" onclick="nuevaFactura('${data}')"${titleFactura} ${disabledFactura}><i class="fa-solid fa-file-invoice-dollar"></i> ${textoBotonFactura}</button>
                                    <?php endif; ?>
                                </div>
                            `;
                    }
                }
            ],
            "order": [
                [0, 'desc']
            ],
            language: {
                "sProcessing": "Procesando...",
                "sLengthMenu": "Mostrar _MENU_ registros",
                "sZeroRecords": "No se encontraron resultados",
                "sEmptyTable": "Ningún dato disponible en esta tabla",
                "sInfo": "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
                "sInfoFiltered": "(filtrado de un total de _MAX_ registros)",
                "sSearch": "Buscar:",
                "sInfoThousands": ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst": "Primero",
                    "sLast": "Último",
                    "sNext": "Siguiente",
                    "sPrevious": "Anterior"
                },
                "oAria": {
                    "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
                }
            }
        });
        $('#tabla_presupuesto tbody').on('click', 'tr', function () {
            // const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            // ultimoCodigoCliente = data.codigo_cliente; // Almacenar el último código del cliente
            // id_presupuesto = data.id_presupuesto;
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
            // $('#botones_superiores').css('display', 'flex');
            // //si ese id presupuesto esta en la tabla convertidos y contiene un id_factura el boton de convertir a factura se deshabilita
            // $.ajax({
            //     url: 'presupuesto/acciones/comprobar_presupuesto_convertido_factura.php',
            //     method: 'POST',
            //     data: {"id_presupuesto": id_presupuesto},
            //     success: function (resp) {
            //         if (resp == 1) {
            //             $('#nueva_factura_boton_superior').css('display', 'none');
            //         } else {
            //             $('#nueva_factura_boton_superior').css('display', 'block');
            //         }
            //     }
            // });
            // $.ajax({
            //     url: 'presupuesto/acciones/comprobar_presupuesto_convertido_albaran.php',
            //     method: 'POST',
            //     data: {"id_presupuesto": id_presupuesto},
            //     success: function (resp) {
            //         if (resp == 1) {
            //             $('#nueva_albaran_boton_superior').css('display', 'none');
            //         } else {
            //             $('#nueva_albaran_boton_superior').css('display', 'block');
            //         }
            //     }
            // });

        });
        //doble click para editar
        $('#tabla_presupuesto tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_presupuesto = data.id_presupuesto;
            modalEditarPresupuesto(id_presupuesto, false);
        });

        // $('#nueva_factura_boton_superior').on('click', function () {
        //     if (id_presupuesto) {
        //         nuevaFactura(id_presupuesto); // Llamar a la función nuevaOrden con el último código del cliente
        //     }
        // });
        // $('#nueva_albaran_boton_superior').on('click', function () {
        //     if (id_presupuesto) {
        //         nuevoAlbaran(id_presupuesto); // Llamar a la función nuevaOrden con el último código del cliente
        //     }
        // });


    }

    function refrescarTabla() {
        table.DataTable().ajax.reload(null, false); // Recargar la tabla sin reiniciar la paginación
    }

    /*--------------------------------------------------------------------------*/
    function inicializarSelects(nuevo, modal) {
        var editar = "";
        var idCliente = "";
        var idVendedor = "";

        if (!nuevo) {
            editar = "_e";
            idCliente = $('#codigo_cliente').val();
            idVendedor = $('#vendedor').val();

        } else {
            idVendedor = $('#id_vendedor').val();
        }


        var selectCliente = $('#select-cliente' + editar);
        var selectVendedor = $('#select-vendedor' + editar);
        var selectIva = $('#select-iva' + editar);
        var selectArticulo = $('#select-articulo' + editar);
        var selectArticuloSub = $('#select-articulo_sub' + editar);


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
        }).on('select2:select', function (e) {
            var data = e.params.data;
            if (data.bloquear_ventas === 's') {
                alert('Este cliente tiene bloqueada las ventas.');
            }
            if (data.avisos) {
                alert('AVISO: ' + data.avisos);
            }
        });
        if (nuevo) {
            selectCliente.on('change', actualizarSeleccionPlantilla);
        }

        selectVendedor.select2({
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

        selectIva.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'tipos_iva/acciones/select2_tipos_iva.php',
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
                    // Capturar el valor del select de sub-almacén
                    return {
                        q: params.term,
                    };
                },
                processResults: function (data) {
                    // Modificar el texto para incluir el stock
                    data.forEach(function (item) {
                        if (typeof item.stock !== "undefined") {
                            item.text = item.text + " [Stock: " + item.stock + "]";
                        }
                    });
                    return {
                        results: data
                    };
                },
                cache: true
            }
        });
        //select articulo sub detelle
        selectArticuloSub.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'aviso/acciones/select2_articulos.php',
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    // Capturar el valor del select de sub-almacén
                    var subAlmacen = $('#id_sub_almacen_e').val() || 1;
                    var conStock = $('#check_stock_sub').is(':checked') ? 1 : 0; // Comprobar si el checkbox está marcado
                    var manoObra = $('#mano_obra_sub').is(':checked') ? 1 : 0; // Comprobar si el checkbox de mano obra está marcado

                    return {
                        q: params.term,
                        subalmacen: subAlmacen,// enviar el valor del sub-almacén
                        con_stock: conStock, // enviar el valor del checkbox
                        mano_obra: manoObra // enviar el valor del checkbox de mano obra
                    };
                },
                processResults: function (data) {
                    // Modificar el texto para incluir el stock
                    data.forEach(function (item) {
                        if (typeof item.stock !== "undefined") {
                            item.text = item.text + " [Stock: " + item.stock + "]";
                        }
                    });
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
                data: {id: idCliente},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectCliente.find("option[value='" + data.id + "']").length) {
                        selectCliente.val(data.id).trigger('change.select2');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectCliente.append(newOption).trigger('change.select2');
                    }
                }
            });
            $.ajax({
                url: 'usuarios/acciones/get_user_by_id.php',
                data: {id: idVendedor},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectVendedor.find("option[value='" + data.id + "']").length) {
                        selectVendedor.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectVendedor.append(newOption).trigger('change');
                    }
                }
            });
        } else {
            $.ajax({
                url: 'usuarios/acciones/get_user_by_id.php',
                data: {id: idVendedor},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectVendedor.find("option[value='" + data.id + "']").length) {
                        selectVendedor.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectVendedor.append(newOption).trigger('change');
                    }
                }
            });
        }
    }

    //METODOS PARA CREAR ORDENES DE TRABAJO
    function modalNuevoPresupuesto(ventana) {
        //capturamos modal
        var modal = $('#modal_nuevo_presupuesto');
        $.ajax({
            url: 'presupuesto/body_crear_presupuesto.php',
            method: 'POST',
            success: function (resp) {

                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nuevo_presupuesto').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    window.open('inicio.php?page=presupuesto/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    sessionStorage.removeItem('nuevo_presupuesto');
                }
                inicializarSelects(true, modal);

            }
        });
    }

    function actualizarSeleccionPlantilla() {
        var formulario = $('#form_crear_presupuesto');
        var selector = formulario.find('#select-plantilla');
        var tieneCliente = !!formulario.find('#select-cliente').val();
        var hayPlantillas = selector.find('option').length > 1;
        if (!tieneCliente) {
            selector.val('');
        }
        selector.prop('disabled', !tieneCliente || !hayPlantillas);

        var usaPlantilla = !!selector.val();
        formulario.find('#titulo, #select-iva, #select-vendedor, #nombre_doctor, #estado, #notas, #plantilla, input[name="valorar"]')
            .prop('disabled', usaPlantilla);
        formulario.find('#accordionExample, #totales-presupuesto').toggle(!usaPlantilla);

        var mensaje = 'Elige una plantilla para copiar sus datos.';
        if (!tieneCliente) {
            mensaje = 'Selecciona primero el cliente.';
        } else if (!hayPlantillas) {
            mensaje = 'Todavía no hay presupuestos guardados como plantilla.';
        } else if (usaPlantilla) {
            mensaje = 'Al guardar se copiarán los datos y se calculará el total con los precios vigentes.';
        }
        formulario.find('#ayuda-plantilla').text(mensaje);
    }

    //autorrellenar campos al seleccionar cliente
    function autorellenarCamposCliente(idCliente, nuevo) {
        var sufijo = nuevo ? '' : '_e';
        var formulario = $('#form_' + (nuevo ? 'crear' : 'editar') + '_presupuesto');
        var selector = formulario.find('#select-cliente' + sufijo);
        formulario.find('#cif' + sufijo + ', #telefono' + sufijo + ', #nombre_cliente, #codigo_cliente').val('');
        if (!idCliente) {
            return;
        }

        $.ajax({
            url: 'clientes/acciones/obtener_datos_cliente.php',
            method: 'POST',
            data: {idCliente: idCliente},
            dataType: 'json',
            success: function (datos) {
                if (selector.val() !== idCliente || datos.error) {
                    return;
                }

                formulario.find('#cif' + sufijo).val(datos.cif);
                formulario.find('#telefono' + sufijo).val([datos.telefono, datos.movil].filter(Boolean).join(' / '));
                formulario.find('#nombre_cliente').val(datos.nombre_fiscal);
                formulario.find('#codigo_cliente').val(datos.codigo_cliente);
                if (nuevo && datos.valor_iva !== '' && datos.valor_iva != null) {
                    var opcionIva = new Option(datos.valor_iva + '%', datos.valor_iva, true, true);
                    formulario.find('#select-iva').append(opcionIva).trigger('change');
                }
                if (datos.activo === 'si' || datos.activo === 'no') {
                    formulario.find('input[name="valorar"][value="' + datos.activo + '"]').prop('checked', true);
                }
            }
        });
    }

    //comprobar datos
    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if (!$('#select-cliente' + editar).val()) {
            validado = false;
        }

        if (!$('#fecha' + editar).val()) {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                crearPresupuesto();
            } else {
                editarPresupuesto();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    //crear presupuesto
    function crearPresupuesto() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_presupuesto');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        var nombreCliente = $('#select-cliente option:selected').text();
        formData.append('nombreCliente', nombreCliente);
        var botonGuardar = $('#boton_crear_presupuesto').prop('disabled', true);

        //enviamos por ajax
        $.ajax({
            url: 'presupuesto/acciones/crear_presupuesto.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    var ultimoId = response.ultimoId;

                    $('#modal_nuevo_presupuesto').modal('hide');

                    modalEditarPresupuesto(ultimoId, true);

                    Swal.fire({
                        title: 'Presupuesto creado correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            refrescarTabla();
                            // //editar presupuesto para que guarde datos calculados
                            // var noSwall = "noSwall";
                            // editarPresupuesto(noSwall);
                            $('#modal_nuevo_presupuesto').modal('hide');
                        }
                    });
                } else {
                    Swal.fire({
                        title: response.mensaje || 'Error al crear el presupuesto.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            },
            error: function () {
                Swal.fire({title: 'Error al crear el presupuesto.', icon: 'error'});
            },
            complete: function () {
                botonGuardar.prop('disabled', false);
            }
        });
    }

    //borrar presupuesto
    function borrarPresupuesto(idPresupuesto) {
        Swal.fire({
            title: '¿Estás seguro de que deseas borrar el presupuesto?',
            text: "¡No podrás revertir esto!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, borrarlo'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'presupuesto/acciones/borrar_presupuesto.php',
                    method: 'POST',
                    data: {idPresupuesto: idPresupuesto},
                    success: function (resp) {
                        if (resp) {
                            Swal.fire({
                                title: 'Presupuesto borrado correctamente.',
                                icon: 'success',
                                confirmButtonText: 'Cerrar'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    refrescarTabla();
                                }
                            });
                        } else {
                            Swal.fire({
                                title: 'Error al borrar el presupuesto.',
                                icon: 'error',
                                confirmButtonText: 'Cerrar'
                            });
                        }
                    }
                });
            }
        });
    }

    //modal editar presupuesto
    function modalEditarPresupuesto(id, ventana) {
        var modal = $('#modal_editar_presupuesto');
        $.ajax({
            url: 'presupuesto/body_editar_presupuesto.php',
            method: 'POST',
            data: {"idPresupuesto": id},
            success: function (resp) {
                var resp = JSON.parse(resp);
                if (ventana) {
                    $('#body_modal_editar_presupuesto').html(resp.htmlContent);
                        renderDetalles2(false, 'presupuestos_det', 'id_presupuesto', 'id_presupuesto_det', id)
                    modal.modal('show');
                } else {
                    //guardamos en el session el id del aviso
                    sessionStorage.setItem('id_presupuesto', id);
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=presupuesto/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    //borramos el session storage
                    sessionStorage.removeItem('id_presupuesto');
                }


                inicializarSelects(false, modal);
                if (resp.confirmado == 's') {
                    $('#boton_guardar_presupuesto').prop('disabled', true);
                } else {
                    $('#boton_guardar_presupuesto').prop('disabled', false);
                }
            }
        });
    }

    function editarPresupuesto(noSwal) {
        // Obtener el formulario
        var form = document.getElementById('form_editar_presupuesto');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        var formapago = $('#select-forma-pago_e option:selected').val();
        formData.append('formapago', formapago);

        $.ajax({
            url: 'presupuesto/acciones/editar_presupuesto.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                if (data.success == true ) {
                    if (noSwal !== true) {  
                        Swal.fire({
                            title: '¡Presupuesto editado correctamente!',
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });
                    } 
                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1500);

                    //asi refrescamos la tabla
                    modalEditarPresupuesto(formData.get('id_presupuesto'), true);
                }
                if (data.success == false) {
                    Swal.fire({
                        title: data.mensaje,
                        icon: 'error',
                        confirmButtonText: 'Ok!',
                        timer: 3000
                    });
                }
            }
        });
    }

    function deleteDetalle(e, id_detalle, index, id) {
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
                    url: 'detalles/borrar_det.php',
                    method: 'POST',
                    data: {
                        "id_detalle": id_detalle,
                        "tipo": 'presupuesto',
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
                                renderDetalles2(false, 'presupuestos_det', 'id_presupuesto', 'id_presupuesto_det', id);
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

    function deleteSubDetalle(e, id_detalle, id_origen) {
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
                    url: 'detalles/borrar_det.php',
                    method: 'POST',
                    data: {
                        "id_detalle": id_detalle,
                        "tipo": 'presupuesto'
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
                                renderDetallesSub2('presupuestos_det', 'id_presupuesto_det', id_origen)
                                Swal.close();
                            }, 1000);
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

    function imprimirPresupuesto(id) {
        if (id == null) {
            id = $('#id_presupuesto').val()
        }
        var tipo = 'presupuesto';
        window.open('presupuesto/acciones/imprimir_presupuesto.php?id_presupuesto=' + id + '&tipo=' + tipo, 'opopop', 'width=800,height=600,scrollbars=yes');
    }

    function imprimirProforma(id) {
        if (id == null) {
            id = $('#id_presupuesto').val()
        }
        var tipo = 'proforma';
        window.open('presupuesto/acciones/imprimir_proforma.php?id_presupuesto=' + id + '&tipo=' + tipo, 'opopop', 'width=800,height=600,scrollbars=yes');
    }

    function modalEnvioCorreo(id, tipo) {
        if (id == null) {
            id = $('#id_presupuesto').val()
        }

        var modal = $('#modal_envio_correo');

        $.ajax({
            url: 'presupuesto/body_envio_correo.php',
            method: 'POST',
            data: {
                "id_presupuesto": id,
                "tipo": tipo
            },
            success: function (response) {
                $('#body_modal_envio_correo').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function enviarCorreo(e) {
        e.preventDefault();

        if ($('#email').val() === "") {
            Swal.fire({
                title: 'Debe especificar una direccion de correo',
                icon: 'error',
                confirmButtonText: 'Ok!'
            });
        } else {
            // Referencia al botón
            const btn = $('#btn-enviar');
            const originalHTML = btn.html();

            // Cambiar a estado "enviando"
            btn.prop('disabled', true);
            btn.html('<i class="fa fa-spinner fa-spin"></i>&nbsp;Enviando...');

            var form = document.getElementById('form_envio_correo');
            var formData = new FormData(form);

            $.ajax({
                url: 'PHPMailer/enviar_doc.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    var data = JSON.parse(response);

                    // Restaurar el botón
                    btn.prop('disabled', false);
                    btn.html(originalHTML);

                    if (data.success) {
                        Swal.fire({
                            title: data.message,
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });

                        setTimeout(function () {
                            Swal.close();
                            $('#modal_envio_correo').modal('hide');
                        }, 2000);
                    } else {
                        Swal.fire({
                            title: data.message,
                            text: data.text,
                            icon: 'error',
                            confirmButtonText: 'Ok!'
                        });
                        setTimeout(function () {
                            Swal.close();
                            $('#modal_envio_correo').modal('hide');
                        }, 2000);
                    }
                },
                error: function () {
                    btn.prop('disabled', false);
                    btn.html(originalHTML);

                    Swal.fire({
                        title: 'Error',
                        text: 'Ha ocurrido un error en el servidor',
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
            });
        }
    }

    function nuevaFactura(id_presupuesto) {
        Swal.fire({
            title: 'Estas a punto de crear una nueva factura(borrador)',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'facturas/acciones/crear_factura_desde_presupuesto.php',
                    method: 'POST',
                    data: {
                        "id_presupuesto": id_presupuesto
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Factura borrador creada correctamente!',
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
                                refrescarTabla();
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

    function nuevoAlbaran(codigoCliente) {
        Swal.fire({
            title: 'Estas a punto de crear un nuevo Albarán',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: 'Crear',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'gestion_albaranes/acciones/crear_albaran_desde_presupuesto.php',
                    method: 'POST',
                    data: {
                        "id_presupuesto": codigoCliente
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if (data.success) {
                            Swal.fire({
                                title: '¡Albarán creado correctamente!',
                                icon: 'success',
                                confirmButtonText: 'Ok!'
                            });

                            setTimeout(function () {
                                // Guardar el código cliente en sessionStorage
                                sessionStorage.setItem('id_albaran', data.id_albaran);
                                // Redirigir a la página
                                // window.location.href = 'inicio.php?page=gestion_albaranes/listado';
                                //abrimos una ventana nueva
                                window.open('inicio.php?page=gestion_albaranes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                                //borramos el session storage
                                sessionStorage.removeItem('id_albaran');
                                refrescarTabla();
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

    function modalNuevoCliente(e) {
        e.preventDefault();
        var modal = $('#modal_nuevo_cliente');

        $.ajax({
            url: 'clientes/body_crear_cliente_p.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nuevo_cliente').html(resp);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function comprobarDatosCliente(e) {
        e.preventDefault();

        var validado = true;

        if ($('#nombre_fiscal').val() === '') {
            validado = false;
        }

        if (validado) {
            guardarCliente();
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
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
                    Swal.fire({
                        title: '¡Cliente creado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    setTimeout(function () {
                        Swal.close();
                        $('#modal_nuevo_cliente').modal('hide');
                    }, 1500);

                    let idCliente = response.ultimoId;
                    let selectCliente;

                    if ($('#select-cliente').length && $('#select-cliente').is(':visible')) {
                        selectCliente = $('#select-cliente');
                    } else if ($('#select-cliente_e').length && $('#select-cliente_e').is(':visible')) {
                        selectCliente = $('#select-cliente_e');
                    } else {
                        // Default si ambos están ocultos
                        selectCliente = $('#select-cliente');
                    }

                    $.ajax({
                        url: 'clientes/acciones/get_cliente_by_id.php',
                        data: {id: idCliente},
                        dataType: 'json',
                        success: function (data) {
                            // Crear una nueva opción si no existe
                            if (selectCliente.find("option[value='" + data.id + "']").length) {
                                selectCliente.val(data.id).trigger('change');
                            } else {
                                var newOption = new Option(data.text, data.id, true, true);
                                selectCliente.append(newOption).trigger('change');
                            }
                        }
                    });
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

    function abrirFichaCliente(idCliente) {
        sessionStorage.setItem('id_cliente', idCliente);
        window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
        sessionStorage.removeItem('id_cliente');
    }

    function aceptarPresupuesto(id) {
        const boton = $('#btn-aceptar-presupuesto');
        const formulario = boton.closest('form');
        Swal.fire({
            title: '¿Está seguro de que desea aceptar el presupuesto?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Sí, aceptarlo'
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            const mostrarError = (mensaje) => {
                boton.prop('disabled', false);
                Swal.fire({
                    title: mensaje || 'Error al aceptar el presupuesto.',
                    icon: 'error',
                    confirmButtonText: 'Cerrar'
                });
            };

            boton.prop('disabled', true);
            $.ajax({
                url: 'presupuesto/acciones/aceptar_presupuesto.php',
                method: 'POST',
                data: {idPresupuesto: id},
                dataType: 'json'
            }).done(function (data) {
                if (!data.success) {
                    mostrarError(data.message);
                    return;
                }

                formulario.find('#estado-presupuesto-e').text('Aceptado');
                formulario.find('#btn-plan-tratamiento-presupuesto').prop('disabled', false);
                boton.remove();
                refrescarTabla();
                if (window.opener && typeof window.opener.refrescarTabla === 'function') {
                    window.opener.refrescarTabla();
                }
                Swal.fire({
                    title: 'Presupuesto aceptado correctamente.',
                    icon: 'success',
                    confirmButtonText: 'Cerrar'
                });
            }).fail(function (xhr) {
                mostrarError(xhr.responseJSON && xhr.responseJSON.message);
            });
        });
    }

    function modalGenerarPlanTratamiento(id) {
        var modal = $('#modal_plan_tratamiento');
        $.ajax({
            url: 'presupuesto/body_generar_plan.php',
            method: 'POST',
            data: {
                "id_presupuesto": id
            },
            success: function (response) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_plan_tratamiento').html(response);
                sincronizarLineasSeleccionadas(false);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    let lineasSeleccionadas = [];

    function addLinea(idPresupuestoDet, checked, mostrarAvisos = true) {
        const checkbox = document.getElementById(idPresupuestoDet);
        const inputCantidad = document.getElementById("cantidad_" + idPresupuestoDet);

        if (!inputCantidad) {
            return false;
        }

        const cantidad = parseFloat(inputCantidad.value) || 0;
        const cantidadOriginal = parseFloat(inputCantidad.getAttribute("data-cantidad-original")) || 0;

        if (checked) {
            // Validar cantidad
            if (cantidad <= 0) {
                if (mostrarAvisos) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Cantidad no válida',
                        text: 'La cantidad debe ser mayor que 0.',
                    });
                }
                // Desmarcar el checkbox
                if (checkbox) {
                    checkbox.checked = false;
                }
                return false;
            }

            if (cantidad > cantidadOriginal) {
                if (mostrarAvisos) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Cantidad excedida',
                        text: 'La cantidad no puede ser superior a la original (' + cantidadOriginal + ').',
                    });
                }
                // Desmarcar el checkbox
                if (checkbox) {
                    checkbox.checked = false;
                }
                return false;
            }

            // Agregar o actualizar
            const existente = lineasSeleccionadas.find(item => item.id === idPresupuestoDet);
            if (existente) {
                existente.cantidad = cantidad;
            } else {
                lineasSeleccionadas.push({ id: idPresupuestoDet, cantidad: cantidad });
            }
        } else {
            // Quitar si se desmarca
            lineasSeleccionadas = lineasSeleccionadas.filter(item => item.id !== idPresupuestoDet);
        }

        // Actualizar input hidden
        document.getElementById("detalles_pc").value = JSON.stringify(lineasSeleccionadas);
        return true;
    }

    function sincronizarLineasSeleccionadas(mostrarAvisos = true) {
        lineasSeleccionadas = [];
        let seleccionValida = true;

        document.querySelectorAll('#form_generar_plan .linea-plan-checkbox:checked').forEach(function (checkbox) {
            if (!addLinea(checkbox.id, true, mostrarAvisos)) {
                seleccionValida = false;
            }
        });

        const inputDetalles = document.getElementById("detalles_pc");
        if (inputDetalles) {
            inputDetalles.value = JSON.stringify(lineasSeleccionadas);
        }

        return seleccionValida;
    }

    function generarPlanTratamiento(e) {
        e.preventDefault();
        if (!sincronizarLineasSeleccionadas()) {
            return;
        }
        // Obtener el formulario
        var form = document.getElementById('form_generar_plan');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        if (lineasSeleccionadas.length < 1) {
            Swal.fire({
                title: 'Error',
                text: 'Elija al menos una linea',
                icon: 'error',
                confirmButtonText: 'Ok!'
            });
        } else {
            $.ajax({
                url: 'presupuesto/acciones/generar_plan_tratamiento.php',
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function (response) {
                    var data = response;

                    if (data.success) {
                        Swal.fire({
                            title: 'Información',
                            text: data.mensaje,
                            icon: 'info',
                            confirmButtonText: 'Ok!'
                        });

                        setTimeout(function () {
                            // Guardar el código cliente en sessionStorage
                            sessionStorage.setItem('id_plan_tratamiento', data.id_plan_tratamiento);
                            // Redirigir a la página
                            window.open('inicio.php?page=planes_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                            sessionStorage.removeItem('id_plan_tratamiento');
                            refrescarTabla();
                            window.close();
                        }, 1500);
                    }
                }
            });
        }
    }
</script>
