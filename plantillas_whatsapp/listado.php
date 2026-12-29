<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Plantillas Whatsapp</h5>
            <?php if (comprobarPermiso('crear_plantillas-whatsapp')):?>
                <button class="btn btn-success" onclick="modalNuevaPlantillaWhatsapp()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva Plantilla Whatsapp
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_plantillas_whatsapp" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Mensaje</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear plantilla whatsapp-->
<div class="modal" id="modal_nueva_plantilla_whatsapp" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de plantillas whatsapp nuevas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_plantilla_whatsapp">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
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
<!-- Modal Editar Plantilla Whatsapp-->
<div class="modal" id="modal_editar_plantilla_whatsapp" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar plantilla whatsapp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_plantilla_whatsapp">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_plantilla-whatsapp')): ?>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    //VARIABLES NECESARIAS
    let table = $('#tabla_plantillas_whatsapp');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_plantilla-whatsapp')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": "plantillas_whatsapp/acciones/listar_plantillas_whatsapp.php",
            "columns": [
                {"data": "nombre"},
                {"data": "mensaje"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarPlantillaWhatsapp('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarPlantillaWhatsapp('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
        $('#tabla_preferencias_contacto tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });
         //doble click para editar aviso
        $('#tabla_preferencias_contacto tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            const id_plantilla_whatsapp = data.id;
            modalEditarPlantillaWhatsapp(id_plantilla_whatsapp, false);
        });
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload();
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if ($('#descripcion' + editar).val() === '') {
            validado = false;
        }
        if ($('#valor' + editar).val() === '') {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                guardarPlantillaWhatsapp();
            } else {
                editarPlantillaWhatsapp();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    //CREAR FAMILIAS
    function modalNuevaPlantillaWhatsapp() {
        var modal = $('#modal_nueva_plantilla_whatsapp');

        $.ajax({
            url: 'plantillas_whatsapp/body_crear_plantillas_whatsapp.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nueva_plantilla_whatsapp').html(resp);
                // Mostrar el modal
                modal.modal('show');

            }
        });
    }

    function guardarPlantillaWhatsapp() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_plantilla_whatsapp');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'plantillas_whatsapp/acciones/crear_plantilla_whatsapp.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                     Swal.fire({
                    title: '¡Plantilla de WhatsApp creada correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                }else
                {
                    Swal.fire({
                        title: 'Error al crear la plantilla de WhatsApp.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                $('#modal_nueva_plantilla_whatsapp').modal('hide');

                modalEditarPlantillaWhatsapp(ultimoId);
                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FAMILIAS
    function modalEditarPlantillaWhatsapp(id) {
        var modal = $('#modal_editar_plantilla_whatsapp');

        $.ajax({
            url: 'plantillas_whatsapp/body_editar_plantillas_whatsapp.php',
            method: 'POST',
            data: {
                "id_plantilla_whatsapp": id,
            },
            success: function (response) {
                $('#body_modal_editar_plantilla_whatsapp').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function editarPlantillaWhatsapp() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_plantilla_whatsapp');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'plantillas_whatsapp/acciones/editar_plantilla_whatsapp.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {
                    Swal.fire({
                        title: response.message,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                } else {
                    Swal.fire({
                        title: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //BORRAR PREFERENCIAS DE CONTACTO
    function borrarPlantillaWhatsapp(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar la plantilla de WhatsApp?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'plantillas_whatsapp/acciones/borrar_plantilla_whatsapp.php',
                    method: 'POST',
                    data: {
                        "id_plantilla_whatsapp": id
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

</script>
