<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Fuentes de Captación</h5>
            <?php if (comprobarPermiso('crear_fuente-captacion')):?>
                <button class="btn btn-success" onclick="modalNuevaFuenteCaptacion()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva fuente de captación
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_fuentes_captacion" class="table table-striped">
            <thead>
            <tr>
                <th>Descripción</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Fuente Captacion-->
<div class="modal" id="modal_nueva_fuente_captacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de fuentes de captación nuevas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_fuente_captacion">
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
<!-- Modal Editar Fuente Captacion-->
<div class="modal" id="modal_editar_fuente_captacion" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar fuente de captación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_fuente_captacion">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_fuente-captacion')): ?>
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
    let table = $('#tabla_fuentes_captacion');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_fuente-captacion')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": "fuentes_captacion/acciones/listar_fuentes_captacion.php",
            "columns": [
                {"data": "descripcion"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarFuenteCaptacion('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarFuenteCaptacion('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
        $('#tabla_fuentes_captacion tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });
         //doble click para editar aviso
        $('#tabla_fuentes_captacion tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            const id_fuente_captacion = data.id;
            modalEditarFuenteCaptacion(id_fuente_captacion, false);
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
                guardarFuenteCaptacion();
            } else {
                editarFuenteCaptacion();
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
    function modalNuevaFuenteCaptacion() {
        var modal = $('#modal_nueva_fuente_captacion');

        $.ajax({
            url: 'fuentes_captacion/body_crear_fuentes_captacion.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nueva_fuente_captacion').html(resp);
                // Mostrar el modal
                modal.modal('show');

            }
        });
    }

    function guardarFuenteCaptacion() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_fuente_captacion');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'fuentes_captacion/acciones/crear_fuente_captacion.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                     Swal.fire({
                    title: '¡Fuente de captación creada correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                }else
                {
                    Swal.fire({
                        title: 'Error al crear la fuente de captación.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                $('#modal_nueva_fuente_captacion').modal('hide');

                modalEditarFuenteCaptacion(ultimoId);
                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FUENTES DE CAPTACIÓN
    function modalEditarFuenteCaptacion(id) {
        var modal = $('#modal_editar_fuente_captacion');

        $.ajax({
            url: 'fuentes_captacion/body_editar_fuentes_captacion.php',
            method: 'POST',
            data: {
                "id": id,
            },
            success: function (response) {
                $('#body_modal_editar_fuente_captacion').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function editarFuenteCaptacion() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_fuente_captacion');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'fuentes_captacion/acciones/editar_fuente_captacion.php',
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

    //BORRAR FUENTES DE CAPTACIÓN
    function borrarFuenteCaptacion(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar la fuente de captación?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'fuentes_captacion/acciones/borrar_fuente_captacion.php',
                    method: 'POST',
                    data: {
                        "id": id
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
