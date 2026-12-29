<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title">Listado de Cobros</h5>
            <div style="display: flex; align-items: center; gap: 8px;">
                <button class="btn btn-warning" onclick="modalExportarCobros()"><i class="fa-solid fa-file-export"></i>&nbsp;Exportar
                </button>
                <?php if (comprobarPermiso('crear_factura')): ?>
                    <button class="btn btn-success"
                            onclick="sessionStorage.setItem('nuevo_cobro', true);modalNuevoCobro(false)"><i
                                class="fa-solid fa-plus"></i> Nuevo Cobro
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="filtro_paciente_cobros" class="form-label">Paciente</label>
                <select id="filtro_paciente_cobros" class="form-select form-select-sm">
                </select>
            </div>
	            <div class="col-md-2">
	                <label for="filtro_estado_cobros" class="form-label">Estado</label>
	                <select id="filtro_estado_cobros" class="form-select form-select-sm" onchange="refrescarTabla()">
	                    <option value="">Todos</option>
	                    <option value="abierto">Abierto</option>
	                    <option value="cerrado">Cerrado</option>
	                </select>
	            </div>
                <div class="col-md-2">
                    <label for="filtro_forma_pago_cobros" class="form-label">Forma de Pago</label>
                    <select id="filtro_forma_pago_cobros" class="form-select form-select-sm" onchange="refrescarTabla()">
                    </select>
                </div>
	            <div class="col-md-2">
	                <label for="filtro_fecha_inicio_cobros" class="form-label">Fecha Inicio</label>
	                <input type="date" id="filtro_fecha_inicio_cobros" class="form-control form-control-sm">
	            </div>
	            <div class="col-md-2">
	                <label for="filtro_fecha_fin_cobros" class="form-label">Fecha Fin</label>
	                <input type="date" id="filtro_fecha_fin_cobros" class="form-control form-control-sm">
	            </div>
	        </div>
        <div style="overflow-x:auto;">
            <table id="tabla_cobros" class="table table-striped">
                <thead>
                <tr>
                    <th class="text-start">Número</th>
                    <th class="text-start">Código Cliente</th>
                    <th>Nombre Cliente</th>
                    <th class="text-start">Valor</th>
                    <th>Forma de Pago</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<!-- Modal Crear facturas-->
<div class="modal" id="modal_nuevo_cobro" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de Cobro Nuevo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_cobro">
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
<?php include 'detalles/script_detalles.php' ?>
<!-- Modal Exportar cobros-->
<div class="modal" id="modal_exportar_cobros" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Exportar cobros</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_exportar_cobros">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-exportar-cobros" onclick="exportarDatosCobros(event)"><i
                                class="fa-solid fa-file-export"></i>&nbsp;Exportar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Editar facturas-->
<div class="modal" id="modal_editar_cobro" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true"
     data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_cobro">Editar cobro</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_cobro">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-primary"
                            onclick="imprimirCobro(null)"><i
                                class="fa-solid fa-print"></i>&nbsp;Imprimir
                    </button>
                    <button type="button" class="btn btn-info" id="btn_generar_factura_cobro"
                            onclick="generarFacturaDesdeCobro(null)"><i
                                class="fa-solid fa-file-invoice"></i> Factura
                    </button>
                    <button type="button" class="btn btn-dark"
                            onclick="modalEnvioCorreo(null)"><i
                                class="fa-solid fa-envelope"></i> Email
                    </button>
                    <?php if (comprobarPermiso('editar_cobro')): ?>
                    <button type="button" class="btn btn-success" id="btn_guardar_editar_cobro"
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
                <h5 class="modal-title" id="exampleModalLabel">Envío cobro</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_envio_correo">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" id="btn-enviar" class="btn btn-success" onclick="enviarCorreo(event)"><i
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
<!----------------------------------------------------------------------------->
<script>
    //VARIABLES NECESARIAS
    var table = $('#tabla_cobros');
    let ventanasAbiertas = [];
    //METODOS GENERALES
	    $(document).ready(function () {
	        iniciarTabla();
	        inicializarFiltrosCobros();
	        const ultimoIdCobro = sessionStorage.getItem('id_cobro');
        const nuevoCobro = sessionStorage.getItem('nuevo_cobro');
        if (ultimoIdCobro) {
            modalEditarCobro(ultimoIdCobro, true);
            sessionStorage.removeItem('id_cobro');
        }
        if (nuevoCobro) {
            modalNuevoCobro(true);
            sessionStorage.removeItem('nuevo_cobro');
        }
        sessionStorage.removeItem('id_cobro');
        sessionStorage.removeItem('nuevo_cobro');
    });

    function iniciarTabla() {
        table.DataTable({
            "processing": true,
            "serverSide": true,
	            "ajax": {
	                "url": "cobros/acciones/listar_cobros.php",
		                "data": function (d) {
		                    d.filtro_paciente = $('#filtro_paciente_cobros').val();
		                    d.filtro_estado = $('#filtro_estado_cobros').val();
		                    d.fecha_inicio = $('#filtro_fecha_inicio_cobros').val();
		                    d.fecha_fin = $('#filtro_fecha_fin_cobros').val();
                            d.filtro_forma_pago = $('#filtro_forma_pago_cobros').val();
		                }
	            },
            "columns": [
                {"data": "numero"},
                {"data": "codigo_cliente"},
                {"data": "nombre_cliente"},
                {"data": "total"},
                {"data": "forma_pago"},
                {"data": "fecha"},
                {"data": "estado"},
                {
                    "data": "id_cobro", "orderable": false, "searchable": false,
                    "render": function (data, type, row, meta) {
                        const idFactura = parseInt(row.id_factura_asociada, 10) || 0;
                        const tieneFactura = idFactura > 0;
                        const numeroFactura = String(row.numero_factura || '0');
                        const textoFactura = tieneFactura
                            ? (numeroFactura !== '0'
                                ? 'Factura ' + numeroFactura
                                : 'Borrador ' + row.numero_borrador_factura)
                            : 'Factura';
                        const textoFacturaSeguro = $('<div>').text(textoFactura).html();
                        const accionFactura = tieneFactura
                            ? `abrirFacturaGenerada('${idFactura}')`
                            : `generarFacturaDesdeCobro('${data}')`;
                        const facturaDisabled = !tieneFactura && row.estado !== 'cerrado' ? 'disabled' : '';

                        return `<div style="display: flex; justify-content: right; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarCobro('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-primary" onclick="imprimirCobro('${data}')"><i class="fa-solid fa-print"></i> Imprimir</button>
                                    <button class="btn btn-info" style="min-width: 150px;" onclick="${accionFactura}" ${facturaDisabled}><i class="fa-solid fa-file-invoice"></i> ${textoFacturaSeguro}</button>
                                </div>`;
                    }
                }
            ],
            // Forzar alineación de columnas específicas (índices: 0=número,1=código,3=valor)
            "columnDefs": [
                {"className": "text-start", "targets": [0, 1, 3]}
            ],
            "dom": '<"top d-flex justify-content-between mb-2"<"dataTables_length"l><"dataTables_filter"f>>' +
                '<"pagination-row d-flex justify-content-end"<"d-flex align-items-center"p>>' +
                'rt<"bottom d-flex justify-content-between mt-3 mb-2"<"dataTables_info"i><"d-flex align-items-center"p>><"clear">',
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

        $('#tabla_cobros tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });

        //doble click para editar aviso
        $('#tabla_cobros tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_cobro = data.id_cobro;
            modalEditarCobro(id_cobro, false);
        });
    }

    function refrescarTabla() {
        // Recarga la tabla; ajax.data ya lee el radio actual
        table.DataTable().ajax.reload(null, false); // false = mantener la paginación
    }

    function inicializarFiltrosCobros() {
        $('#filtro_paciente_cobros').select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: 'Seleccione un paciente',
            allowClear: true,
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

        $('#filtro_forma_pago_cobros').select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: 'Seleccione una forma de pago',
            allowClear: true,
            ajax: {
                url: 'formas_pago/acciones/select2_formas_pago.php',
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

	        $('#filtro_paciente_cobros').on('change', function () {
	            refrescarTabla();
	        });
	        $('#filtro_forma_pago_cobros').on('change', function () {
	            refrescarTabla();
	        });
	        $('#filtro_fecha_inicio_cobros').on('change', function () {
	            refrescarTabla();
	        });
	        $('#filtro_fecha_fin_cobros').on('change', function () {
	            refrescarTabla();
	        });
    }

    function modalExportarCobros() {
        var modal = $('#modal_exportar_cobros');

        $.ajax({
            url: 'cobros/body_exportar.php',
            method: 'POST',
	            success: function (response) {
	                $('#body_modal_exportar_cobros').html(response);
		                $('#exportar_busqueda_cobros').val(table.DataTable().search());
		                $('#exportar_filtro_paciente_cobros').val($('#filtro_paciente_cobros').val());
		                $('#exportar_filtro_forma_pago_cobros').val($('#filtro_forma_pago_cobros').val());
		                $('#exportar_filtro_estado_cobros').val($('#filtro_estado_cobros').val());
		                $('#exportar_fecha_inicio_cobros').val($('#filtro_fecha_inicio_cobros').val());
		                $('#exportar_fecha_fin_cobros').val($('#filtro_fecha_fin_cobros').val());
		                modal.modal('show');
	            }
        });
    }

    function exportarDatosCobros(e) {
        e.preventDefault();
        document.getElementById('form_exportar_cobros').submit();
    }

    /*--------------------------------------------------------------------------*/
    //METODOS PARA CREAR
    function modalNuevoCobro(ventana) {
        //capturamos modal
        var modal = $('#modal_nuevo_cobro');
        $.ajax({
            url: 'cobros/body_crear_cobro.php',
            method: 'POST',
            success: function (resp) {
                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nuevo_cobro').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=cobros/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    //borramos el session storage 
                    sessionStorage.removeItem('nuevo_cobro');
                }

                inicializarSelects(true, modal);

            }
        });
    }

    function inicializarSelects(nuevo, modal) {
        var editar = "";
        var idCliente = "";
        var idVendedor = "";
        var idIva = "";

        if (!nuevo) {
            editar = "_e";
            idCliente = $('#codigo_cliente').val();
            idVendedor = $('#vendedor').val();
            idIva = $('#iva').val();
        } else {
            idVendedor = $('#id_vendedor').val();
        }


        var selectCliente = $('#select-cliente' + editar);
        var selectVendedor = $('#select-vendedor' + editar);
        var selectIva = $('#select-iva' + editar);
        var selectFormaPago = $('#select-forma-pago' + editar);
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
        selectFormaPago.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'formas_pago/acciones/select2_formas_pago.php',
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
                        selectCliente.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectCliente.append(newOption).trigger('change');
                    }
                }
            });
            $.ajax({
                url: 'tipos_iva/acciones/get_tipo_iva_by_id.php',
                data: {id: idIva},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectIva.find("option[value='" + data.valor + "']").length) {
                        selectIva.val(data.valor).trigger('change');
                    } else {
                        var newOption = new Option(data.valor + '%', data.valor, true, true);
                        selectIva.append(newOption).trigger('change');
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

    //autorrellenar campos al seleccionar cliente
    function autorellenarCamposCliente(idCliente, nuevo) {
        if (!nuevo) {
            nuevo = "_e";
        } else {
            nuevo = "";
        }
        $.ajax({
            url: 'clientes/acciones/obtener_datos_cliente.php',
            method: 'POST',
            data: {idCliente: idCliente},
            success: function (resp) {
                var datos = JSON.parse(resp);
                //vacia los campos
                $('#cif' + nuevo).val('');
                $('#telefono' + nuevo).val('');
                $('#nombre_cliente').val('');
                $('#codigo_cliente').val('');
                $('#select-iva').val('');
                $('#select-forma-pago').val('');

                //autorrellenar campos
                $('#cif' + nuevo).val(datos.cif);
                $('#telefono' + nuevo).val(datos.telefono + " / " + datos.movil);
                $('#nombre_cliente').val(datos.nombre_fiscal);
                $('#codigo_cliente').val(datos.codigo_cliente);
                $('#select-iva').val(datos.iva);
                var newOption = new Option(datos.valor_iva + '%', datos.valor_iva, true, true);
                $('#select-iva').append(newOption).trigger('change');
                $('#select-forma-pago').val(datos.forma_pago);
                var newOption = new Option(datos.nombre_forma_pago, datos.forma_pago, true, true);
                $('#select-forma-pago').append(newOption).trigger('change');

                // Comprobar el valor de 'activo' y marcar la casilla correspondiente
                if (datos.activo === 'si') {
                    $('input[name="valorar"][value="si"]').prop('checked', true);
                } else if (datos.activo === 'no') {
                    $('input[name="valorar"][value="no"]').prop('checked', true);
                }
            }
        });
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if ($('#select-cliente' + editar).val() === null) {
            validado = false;
        }

        if ($('#fecha' + editar).val() === null) {
            validado = false;
        }
        if ($('#select_iva' + editar).val() === null) {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                crearCobro();
            } else {
                editarCobro();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    //crear factura
    function crearCobro() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_cobro');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        var nombreCliente = $('#select-cliente option:selected').text();
        var valorar = $('input[name="valorar"]:checked').val();
        // var estado = $('#estado').is(':checked') ? 'cerrado' : 'abierto';
        // formData.append('estado', estado);
        formData.append('valorar', valorar);
        formData.append('nombreCliente', nombreCliente);
        //enviamos por ajax
        $.ajax({
            url: 'cobros/acciones/crear_cobro.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                    $('#modal_nuevo_cobro').modal('hide');
                    modalEditarCobro(ultimoId, true);
                    Swal.fire({
                        title: 'Cobro creado correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // //editar presupuesto para que guarde datos calculados
                            // setTimeout(function () {
                            //     editarCobro(true);
                            // }, 2000);
                            $('#modal_nuevo_cobro').modal('hide');
                        }
                    });
                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
                } else {
                    Swal.fire({
                        title: 'Error al crear cobro.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    //modal editar Editar factura
    function modalEditarCobro(id, ventana) {
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_cobro_e") && v.document.getElementById("id_cobro_e").value == id) {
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
        var modal = $('#modal_editar_cobro');
        if (ventana) {
            $.ajax({
                url: 'cobros/body_editar_cobro.php',
                method: 'POST',
                data: {idCobro: id},
                success: function (response) {
                    var resp = JSON.parse(response);

                    $('#body_modal_editar_cobro').html(resp.htmlContent);
                    const botonFactura = $('#btn_generar_factura_cobro');
                    if (resp.factura && resp.factura.id_factura) {
                        const numeroFactura = String(resp.factura.numero_factura || '0');
                        const textoFactura = numeroFactura !== '0'
                            ? 'Factura ' + numeroFactura
                            : 'Borrador ' + resp.factura.numero_borrador;

                        botonFactura
                            .prop('disabled', false)
                            .attr('onclick', `abrirFacturaGenerada('${resp.factura.id_factura}')`)
                            .html('<i class="fa-solid fa-file-invoice"></i> ' + $('<div>').text(textoFactura).html());
                    } else {
                        botonFactura
                            .prop('disabled', resp.estado !== 'cerrado')
                            .attr('onclick', 'generarFacturaDesdeCobro(null)')
                            .html('<i class="fa-solid fa-file-invoice"></i> Factura');
                    }
                    //si el estado es cerrado el boton de guardar está desactivado
                    if (resp.estado === 'cerrado') {
                        $('#btn_guardar_editar_cobro').prop('disabled', true);

                    } else {
                        $('#btn_guardar_editar_cobro').prop('disabled', false);
                        $('#titulo_modal_editar_cobro').text('Editar cobro');
                    }
                    //hacemos lo mismo con el boton de importar
                    modal.modal('show');


                    renderDetalles2(false, 'cobros_det', 'id_cobro', 'id_cobro_det', id)


                    inicializarSelects(false, modal);
                }
            });
        } else {
            sessionStorage.setItem('id_cobro', id);
            //abrimos una ventana nueva
            let nuevaVentana = window.open('inicio.php?page=cobros/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            //borramos el session storage 
            sessionStorage.removeItem('id_cobro');
        }
    }

    function editarCobro() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_cobro');
        //metemos el estado en formData
        var tipo = $('input[name="tipo"]:checked').val();


        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        formData.append('tipo', tipo);

        $.ajax({
            url: 'cobros/acciones/editar_cobro.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {
                    Swal.fire({
                        title: '¡Cobro editado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    // setTimeout(function () {
                    //     editarCobro(true);
                    // }, 2000);
                    // if (response.estado === 'cerrado') {

                    //     //enviamos la factura al verifactu porque ya está creada editada y cerrada
                    //     $.ajax({
                    //         url: 'cobros/acciones/factura_verifactu.php',
                    //         method: 'POST',
                    //         data: {
                    //             "id_cobro": response.id_cobro,
                    //             "estado": response.estado
                    //         },
                    //         success: function (resp) {
                    //             try {
                    //                 // Captura la salida del script PHP
                    //                 let mensaje = resp;
                    //                 // Si la respuesta es HTML, intenta extraer solo el texto relevante
                    //                 if (/<[a-z][\s\S]*>/i.test(mensaje)) {
                    //                     // Elimina etiquetas HTML básicas, conserva saltos de línea
                    //                     mensaje = mensaje.replace(/<br\s*\/?>/gi, "\n").replace(/<[^>]+>/g, "");
                    //                 }
                    //                 Swal.fire({
                    //                     title: 'Resultado VeriFactu',
                    //                     html: '<pre style="text-align:left;white-space:pre-wrap;">' + mensaje + '</pre>',
                    //                     icon: mensaje.includes('✅') ? 'success' : 'error',
                    //                     confirmButtonText: 'Cerrar'
                    //                 });
                    //             } catch (e) {
                    //                 Swal.fire({
                    //                     title: 'Error',
                    //                     text: 'No se pudo procesar la respuesta de VeriFactu.',
                    //                     icon: 'error',
                    //                     confirmButtonText: 'Cerrar'
                    //                 });
                    //             }

                    //             modalEditarCobro(response.id_cobro, true);
                    //         }
                    //     })
                    // }
                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
                    //asi refrescamos la tabla
                    modalEditarCobro(formData.get('id_cobro'), true);
                } else {
                    Swal.fire({
                        title: 'Error al editar el cobro.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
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
                        "tipo": 'cobro',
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
                                renderDetalles2(false, 'cobros_det', 'id_cobro', 'id_cobro_det', id)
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

    function modalEnvioCorreo(id) {
        if (id == null) {
            id = $('#id_documento').val();
        }
        var modal = $('#modal_envio_correo');

        $.ajax({
            url: 'cobros/body_envio_correo.php',
            method: 'POST',
            data: {
                "id_cobro": id,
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

    function imprimirCobro(id) {
        if (id == null) {
            id = $('#id_documento').val();
        }

        window.open('cobros/acciones/imprimir_cobro.php?id_cobro=' + id, 'opopop', 'width=800,height=600,scrollbars=yes');
    }

    function abrirFacturaGenerada(idFactura) {
        sessionStorage.setItem('id_factura', idFactura);
        window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
        sessionStorage.removeItem('id_factura');
    }

    function generarFacturaDesdeCobro(id) {
        if (id == null) {
            id = $('#id_documento').val();
        }

        if (!id) {
            Swal.fire({
                title: 'No se ha encontrado el cobro.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        Swal.fire({
            title: 'Generando factura...',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        $.ajax({
            url: 'cobros/acciones/generar_factura.php',
            method: 'POST',
            data: {id_cobro: id},
            success: function (resp) {
                var response = typeof resp === 'string' ? JSON.parse(resp) : resp;

                if (response.success) {
                    const numeroFactura = String(response.numero_factura || '0');
                    const textoFactura = numeroFactura !== '0'
                        ? 'Factura ' + numeroFactura
                        : 'Borrador ' + response.numero_borrador;

                    $('#btn_generar_factura_cobro')
                        .prop('disabled', false)
                        .attr('onclick', `abrirFacturaGenerada('${response.id_factura}')`)
                        .html('<i class="fa-solid fa-file-invoice"></i> ' + $('<div>').text(textoFactura).html());
                    refrescarTabla();
                    Swal.close();
                    abrirFacturaGenerada(response.id_factura);
                } else {
                    Swal.fire({
                        title: response.message || 'Error al generar la factura.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            },
            error: function () {
                Swal.fire({
                    title: 'Error al generar la factura.',
                    icon: 'error',
                    confirmButtonText: 'Cerrar'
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

    function verOrigen(documento, id) {
        switch (documento) {
            case 'pt':
                //guardamos en el session el id del aviso
                sessionStorage.setItem('id_plan_tratamiento', id);
                //abrimos una ventana nueva
                window.open('inicio.php?page=planes_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
                //borramos el session storage
                sessionStorage.removeItem('id_plan_tratamiento');
                break;
            case 'c':
                //guardamos en el session el id del aviso
                sessionStorage.setItem('id_cita', id);
                //abrimos una ventana nueva
                window.open('inicio.php?page=citas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                //borramos el session storage
                sessionStorage.removeItem('id_cita');
                break;
            case 'b':
                sessionStorage.setItem('id_sesiones_gastadas_bono', id);
                window.open('inicio.php?page=clientes/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
                sessionStorage.removeItem('id_sesiones_gastadas_bono');
                break;
        }
    }
</script>
