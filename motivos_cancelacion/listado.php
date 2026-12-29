<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Motivos de Cancelación</h5>
            <?php if (comprobarPermiso('crear_motivos-de-cancelacion')):?>
                <button class="btn btn-success" onclick="modalNuevoMotivoCancelacion()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo motivo de cancelación
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_motivos_cancelacion" class="table table-striped">
            <thead>
            <tr>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Motivo de Cancelación-->
<div class="modal" id="modal_nuevo_motivo_cancelacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de motivos de cancelación nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_motivo_cancelacion">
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
<!-- Modal Editar Motivo de Cancelación-->
<div class="modal" id="modal_editar_motivo_cancelacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar motivo de cancelación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_motivo_cancelacion">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_motivos-de-cancelacion')): ?>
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
    let table = $('#tabla_motivos_cancelacion');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_motivos-de-cancelacion')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": "motivos_cancelacion/acciones/listar_motivos_cancelacion.php",
            "columns": [
                {"data": "descripcion"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarMotivoCancelacion('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarMotivoCancelacion('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
        $('#tabla_motivos_cancelacion tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });
         //doble click para editar aviso
        $('#tabla_motivos_cancelacion tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            const id_motivo_cancelacion = data.id;
            modalEditarMotivoCancelacion(id_motivo_cancelacion, false);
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
                guardarMotivoCancelacion();
            } else {
                editarMotivoCancelacion();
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
    function modalNuevoMotivoCancelacion() {
        var modal = $('#modal_nuevo_motivo_cancelacion');

        $.ajax({
            url: 'motivos_cancelacion/body_crear_motivos_cancelacion.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nuevo_motivo_cancelacion').html(resp);
                // Mostrar el modal
                modal.modal('show');

            }
        });
    }

    function guardarMotivoCancelacion() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_motivo_cancelacion');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'motivos_cancelacion/acciones/crear_motivo_cancelacion.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                     Swal.fire({
                    title: '¡Motivo de cancelación creado correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                }else
                {
                    Swal.fire({
                        title: 'Error al crear el motivo de cancelación.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                $('#modal_nuevo_motivo_cancelacion').modal('hide');

                modalEditarMotivoCancelacion(ultimoId);
                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FAMILIAS
    function modalEditarMotivoCancelacion(id) {
        var modal = $('#modal_editar_motivo_cancelacion');

        $.ajax({
            url: 'motivos_cancelacion/body_editar_motivos_cancelacion.php',
            method: 'POST',
            data: {
                "id_motivo_cancelacion": id,
            },
            success: function (response) {
                $('#body_modal_editar_motivo_cancelacion').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function editarMotivoCancelacion() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_motivo_cancelacion');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'motivos_cancelacion/acciones/editar_motivo_cancelacion.php',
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

    //BORRAR MOTIVOS DE CANCELACIÓN
    function borrarMotivoCancelacion(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el motivo de cancelación?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'motivos_cancelacion/acciones/borrar_motivo_cancelacion.php',
                    method: 'POST',
                    data: {
                        "id_motivo_cancelacion": id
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
