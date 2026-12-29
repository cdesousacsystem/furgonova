<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Borradores/Facturas</h5>
            <div>
                <?php if (comprobarPermiso('crear_factura')): ?>
                    <button class="btn btn-primary" onclick="modalImportar('factura')"><i
                                class="fa-solid fa-file-import"></i>
                        Importar
                    </button>

                    <button class="btn btn-success"
                            onclick="sessionStorage.setItem('nueva_factura', true);modalNuevaFactura(false)"><i
                                class="fa-solid fa-plus"></i> Nuevo Borrador
                        Factura
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <div class="row mb-3 col-md-6 offset-md-3">
            <div class="btn-group" role="group" aria-label="Filtro de facturas">
                <input type="radio" class="btn-check" name="filtroFacturas" id="borrador" autocomplete="off" checked onchange="refrescarTabla()">
                <label class="btn btn-outline-primary" for="borrador">Borradores</label>
                <input type="radio" class="btn-check" name="filtroFacturas" id="factura" autocomplete="off" onchange="refrescarTabla()">
                <label class="btn btn-outline-primary" for="factura">Facturas</label>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table id="tabla_facturas" class="table table-striped">
                <thead>
                <tr>
                    <th class="text-start">Número</th>
                    <th class="text-start">Código Cliente</th>
                    <th>Nombre Cliente</th>
                    <th class="text-start">Valor</th>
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
<div class="modal" id="modal_nueva_factura" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de Factura(borrador) Nueva</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_factura">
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
<!-- Modal Editar facturas-->
<div class="modal" id="modal_editar_factura" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_factura">Editar factura</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_factura">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button class="btn btn-primary" id="btn_importar_lineas_editar_factura" onclick="modalImportarLineas('factura', null)"><i
                                class="fa-solid fa-file-import"></i> Importar
                    </button>
                    <button type="button" id="btn_imprimir_editar_factura" class="btn btn-primary" onclick="imprimirFactura(null)"><i
                                class="fa-solid fa-print"></i>&nbsp;Imprimir
                    </button>
                    <button type="button" id="btn_envio_correo_editar_factura" class="btn btn-dark" onclick="modalEnvioCorreo(null)"><i
                                class="fa-solid fa-envelope"></i> Email
                    </button>
                    <button type="button" id="btn_facturaE_editar_factura" class="btn btn-info" onclick="facturaElectronica(null)"><i
                                class="fa-solid fa-file"></i> FacturaE
                    </button>
                    <?php if (comprobarPermiso('editar_factura')): ?>
                    <button type="button" class="btn btn-success" id="btn_guardar_editar_factura"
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
                <h5 class="modal-title" id="exampleModalLabel">Envío factura</h5>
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
<!----------------------------------------------------------------------------->
<script>
    //VARIABLES NECESARIAS
    var table = $('#tabla_facturas');
    let ventanasAbiertas = [];
    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
        const ultimoIdFactura = sessionStorage.getItem('id_factura');
        const nuevaFactura = sessionStorage.getItem('nueva_factura');
        if (ultimoIdFactura) {
            modalEditarFactura(ultimoIdFactura, true);
            sessionStorage.removeItem('id_factura');
        }
        if (nuevaFactura) {
            modalNuevaFactura(true);
            sessionStorage.removeItem('nueva_factura');
        }
        sessionStorage.removeItem('id_factura');
        sessionStorage.removeItem('nueva_factura');
    });

    function iniciarTabla() {
        table.DataTable({
            "processing": true,
            "serverSide": true,
            "ajax":{
                "url": "facturas/acciones/listar_facturas.php",
                "data": function (d){
                    // Leer el filtro actual en cada petición
                    d.filtro = $('input[name="filtroFacturas"]:checked').attr('id');
                },
            },
            "columns": [
                {"data": "numero"},
                {"data": "codigo_cliente"},
                {"data": "nombre_cliente"},
                {"data": "total"},
                {"data": "fecha"},
                {"data": "estado"},
                {
                    "data": "id_factura", "orderable": false, "searchable": false,
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: center; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarFactura('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-primary" onclick="imprimirFactura('${data}')"><i class="fa-solid fa-print"></i> Imprimir</button>
                                    <button class="btn btn-dark" onclick="modalEnvioCorreo('${data}')"><i class="fa-solid fa-envelope"></i> Email</button>
                                    <button class="btn btn-info" onclick="facturaElectronica('${data}')"${row.estado === 'abierto' ? 'disabled' : ''}><i class="fa-solid fa-file"></i> FacturaE</button>
                                </div>`;
                    }
                }
            ],
            // Forzar alineación de columnas específicas (índices: 0=número,1=código,3=valor)
            "columnDefs": [
                { "className": "text-start", "targets": [0,1,3] }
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

        $('#tabla_facturas tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });

        //doble click para editar aviso
        $('#tabla_facturas tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_factura = data.id_factura;
            modalEditarFactura(id_factura, false);
        });
    }

    function refrescarTabla() {
        // Recarga la tabla; ajax.data ya lee el radio actual
        table.DataTable().ajax.reload(null,false); // false = mantener la paginación
    }

    /*--------------------------------------------------------------------------*/
    //METODOS PARA CREAR factura
    function modalNuevaFactura(ventana) {
        //capturamos modal
        var modal = $('#modal_nueva_factura');
        $.ajax({
            url: 'facturas/body_crear_factura.php',
            method: 'POST',
            success: function (resp) {
                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nueva_factura').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    //borramos el session storage 
                    sessionStorage.removeItem('nueva_factura');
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
                $('#telefono' + nuevo).val(datos.telefono +" / "+ datos.movil);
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
                crearFactura();
            } else {
                editarFactura();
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
    function crearFactura() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_factura');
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

            url: 'facturas/acciones/crear_factura.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                    $('#modal_nueva_factura').modal('hide');
                    modalEditarFactura(ultimoId, true);
                    Swal.fire({
                        title: 'Factura borrador creada correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                                                  // //editar presupuesto para que guarde datos calculados
                            // setTimeout(function () {
                            //     editarFactura(true);
                            // }, 2000);
                            $('#modal_nueva_factura').modal('hide');
                        }
                    });
                     setTimeout(function () {
                            if (typeof window.opener !== "undefined" && window.opener !== null) {
                                window.opener.refrescarTabla();
                            }
                        }, 1800); 
                } else {
                    Swal.fire({
                        title: 'Error al crear la factura.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    //modal editar Editar factura
    function modalEditarFactura(id, ventana) {
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_factura_e") && v.document.getElementById("id_factura_e").value == id) {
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
        var modal = $('#modal_editar_factura');
        if (ventana) {
            $.ajax({
                url: 'facturas/body_editar_factura.php',
                method: 'POST',
                data: {idFactura: id},
                success: function (resp) {
                    var resp = JSON.parse(resp);

                        $('#body_modal_editar_factura').html(resp.htmlContent);
                        //si el estado es cerrado el boton de guardar está desactivado
                        if (resp.estado === 'cerrado') {
                            $('#btn_guardar_editar_factura').prop('disabled', true);
                            $('#btn_importar_lineas_editar_factura').prop('disabled', true);
                            $('#btn_facturaE_editar_factura').prop('disabled', false);
                        } else {
                            $('#btn_guardar_editar_factura').prop('disabled', false);
                            $('#btn_importar_lineas_editar_factura').prop('disabled', false);
                            $('#btn_facturaE_editar_factura').prop('disabled', true);
                            $('#titulo_modal_editar_factura').text('Editar factura (borrador)');
                        }
                        //hacemos lo mismo con el boton de importar
                        modal.modal('show');
                    

                    renderDetalles2(false, 'facturas_det', 'id_factura', 'id_factura_det', id)


                    inicializarSelects(false, modal);
                }
            });
        } else {
            sessionStorage.setItem('id_factura', id);
            //abrimos una ventana nueva
            let nuevaVentana = window.open('inicio.php?page=facturas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            //borramos el session storage 
            sessionStorage.removeItem('id_factura');
        }
    }

    function editarFactura(noSwal) {
        // Obtener el formulario
        var form = document.getElementById('form_editar_factura');
        //metemos el estado en formData
        var tipo = $('input[name="tipo"]:checked').val();


        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        formData.append('tipo', tipo);

        $.ajax({
            url: 'facturas/acciones/editar_factura.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {
                        var tituloConfirmacion = response.estado === 'cerrado'
                            ? '¡Factura ' + response.numero_factura + ' cerrada correctamente!'
                            : '¡Factura borrador editada correctamente!';
                        Swal.fire({
                            title: tituloConfirmacion,
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });
                        // setTimeout(function () {
                        //     editarFactura(true);
                        // }, 2000);
                        // if (response.estado === 'cerrado') {

                        //     //enviamos la factura al verifactu porque ya está creada editada y cerrada
                        //     $.ajax({
                        //         url: 'facturas/acciones/factura_verifactu.php',
                        //         method: 'POST',
                        //         data: {
                        //             "id_factura": response.id_factura,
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

                        //             modalEditarFactura(response.id_factura, true);
                        //         }
                        //     })
                        // }
                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
                    //asi refrescamos la tabla
                    modalEditarFactura(formData.get('id_factura'), true);
                } else {
                    Swal.fire({
                        title: 'Error al editar la factura.',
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
                        "tipo": 'factura',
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
                                renderDetalles2(false, 'facturas_det', 'id_factura', 'id_factura_det', id)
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
                        "tipo": 'factura'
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
                                renderDetallesSub2('facturas_det', 'id_factura_det', id_origen)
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

    function guardarCobro(id_factura, numero_factura, codigo_cliente) {
        var id_factura = id_factura;
        var numero_factura = numero_factura;
        var codigo_cliente = codigo_cliente;
        var cobros = [];
        for (var i = 1; i <= 6; i++) {
            var fecha = document.querySelector(`input[name="fecha_cobro_${i}"]`).value;
            var valor = document.querySelector(`input[name="valor_cobro_${i}"]`).value;
            var recibido = document.querySelector(`input[name="recibido${i}"]`).value;

            if (fecha || valor || recibido) {
                cobros.push({
                    fecha: fecha,
                    valor: valor,
                    recibido: recibido
                });
            }
        }
        $.ajax({
            url: 'facturas/acciones/guardar_cobro.php',
            method: 'POST',
            data: {
                id_factura: id_factura,
                numero_factura: numero_factura,
                codigo_cliente: codigo_cliente,
                cobros: cobros
            },
            success: function (response) {
                var data = JSON.parse(response);
                if (data.success) {
                    Swal.fire({
                        title: 'Cobros guardados correctamente',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    });
                } else {
                    Swal.fire({
                        title: 'Error al guardar los cobros',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            },
            error: function (xhr, status, error) {
                Swal.fire({
                    title: 'Error al guardar los cobros',
                    icon: 'error',
                    confirmButtonText: 'Cerrar'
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
            url: 'facturas/body_envio_correo.php',
            method: 'POST',
            data: {
                "id_factura": id,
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

    function imprimirFactura(id) {
        if (id == null) {
            id = $('#id_documento').val();
        }
        var tipo = 'factura';
        window.open('facturas/acciones/imprimir_factura.php?id_factura=' + id + '&tipo=' + tipo, 'opopop', 'width=800,height=600,scrollbars=yes');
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
    function facturaElectronica(id) {
        if (id == null) {
            id = $('#id_documento').val();
        }
        var tipo = 'facturas';
        window.open('facturas/acciones/facturae.php?id_factura=' + id + '&tipo=' + tipo, '_blank');
    }
</script>
