<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Preferencias de Contacto</h5>
            <?php if (comprobarPermiso('crear_preferencia-contacto')):?>
                <button class="btn btn-success" onclick="modalNuevaPreferenciaContacto()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva Preferencia de Contacto
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_preferencias_contacto" class="table table-striped">
            <thead>
            <tr>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Preferencia de Contacto-->
<div class="modal" id="modal_nueva_preferencia_contacto" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de preferencias de contacto nuevas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_preferencia_contacto">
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
<!-- Modal Editar Preferencia de Contacto-->
<div class="modal" id="modal_editar_preferencia_contacto" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar preferencia de contacto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_preferencia_contacto">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_preferencia-contacto')): ?>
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
    let table = $('#tabla_preferencias_contacto');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_preferencia-contacto')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": "preferencias_contacto/acciones/listar_preferencias_contacto.php",
            "columns": [
                {"data": "descripcion"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarPreferenciaContacto('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarPreferenciaContacto('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
            const id_preferencia_contacto = data.id;
            modalEditarPreferenciaContacto(id_preferencia_contacto, false);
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
                guardarPreferenciaContacto();
            } else {
                editarPreferenciaContacto();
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
    function modalNuevaPreferenciaContacto() {
        var modal = $('#modal_nueva_preferencia_contacto');

        $.ajax({
            url: 'preferencias_contacto/body_crear_preferencias_contacto.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nueva_preferencia_contacto').html(resp);
                // Mostrar el modal
                modal.modal('show');

            }
        });
    }

    function guardarPreferenciaContacto() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_preferencia_contacto');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'preferencias_contacto/acciones/crear_preferencia_contacto.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                     Swal.fire({
                    title: '¡Preferencia de contacto creada correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                }else
                {
                    Swal.fire({
                        title: 'Error al crear la preferencia de contacto.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                $('#modal_nueva_preferencia_contacto').modal('hide');

                modalEditarPreferenciaContacto(ultimoId);
                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FAMILIAS
    function modalEditarPreferenciaContacto(id) {
        var modal = $('#modal_editar_preferencia_contacto');

        $.ajax({
            url: 'preferencias_contacto/body_editar_preferencias_contacto.php',
            method: 'POST',
            data: {
                "id_preferencia_contacto": id,
            },
            success: function (response) {
                $('#body_modal_editar_preferencia_contacto').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function editarPreferenciaContacto() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_preferencia_contacto');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'preferencias_contacto/acciones/editar_preferencia_contacto.php',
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
    function borrarPreferenciaContacto(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar la preferencia de contacto?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'preferencias_contacto/acciones/borrar_preferencia_contacto.php',
                    method: 'POST',
                    data: {
                        "id_preferencia_contacto": id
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
