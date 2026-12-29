<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Facturas Proveedor</h5>
            <div>
                    <button class="btn btn-warning" onclick="modalExportar()"><i class="fa-solid fa-file-export"></i> Exportar</button>
                    <button class="btn btn-info" onclick="modalImportar()"><i class="fa-solid fa-file-import"></i> Importar</button>
                <?php if (comprobarPermiso('pagar_factura-proveedor')): ?>
                    <button class="btn btn-success"
                            onclick="pagarFacturasProveedor()"><i
                                class="fa-solid fa-check"></i> Pagar facturas seleccionadas
                    </button>
                <?php endif; ?>
                <?php if (comprobarPermiso('crear_factura-proveedor')): ?>
                    <button class="btn btn-success"
                            onclick="sessionStorage.setItem('nueva_factura_proveedor', true);modalNuevaFacturaProveedor(false)"><i
                                class="fa-solid fa-plus"></i> Nueva Factura Proveedor
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <div class="row g-3 mb-2">
            <div class="col-12 col-md-1">
                <label for="filtro_estado" class="form-label">Estado</label>
                <select id="filtro_estado" class="form-select form-select-sm" onchange="refrescarTabla()">
                    <option value="todos">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="pagada">Pagada</option>
                </select>
            </div>

            <div class="col-12 col-md-2">
                <label for="filtro_proveedor" class="form-label">Proveedor</label>
                <select id="filtro_proveedor" class="form-select form-select-sm" onchange="refrescarTabla()">
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label for="filtro_especialidad" class="form-label">Especialidad</label>
                <select id="filtro_especialidad" class="form-select form-select-sm" onchange="refrescarTabla()">
                </select>
            </div>
            <div class="col-12 col-md-1">
                <label for="filtro_gasto_inversion" class="form-label">Gasto/Inversión</label>
                <select id="filtro_gasto_inversion" class="form-select form-select-sm" onchange="refrescarTabla()">
                    <option value="todos" selected>Todos</option>
                    <option value="gasto">Gasto</option>
                    <option value="inversion">Inversión</option>
                </select>
            </div>
            <div class="col-12 col-md-1">
                <label for="filtro_fijo_variable" class="form-label">Fijo/Variable</label>
                <select id="filtro_fijo_variable" class="form-select form-select-sm" onchange="refrescarTabla()">
                    <option value="todos" selected>Todos</option>
                    <option value="fijo">Fijo</option>
                    <option value="variable">Variable</option>
                    <option value="extraordinario">Extraordinario</option>
                </select>
            </div>
            <div class="col-12 col-md-1">
                <label for="filtro_fecha_inicio" class="form-label">Fecha Inicio</label>
                <input type="date" id="filtro_fecha_inicio" class="form-control form-control-sm" onchange="refrescarTabla()">
            </div>
            <div class="col-12 col-md-1">
                <label for="filtro_fecha_fin" class="form-label">Fecha Fin</label>
                <input type="date" id="filtro_fecha_fin" class="form-control form-control-sm" onchange="refrescarTabla()">
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table id="tabla_facturas_proveedor" class="table table-striped">
                <thead>
                <tr>
                    <th class="text-start">Número</th>
                    <th class="text-start">Fecha</th>
                    <th>Gasto / Inversión</th>
                    <th class="text-start">NIF/CIF</th>
                    <th>Proveedor</th>
                    <th>Concepto</th>
                    <th>Fijo/Variable</th>
                    <th>Base Imponible</th>
                    <th>IVA(%)</th>
                    <th>IVA</th>
                    <th>Ret IRPF(%)</th>
                    <th>Ret IRPF</th>
                    <th>Total</th>
                    <th>Metodo Pago</th>
                    <th>Pagado Por</th>
                    <th>Especialidad</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<!-- Modal Crear facturas-->
<div class="modal" id="modal_nueva_factura_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de Factura(borrador) Nueva</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_factura_proveedor">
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
<!-- Modal Editar facturas-->
<div class="modal" id="modal_editar_factura_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_modal_editar_factura_proveedor">Editar factura</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_factura_proveedor">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_factura-proveedor')): ?>
                    <button type="button" class="btn btn-success" id="btn_guardar_editar_factura_proveedor"
                            onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Exportar facturas proveedor-->
<div class="modal" id="modal_exportar_factura_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Exportar facturas proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_exportar_factura_proveedor"></div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="exportarDatos(event)"><i class="fa-solid fa-file-export"></i>&nbsp;Exportar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Importar facturas proveedor-->
<div class="modal" id="modal_importar_factura_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true" data-bs-keyboard="false">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Importar facturas proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_importar_factura_proveedor"></div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i class="fa-solid fa-xmark"></i>&nbsp;Cancelar</button>
                    <button type="button" class="btn btn-success" onclick="importarDatos(event)"><i class="fa-solid fa-file-import"></i>&nbsp;Importar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<!----------------------------------------------------------------------------->
<script>
    //VARIABLES NECESARIAS
    var table = $('#tabla_facturas_proveedor');
    let ventanasAbiertas = [];
    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
        inicializarFiltros();
        const ultimoIdFactura = sessionStorage.getItem('id_factura_proveedor');
        const nuevaFactura = sessionStorage.getItem('nueva_factura_proveedor');
        if (ultimoIdFactura) {
            modalEditarFacturaProveedor(ultimoIdFactura, true);
            sessionStorage.removeItem('id_factura_proveedor');
        }
        if (nuevaFactura) {
            modalNuevaFacturaProveedor(true);
            sessionStorage.removeItem('nueva_factura_proveedor');
        }
        sessionStorage.removeItem('id_factura_proveedor');
        sessionStorage.removeItem('nueva_factura_proveedor');
    });

    function iniciarTabla() {
        table.DataTable({
            "processing": true,
            "serverSide": true,
            "ajax":{
                "url": "facturas_proveedor/acciones/listar_facturas_proveedor.php",
                "type": "GET",
                "data": function (d) {
                    d.filtro_estado = $('#filtro_estado').val();
                    d.filtro_proveedor = $('#filtro_proveedor').val();
                    d.filtro_fecha_inicio = $('#filtro_fecha_inicio').val();
                    d.filtro_fecha_fin = $('#filtro_fecha_fin').val();
                    d.filtro_especialidad = $('#filtro_especialidad').val();
                    d.filtro_gasto_inversion = $('#filtro_gasto_inversion').val();
                    d.filtro_fijo_variable = $('#filtro_fijo_variable').val();
                }
            },
            "columns": [
                {"data": "numero_documento"},
                {"data": "fecha", "render": function (data, type) {
                    if (!data || type !== 'display') return data || '';
                    const valorFecha = String(data);
                    const partes = valorFecha.split(/[T ]/);
                    const fecha = partes[0].split('-');
                    const fechaFormateada = fecha.length === 3 ? fecha[2] + '/' + fecha[1] + '/' + fecha[0] : partes[0];
                    return partes[1] ? fechaFormateada + ' ' + partes[1] : fechaFormateada;
                }},
                {"data": "gasto_inversion"},
                {"data": "nif_cif"},
                {"data": "nombre_proveedor"},
                {"data": "concepto"},
                {"data": "fijo_variable"},
                {"data": "base_imponible"},
                {"data": "iva_porcentaje"},
                {"data": "iva_valor"},
                {"data": "ret_irpf_porcentaje"},
                {"data": "ret_irpf_valor"},
                {"data": "total_factura"},
                {"data": "metodo_pago"},
                {"data": "pagado_por"},
                {"data": "especialidad"},
                {"name": "estado", "data": function(data,type,row,meta){
                    let estado = data.estado;
                    let badgeClass = '';
                    switch (estado) {
                        case 'pendiente':
                            badgeClass = 'bg-warning';
                            checkboxParaPagar = `<div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="switch_pagada_${data.id}" style="width: 1.4em; height: 1.4em; cursor: pointer;" onchange="pagarFacturaProveedor(${data.id}, this.checked)">
                                            </div>`;
                            break;
                        case 'pagada':
                            badgeClass = 'bg-success';
                            checkboxParaPagar = `<div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="switch_pagada_${data.id}" disabled style="width: 1.4em; height: 1.4em; cursor: pointer;">
                                            </div>`;
                            break;
                        default:
                            badgeClass = 'bg-secondary';
                    }
                    return '<div class="d-flex">'+checkboxParaPagar+`<span class="badge ${badgeClass}" style="width: 70px;">${estado.charAt(0).toUpperCase() + estado.slice(1)}</span></div>`;
                }},
                {
                    "data": "id", "orderable": false, "searchable": false,
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: center; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarFacturaProveedor('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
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
                [1, 'desc']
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

        $('#tabla_facturas_proveedor tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });

        //doble click para editar aviso
        $('#tabla_facturas_proveedor tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_factura_proveedor = data.id;
            modalEditarFacturaProveedor(id_factura_proveedor, false);
        });
    }

    function refrescarTabla() {
        // Recarga la tabla; ajax.data ya lee el radio actual
        table.DataTable().ajax.reload(null,false); // false = mantener la paginación
    }

    /*--------------------------------------------------------------------------*/
    //METODOS IMPORTAR/EXPORTAR
    function modalExportar() {
        var modal = $('#modal_exportar_factura_proveedor');

        $.ajax({
            url: 'facturas_proveedor/body_exportar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_exportar_factura_proveedor').html(response);
                modal.modal('show');

                var selectProveedor = $('#select_proveedor_exportar');
                var selectEspecialidad = $('#select_especialidad_exportar');
                var selectFormaPago = $('#select_forma_pago_exportar');

                selectProveedor.select2({
                    theme: "bootstrap-5",
                    width: '100%',
                    placeholder: selectProveedor.data('placeholder'),
                    allowClear: true,
                    dropdownParent: modal,
                    ajax: {
                        url: 'proveedores/acciones/select2_proveedores.php',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return { q: params.term };
                        },
                        processResults: function (data) {
                            return { results: data };
                        },
                        cache: true
                    }
                });

                selectEspecialidad.select2({
                    theme: "bootstrap-5",
                    width: '100%',
                    placeholder: selectEspecialidad.data('placeholder'),
                    allowClear: true,
                    dropdownParent: modal,
                    ajax: {
                        url: 'especialidades/acciones/select2_especialidades.php',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return { q: params.term };
                        },
                        processResults: function (data) {
                            return { results: data };
                        },
                        cache: true
                    }
                });

                selectFormaPago.select2({
                    theme: "bootstrap-5",
                    width: '100%',
                    placeholder: selectFormaPago.data('placeholder'),
                    allowClear: true,
                    dropdownParent: modal,
                    ajax: {
                        url: 'formas_pago/acciones/select2_formas_pago.php',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return { q: params.term };
                        },
                        processResults: function (data) {
                            return { results: data };
                        },
                        cache: true
                    }
                });
            }
        });
    }

    function exportarDatos(e) {
        e.preventDefault();
        document.getElementById('form_exportar_factura_proveedor').submit();
    }

    function modalImportar() {
        var modal = $('#modal_importar_factura_proveedor');

        $.ajax({
            url: 'facturas_proveedor/body_importar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_importar_factura_proveedor').html(response);
                modal.modal('show');
            }
        });
    }

    function importarDatos(e) {
        e.preventDefault();
        var form = document.getElementById('form_importar_factura_proveedor');
        var formData = new FormData(form);

        $.ajax({
            url: 'facturas_proveedor/acciones/importar_datos.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Importación realizada correctamente!',
                        text: `Insertados: ${response.insertados}\n                               Actualizados: ${response.actualizados}\n                               Errores: ${response.errores}`,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#modal_importar_factura_proveedor').modal('hide');
                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                    }, 1000);
                } else {
                    Swal.fire({
                        title: '¡Error!',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
            }
        });
    }

    /*--------------------------------------------------------------------------*/
    //METODOS PARA CREAR factura
    function modalNuevaFacturaProveedor(ventana) {
        //capturamos modal
        var modal = $('#modal_nueva_factura_proveedor');
        $.ajax({
            url: 'facturas_proveedor/body_crear_factura_proveedor.php',
            method: 'POST',
            success: function (resp) {
                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nueva_factura_proveedor').html(resp);
                    //inicializamos los selects
                    inicializarSelects(true, modal);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=facturas_proveedor/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    //borramos el session storage 
                    sessionStorage.removeItem('nueva_factura_proveedor');
                }
            }
        });
    }

    function inicializarSelects(nuevo, modal) {
        var editar = "";
        var idProveedor = "";
        var idEspecialidad = "";
        var idFormaPago = "";
        var proveedorCambiado = false;

        if (!nuevo) {
            editar = "_e";
            idProveedor = $('#id_proveedor_e').val();
            idEspecialidad = $('#id_especialidad_e').val();
            idFormaPago = $('#id_forma_pago_e').val();
        }else{
            proveedorCambiado = true; // En modo nuevo, consideramos que el proveedor ha sido cambiado para activar la lógica de limpieza
        }

        var selectProveedor = $('#proveedor' + editar);
        var selectEspecialidad = $('#especialidad' + editar);   
        var selectFormaPago = $('#metodo_pago' + editar);      

        selectProveedor.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            allowClear: true,
            dropdownParent: modal,
            ajax: {
                url: 'proveedores/acciones/select2_proveedores.php',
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
        }).on('change', function () {
            // Al cambiar el proveedor
            if (proveedorCambiado) {
                // Si el proveedor ha sido cambiado por el usuario, limpiamos los campos relacionados
                obtenerDatosProveedor(nuevo);
            }
        });
        selectEspecialidad.select2({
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
        if (!nuevo) {
            $.ajax({
                url: 'proveedores/acciones/get_proveedor_by_id.php',
                data: {id: idProveedor},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectProveedor.find("option[value='" + data.id + "']").length) {
                        selectProveedor.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectProveedor.append(newOption).trigger('change');
                    }
                    proveedorCambiado = true; // Reiniciar el flag después de cargar el proveedor inicial
                }
            });
            $.ajax({
                url: 'especialidades/acciones/get_especialidad_by_id.php',
                data: {id: idEspecialidad},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectEspecialidad.find("option[value='" + data.id + "']").length) {
                        selectEspecialidad.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectEspecialidad.append(newOption).trigger('change');
                    }
                }
            });
            $.ajax({
                url: 'formas_pago/acciones/get_formas_pago_by_id.php',
                data: {id: idFormaPago},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectFormaPago.find("option[value='" + data.id + "']").length) {
                        selectFormaPago.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectFormaPago.append(newOption).trigger('change');
                    }
                }
            });
        }
    }
    //inicializamos el filtro de proveedor en el listado
    function inicializarFiltros() {
        $('#filtro_proveedor').select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: 'Selecciona un proveedor',
            allowClear: true,
            ajax: {
                url: 'proveedores/acciones/select2_proveedores.php',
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
        $('#filtro_especialidad').select2({
            theme: "bootstrap-5",
            width: '100%',
            placeholder: 'Selecciona una especialidad',
            allowClear: true,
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
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if ($('#numero_documento' + editar).val() === null) {
            validado = false;
        }

        if ($('#fecha' + editar).val() === null) {
            validado = false;
        }
        if ($('#proveedor' + editar).val() === null) {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                crearFacturaProveedor();
            } else {
                editarFacturaProveedor();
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
    function crearFacturaProveedor() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_factura_proveedor');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        //enviamos por ajax
        $.ajax({
            url: 'facturas_proveedor/acciones/crear_factura_proveedor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                    $('#modal_nueva_factura_proveedor').modal('hide');
                    modalEditarFacturaProveedor(ultimoId, true);
                    Swal.fire({
                        title: 'Factura proveedor creada correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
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
    function modalEditarFacturaProveedor(id, ventana) {
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_factura_proveedor_e") && v.document.getElementById("id_factura_proveedor_e").value == id) {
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
        var modal = $('#modal_editar_factura_proveedor');
        if (ventana) {
            $.ajax({
                url: 'facturas_proveedor/body_editar_factura_proveedor.php',
                method: 'POST',
                data: {idFacturaProveedor: id},
                success: function (resp) {
                    $('#body_modal_editar_factura_proveedor').html(resp);
                    //inicializamos los selects
                    inicializarSelects(false, modal);
                    modal.modal('show');
                }
            });
        } else {
            sessionStorage.setItem('id_factura_proveedor', id);
            //abrimos una ventana nueva
            let nuevaVentana = window.open('inicio.php?page=facturas_proveedor/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            //borramos el session storage 
            sessionStorage.removeItem('id_factura_proveedor');
        }
    }

    function editarFacturaProveedor(noSwal) {
        // Obtener el formulario
        var form = document.getElementById('form_editar_factura_proveedor');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);
        $.ajax({
            url: 'facturas_proveedor/acciones/editar_factura_proveedor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {
                        Swal.fire({
                            title: '¡Factura proveedor editada correctamente!',
                            icon: 'success',
                            confirmButtonText: 'Ok!'
                        });
                    setTimeout(function () {
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
                    //asi refrescamos la tabla
                    modalEditarFacturaProveedor(formData.get('id_factura_proveedor'), true);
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
    function pagarFacturasProveedor(){
        //capturamos los checkbox seleccionados
        var checkboxes = document.querySelectorAll('input[type="checkbox"][id^="switch_pagada_"]:checked');
        var idsFacturas = Array.from(checkboxes).map(cb => cb.id.replace('switch_pagada_', ''));
        if(idsFacturas.length === 0){
            Swal.fire({
                title: 'Seleccione al menos una factura para marcar como pagada.',
                icon: 'warning',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        $.ajax({
            url: 'facturas_proveedor/acciones/pagar_facturas_proveedor.php',
            method: 'POST',
            data: {ids: idsFacturas},
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {
                    Swal.fire({
                        title: '¡Facturas marcadas como pagadas correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    setTimeout(function () {
                        refrescarTabla();
                    }, 1500);
                } else {
                    Swal.fire({
                        title: 'Error al marcar las facturas como pagadas.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }
    function realizarCalculos(nuevo){
        //inicializamos los valores a 0 para que no de error al hacer los calculos
        var editar = "";
        if (!nuevo) {
            editar = "_e";
        }
        var baseImponible = parseFloat($('#base_imponible' + editar).val()) || 0;
        var ivaPorcentaje = parseFloat($('#iva_porcentaje' + editar).val()) || 0;
        var ivaValor = parseFloat($('#iva_valor' + editar).val()) || 0;
        var retIrpfPorcentaje = parseFloat($('#ret_irpf_porcentaje' + editar).val()) || 0;
        var retIrpfValor = parseFloat($('#ret_irpf_valor' + editar).val()) || 0;

        //si está puesta la base imponible
        if(baseImponible !== 0){
        
            //si el porcentaje de iva es mayor que 0, calculamos el valor del iva
            if(ivaPorcentaje > 0){
                ivaValor = (baseImponible * ivaPorcentaje) / 100;
                $('#iva_valor' + editar).val(ivaValor.toFixed(2));
            }else{
                $('#iva_valor' + editar).val(0);
            }
            //si el porcentaje de retención de irpf es mayor que 0, calculamos el valor de la retención
            if(retIrpfPorcentaje > 0){
                retIrpfValor = (baseImponible * retIrpfPorcentaje) / 100;
                $('#ret_irpf_valor' + editar).val(retIrpfValor.toFixed(2));
            }else{
                $('#ret_irpf_valor' + editar).val(0);
            }
            //calculamos el total de la factura sin restarle el irpf
            var totalSinIrpf = baseImponible + ivaValor;
            $('#total_factura' + editar).val(totalSinIrpf.toFixed(2));
            //calculamos el total de la factura
            var total = baseImponible + ivaValor - retIrpfValor;
            $('#total_irpf' + editar).val(total.toFixed(2));
        
        }
    }
    function obtenerDatosProveedor(nuevo) {
        editar = "";
        if (!nuevo) {
            editar = "_e";
        }
        var idProveedor = $('#proveedor'+editar).val();
        if (idProveedor) {
            $.ajax({
                url: 'proveedores/acciones/obtener_datos_proveedor.php',
                method: 'POST',
                data: {id: idProveedor},
                dataType: 'json',
                success: function (data) {
                    //ponemos el cif 
                    $('#nif_cif'+editar).val(data.cif);
                }
            });
        }
    }
</script>
