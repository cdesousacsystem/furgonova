<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de proveedores</h5>
            <?php if (comprobarPermiso('crear_proveedor')):?>
                <button class="btn btn-success" onclick="sessionStorage.setItem('nuevo_proveedor', true);modalNuevoProveedor(false)"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo
                    proveedor
                </button>
            <?php endif;?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_proveedores" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre fiscal</th>
                <th>Nombre comercial</th>
                <th>Cif</th>
                <th>Dirección</th>
                <th>Teléfono</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Proveedor-->
<div class="modal" id="modal_nuevo_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de proveedores nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_proveedor">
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
<!-- Modal Editar Proveedor-->
<div class="modal" id="modal_editar_proveedor" tabindex="-1" aria-labelledby="exampleModalLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_proveedor">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                        <?php if (comprobarPermiso('editar_proveedor')): ?>
                        <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)"><i
                                    class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                        </button>
                        <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal para detalles de articulos -->
<div class="modal" id="articuloModal" tabindex="-1" aria-labelledby="articuloModalLabel" aria-hidden="true"style="background-color: rgba(255,255,255,0.8)">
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
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fa-solid fa-times"></i>&nbsp;Cancelar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    //VARIABLES NECESARIAS
    let table = $('#tabla_proveedores');
    let contactosList = [];
    let contactosListEditar = [];
    let ventanasAbiertas = [];

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
        const ultimoIdProveedor = sessionStorage.getItem('id_proveedor');
        const nuevoProveedor = sessionStorage.getItem('nuevo_proveedor');
        if(ultimoIdProveedor){
            modalEditarProveedor(ultimoIdProveedor,true);
            sessionStorage.removeItem('id_proveedor');
        }
        if(nuevoProveedor){
            modalNuevoProveedor(true);
            sessionStorage.removeItem('nuevo_proveedor');
        }
        sessionStorage.removeItem('id_proveedor');
        sessionStorage.removeItem('nuevo_proveedor');
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_proveedor')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": "proveedores/acciones/listar_proveedores.php",
            "columns": [
                {"data": "nombre_fiscal"},
                {"data": "nombre_comercial"},
                {"data": "cif"},
                {"data": "direccion"},
                {"data": "telefono"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarProveedor('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarProveedor('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
                                </div>
                            `;
                    }
                }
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
        $('#tabla_proveedores tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });
        //doble click para editar aviso
        $('#tabla_proveedores tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_proveedor = data.id;
            modalEditarProveedor(id_proveedor,false);
        });
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload(null,false); // false = mantener la paginación
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();
        var editar = "";
        if (!nuevo) {
            editar = "_e";
        }
        var validado = true;
        if ($('#nombre_fiscal' + editar).val() === '') {
            validado = false;
        }
        if ($('#cif' + editar).val() === '') {
            validado = false;
        }
        if (validado) {
            if (nuevo) {
                guardarProveedor();
            } else {
                editarProveedor();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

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
                                <?php if (comprobarPermiso('borrar_contacto-proveedor')): ?>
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
                    url: 'proveedores/acciones/borrar_contacto.php',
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

    //METODOS PARA CREAR PROVEEDORES
    function modalNuevoProveedor(ventana) {
        var modal = $('#modal_nuevo_proveedor');

        $.ajax({
            url: 'proveedores/body_crear_proveedor.php',
            method: 'POST',
            success: function (resp) {
                if(ventana){
                     // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nuevo_proveedor').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                }else{
                    window.open('inicio.php?page=proveedores/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    sessionStorage.removeItem('nuevo_proveedor');
                }
            }
        });
    }

    function guardarProveedor() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_proveedor');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'proveedores/acciones/crear_proveedor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;

                    Swal.fire({
                        title: '¡Proveedor creado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    $('#modal_nuevo_proveedor').modal('hide');

                    modalEditarProveedor(ultimoId,true);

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

    //METODOS PARA EDITAR PROVEEDORES
    function modalEditarProveedor(id,ventana) {
        contactosListEditar = [];

         // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_proveedor") && v.document.getElementById("id_proveedor").value == id) {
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

        var modal = $('#modal_editar_proveedor');

        $.ajax({
            url: 'proveedores/body_editar_proveedor.php',
            method: 'POST',
            data: {
                "id_proveedor": id,
            },
            success: function (response) {
                // Parsear la respuesta JSON
                var resp = JSON.parse(response);
                if(ventana){
                     // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_editar_proveedor').html(resp.htmlContent);

                // Mostrar el modal
                modal.modal('show');
                listarDirectoriosProveedor('');
                }else{
                    sessionStorage.setItem('id_proveedor',id);
                     //abrimos una ventana nueva
                    let nuevaVentana = window.open('inicio.php?page=proveedores/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    if (nuevaVentana) {
                        ventanasAbiertas.push(nuevaVentana);
                    }
                    //borramos el session storage
                    sessionStorage.removeItem('id_proveedor');
                }

                // Ahora puedes usar la variable 'resp.proveedores' en tu código JavaScript
                var contactos = resp.contactos;

                // Procesar los contactos (aquí puedes agregar tu lógica)
                contactos.forEach(function (contacto) {
                    var itemContacto = {
                        id: contacto.id,
                        nombre: contacto.nombre,
                        telefono: contacto.telefono,
                        email: contacto.email
                    };

                    contactosListEditar.push(contacto);
                });

                renderContactos(false);

            }
        });
    }

    function editarProveedor() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_proveedor');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'proveedores/acciones/editar_proveedor.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                // Convertir la respuesta JSON en un objeto JavaScript
                var data = JSON.parse(resp);

                if (data.success) {
                    Swal.fire({
                        title: '¡Proveedor actualizado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    $('#modal_editar_proveedor').modal('hide');

                    // Esperar a que el modal termine de cerrarse y luego abrirlo de nuevo con el nuevo contenido
                    $('#modal_editar_proveedor').on('hidden.bs.modal', function () {
                        modalEditarProveedor(data.id_proveedor,true); // Abre el modal con el contenido cambiado
                        $(this).off('hidden.bs.modal'); // Desactiva el evento para que no se dispare cada vez que cierres el modal
                    });

                    setTimeout(function () {
                        Swal.close();
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1500);
                } else {
                    Swal.fire({
                        title: data.mensaje,
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }

            }
        });
    }

    //BORRAR PROVEEDOR
    function borrarProveedor(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el proveedor?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'proveedores/acciones/borrar_proveedor.php',
                    method: 'POST',
                    data: {
                        "id_proveedor": id
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        if(data.success) {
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
    function openArticuloFicha(idArticulo, idProveedor) {
        // Cargar los detalles del artículo en el modal
        $.ajax({
            url: "proveedores/body_articulo_proveedor_detalles.php",
            method: "GET",
            data: {
            id_articulo: idArticulo,
            id_proveedor: idProveedor
            },
            success: function (data) {
            $("#articuloModalBody").html(data);
            var articuloModal = new bootstrap.Modal(document.getElementById("articuloModal"));
            articuloModal.show();
            }
        });
    }
    //funcion para filtrar la tabla por el input de busqueda
    function filterTable(inputId, tableId, selectId) {
    var input, filter, table, tr, td, i, txtValue, selectedIndex;
    input = document.getElementById(inputId);
    filter = input.value.toUpperCase();
    table = document.getElementById(tableId);
    tr = table.getElementsByTagName("tr");
    selectedIndex = document.getElementById(selectId).value;

    var startDate = document.getElementById("startDate").value;
    var endDate = document.getElementById("endDate").value;

    for (i = 1; i < tr.length; i++) {
        tr[i].style.display = "none";
        td = tr[i].getElementsByTagName("td")[selectedIndex];
        if (td) {
            txtValue = td.textContent || td.innerText;
            if (selectedIndex == "9") {
                var dateValue = new Date(txtValue);
                var start = new Date(startDate);
                var end = new Date(endDate);
                if ((!startDate || dateValue >= start) && (!endDate || dateValue <= end)) {
                    tr[i].style.display = "";
                }
            } else {
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                }
            }
        }
    }
}
function toggleDateInputs() {
    var selectedIndex = document.getElementById("searchParameterPedidos").value;
    if (selectedIndex == "9") {
        document.getElementById("dateRangeFilter").style.display = "flex";
    } else {
        document.getElementById("dateRangeFilter").style.display = "none";
    }
}

    function listarDirectoriosProveedor(url) {
        $.ajax({
            url: 'proveedores/acciones/listar_directorios.php',
            method: 'POST',
            data: {
                id_proveedor: $('#id_proveedor').val(),
                url: url,
                _: Date.now()
            },
            success: function (response) {
                $('#lista_directorios_proveedor').html(response);
            }
        });
    }

    function refrescarDirectoriosProveedor(url) {
        listarDirectoriosProveedor(url);
        setTimeout(function () {
            listarDirectoriosProveedor(url);
        }, 300);
    }

    function crearDirectorioProveedor() {
        $.ajax({
            url: 'proveedores/acciones/crear_directorio.php',
            method: 'POST',
            data: {
                nuevo_directorio: $('#nuevo_directorio_proveedor').val(),
                id_proveedor: $('#id_proveedor').val(),
                url: $('#ruta_actual_proveedores').val()
            },
            success: function (response) {
                var resp = JSON.parse(response);
                var urlActual = $('#ruta_actual_proveedores').val() || '';
                Swal.fire({
                    title: resp.message,
                    icon: resp.success ? 'success' : 'error',
                    confirmButtonText: 'Ok!'
                });
                refrescarDirectoriosProveedor(resp.url !== undefined ? resp.url : urlActual);
                if (resp.success) {
                    $('#nuevo_directorio_proveedor').val('');
                }
            }
        });
    }

    function crearArchivoProveedor() {
        var archivo = $('#nuevo_archivo_proveedor')[0].files[0];
        if (!archivo) {
            Swal.fire({
                title: 'Seleccione un archivo.',
                icon: 'error',
                confirmButtonText: 'Ok!'
            });
            return;
        }

        var formData = new FormData();
        formData.append('nuevo_archivo', archivo);
        formData.append('id_proveedor', $('#id_proveedor').val());
        formData.append('url', $('#ruta_actual_proveedores').val());

        $.ajax({
            url: 'proveedores/acciones/crear_archivo.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                var resp = JSON.parse(response);
                var urlActual = $('#ruta_actual_proveedores').val() || '';
                Swal.fire({
                    title: resp.message,
                    icon: resp.success ? 'success' : 'error',
                    confirmButtonText: 'Ok!'
                });
                refrescarDirectoriosProveedor(resp.url !== undefined ? resp.url : urlActual);
                if (resp.success) {
                    $('#nuevo_archivo_proveedor').val('');
                }
            }
        });
    }

    function borrarArchivoProveedor(url) {
        Swal.fire({
            title: '¿Estás seguro de que deseas eliminar el archivo?',
            text: '¡Esta acción no se puede deshacer!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminarlo',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'proveedores/acciones/borrar_archivo.php',
                    method: 'POST',
                    data: {
                        id_proveedor: $('#id_proveedor').val(),
                        url: url
                    },
                    success: function (response) {
                        var resp = JSON.parse(response);
                        var urlActual = $('#ruta_actual_proveedores').val() || '';
                        Swal.fire({
                            title: resp.message,
                            icon: resp.success ? 'success' : 'error',
                            confirmButtonText: 'Ok!'
                        });
                        refrescarDirectoriosProveedor(resp.url !== undefined ? resp.url : urlActual);
                    }
                });
            }
        });
    }

    function descargarArchivoProveedor(url) {
        var link = document.createElement('a');
        link.href = 'proveedores/documentacion/' + $('#id_proveedor').val() + '/' + url;
        link.download = url.split('/').pop();
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
</script>
