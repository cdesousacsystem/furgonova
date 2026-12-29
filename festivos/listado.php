<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Festivos</h5>
            <?php if (comprobarPermiso('crear_festivo')):?>
                <button class="btn btn-success" onclick="modalNuevoFestivo()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo festivo
                </button>
            <?php endif;?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <div class="row mb-5">
            <div class="col-md-4">
                <label for="fecha_inicio" class="form-label">Desde:</label>
                <input type="date" class="form-control" id="fecha_inicio"
                       value="<?php echo date('Y-01-01'); ?>" onchange="refrescarTabla();">
            </div>
            <div class="col-md-4">
                <label for="fecha_fin" class="form-label">Hasta:</label>
                <input type="date" class="form-control" id="fecha_fin" value="<?php echo date('Y-12-31'); ?>"
                       onchange="refrescarTabla();">
            </div>
            <div class="col-md-4">
                <label for="select-tipo_f" class="form-label">Tipo:</label>
                <select class="form-select" id="select-tipo_f"
                        onchange="refrescarTabla();">
                    <option value="">Todos</option>
                    <option value="nacional">Nacional</option>
                    <option value="local">Local</option>
                    <option value="autonomico">Autonómico</option>
                </select>
            </div>
        </div>
        <table id="tabla_festivos" class="table table-striped">
            <thead>
            <tr>
                <th align="center">Nombre</th>
                <th align="center">Fecha</th>
                <th align="center">Tipo</th>
                <th align="center">Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear-->
<div class="modal" id="modal_nuevo_festivo" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Nuevo festivo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_festivo">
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
<!-- Modal Editar-->
<div class="modal" id="modal_editar_festivo" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar festivo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_festivo">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                            class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_festivo')): ?>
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
    let table;

    //METODOS GENERALES
    $(document).ready(function() {
        iniciarTabla();
    });

    function iniciarTabla() {
        table = $('#tabla_festivos').DataTable({
            "ajax": {
                "url": "festivos/acciones/listar_festivos.php",
                "type": "POST", // Método POST para enviar los parámetros
                "data": function (d) {
                    d.fecha_inicio = $('#fecha_inicio').val();
                    d.fecha_fin = $('#fecha_fin').val();
                    d.tipo = $('#select-tipo_f').val();
                }
            },
            "columns": [
                {"data": "nombre"},
                {"data": "fecha_formateada"},
                {"data": "tipo"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        return `
                            <div style="display: flex; justify-content: left; gap: 5px;">
                                <button class="btn btn-warning" onclick="modalEditarFestivo('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                <?php if (comprobarPermiso('borrar_festivo')): ?>
                                <button class="btn btn-danger" onclick="borrarFestivo('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
                                <?php endif; ?>
                            </div>
                            `;
                    }
                }
            ],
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
    }

    function refrescarTabla() {
        table.ajax.reload();
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        var validado = true;

        if ($('#fecha' + editar).val() === '') {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                guardarFestivo();
            } else {
                editarFestivo();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    //CREAR FESTIVOS
    function modalNuevoFestivo() {
        var modal = $('#modal_nuevo_festivo');

        $.ajax({
            url: 'festivos/body_crear_festivo.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nuevo_festivo').html(resp);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function guardarFestivo() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_festivo');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'festivos/acciones/crear_festivo.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                }

                $('#modal_nuevo_festivo').modal('hide');

                Swal.fire({
                    title: '¡Festivo creado correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                modalEditarFestivo(ultimoId);

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FESTIVOS
    function modalEditarFestivo(id) {
        var modal = $('#modal_editar_festivo');

        $.ajax({
            url: 'festivos/body_editar_festivo.php',
            method: 'POST',
            data: {
                "id": id,
            },
            success: function (response) {
                $('#body_modal_editar_festivo').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function editarFestivo() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_festivo');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'festivos/acciones/editar_festivo.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                Swal.fire({
                    title: '¡Festivo actualizado correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    function borrarFestivo(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el festivo?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'festivos/acciones/borrar_festivo.php',
                    method: 'POST',
                    data: {
                        "id": id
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
</script>
