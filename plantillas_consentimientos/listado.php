<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Plantillas de Consentimientos</h5>
            <?php if (comprobarPermiso('crear_plantilla-consentimiento')): ?>
                <button class="btn btn-success" onclick="modalNuevaPlantillaConsentimiento()">
                    <i class="fa-solid fa-plus"></i>&nbsp;Nueva plantilla
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_plantillas_consentimientos" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Especialidad</th>
                <th>Documento HTML</th>
                <th>Nombre paciente</th>
                <th>CIF</th>
                <th>Firma</th>
	                <th>Fecha actual</th>
	                <th>Nombre tecnico</th>
	                <th>LOPD</th>
	                <th>Acciones</th>
	            </tr>
            </thead>
        </table>
    </div>
</div>

<div class="modal" id="modal_nueva_plantilla_consentimiento" tabindex="-1" aria-labelledby="modalNuevaPlantillaConsentimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalNuevaPlantillaConsentimientoLabel">Gestion de nueva plantilla de consentimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nueva_plantilla_consentimiento"></div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="comprobarDatosPlantillaConsentimiento(event, true)">
                        <i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="modal_editar_plantilla_consentimiento" tabindex="-1" aria-labelledby="modalEditarPlantillaConsentimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEditarPlantillaConsentimientoLabel">Editar plantilla de consentimiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_plantilla_consentimiento"></div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_plantilla-consentimiento')): ?>
                    <button type="button" class="btn btn-success" onclick="comprobarDatosPlantillaConsentimiento(event, false)">
                        <i class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let tablePlantillasConsentimientos = $('#tabla_plantillas_consentimientos');

    $(document).ready(function () {
        iniciarTablaPlantillasConsentimientos();
    });

    function renderCheck(valor) {
        if (parseInt(valor, 10) === 1) {
            return '<span class="badge bg-success">Si</span>';
        }

        return '<span class="badge bg-secondary">No</span>';
    }

    function iniciarTablaPlantillasConsentimientos() {
        <?php if (comprobarPermiso('borrar_plantilla-consentimiento')): ?>
            let display = "";
        <?php else: ?>
            let display = "style=display:none";
        <?php endif; ?>

        tablePlantillasConsentimientos.DataTable({
            "ajax": "plantillas_consentimientos/acciones/listar_plantillas_consentimientos.php",
            "columns": [
                {"data": "nombre"},
                {"data": "nombre_especialidad", "defaultContent": ""},
                {"data": "nombre_html", "defaultContent": ""},
                {"data": "nombre_paciente", "render": function (data) { return renderCheck(data); }},
                {"data": "dni_paciente", "render": function (data) { return renderCheck(data); }},
                {"data": "firma", "render": function (data) { return renderCheck(data); }},
                {"data": "fecha_actual", "render": function (data) { return renderCheck(data); }},
                {"data": "nombre_tecnico", "render": function (data) { return renderCheck(data); }},
                {"data": "lopd", "render": function (data) { return renderCheck(data); }},
                {
                    "data": "id",
                    "render": function (data) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarPlantillaConsentimiento('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarPlantillaConsentimiento('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
                                </div>`;
                    }
                }
            ],
            language: {
                "sProcessing": "Procesando...",
                "sLengthMenu": "Mostrar _MENU_ registros",
                "sZeroRecords": "No se encontraron resultados",
                "sEmptyTable": "Ningun dato disponible en esta tabla",
                "sInfo": "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
                "sInfoFiltered": "(filtrado de un total de _MAX_ registros)",
                "sSearch": "Buscar:",
                "sInfoThousands": ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst": "Primero",
                    "sLast": "Ultimo",
                    "sNext": "Siguiente",
                    "sPrevious": "Anterior"
                },
                "oAria": {
                    "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
                }
            }
        });

        $('#tabla_plantillas_consentimientos tbody').on('click', 'tr', function () {
            $(this).addClass('table-primary').siblings().removeClass('table-primary');
        });

        $('#tabla_plantillas_consentimientos tbody').on('dblclick', 'tr', function () {
            const data = tablePlantillasConsentimientos.DataTable().row(this).data();
            if (data && data.id) {
                modalEditarPlantillaConsentimiento(data.id);
            }
        });
    }

    function refrescarTablaPlantillasConsentimientos() {
        tablePlantillasConsentimientos.DataTable().ajax.reload();
    }

    function comprobarDatosPlantillaConsentimiento(e, nuevo) {
        e.preventDefault();
        var editar = nuevo ? "" : "_e";

        if ($('#nombre' + editar).val() === '' || $('#select_especialidad' + editar).val() === null || $('#select_especialidad' + editar).val() === '') {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        if (nuevo) {
            guardarPlantillaConsentimiento();
        } else {
            editarPlantillaConsentimiento();
        }
    }

    function modalNuevaPlantillaConsentimiento() {
        var modal = $('#modal_nueva_plantilla_consentimiento');

        $.ajax({
            url: 'plantillas_consentimientos/body_crear_plantilla_consentimiento.php',
            method: 'POST',
            success: function (resp) {
                $('#body_modal_nueva_plantilla_consentimiento').html(resp);
                inicializarSelects(true, modal);
                modal.modal('show');
            }
        });
    }

    function guardarPlantillaConsentimiento() {
        var form = document.getElementById('form_crear_plantilla_consentimiento');
        var formData = new FormData(form);

        $.ajax({
            url: 'plantillas_consentimientos/acciones/crear_plantilla_consentimiento.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (!response.success) {
                    Swal.fire({
                        title: response.message || 'Error al crear la plantilla de consentimiento.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                Swal.fire({
                    title: 'Plantilla de consentimiento creada correctamente.',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                $('#modal_nueva_plantilla_consentimiento').modal('hide');
                modalEditarPlantillaConsentimiento(response.ultimoId);

                setTimeout(function () {
                    Swal.close();
                    refrescarTablaPlantillasConsentimientos();
                }, 1500);
            }
        });
    }

    function modalEditarPlantillaConsentimiento(id) {
        var modal = $('#modal_editar_plantilla_consentimiento');

        $.ajax({
            url: 'plantillas_consentimientos/body_editar_plantilla_consentimiento.php',
            method: 'POST',
            data: {
                "id_plantilla_consentimiento": id
            },
            success: function (response) {
                $('#body_modal_editar_plantilla_consentimiento').html(response);
                inicializarSelects(false, modal);
                modal.modal('show');
            }
        });
    }

    function editarPlantillaConsentimiento() {
        var form = document.getElementById('form_editar_plantilla_consentimiento');
        var formData = new FormData(form);

        $.ajax({
            url: 'plantillas_consentimientos/acciones/editar_plantilla_consentimiento.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                Swal.fire({
                    title: response.message,
                    icon: response.success ? 'success' : 'error',
                    confirmButtonText: response.success ? 'Ok!' : 'Cerrar'
                });

                setTimeout(function () {
                    Swal.close();
                    refrescarTablaPlantillasConsentimientos();
                }, 1500);
            }
        });
    }

    function borrarPlantillaConsentimiento(id) {
        Swal.fire({
            title: "Esta seguro de que desea borrar la plantilla de consentimiento?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Si",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'plantillas_consentimientos/acciones/borrar_plantilla_consentimiento.php',
                    method: 'POST',
                    data: {
                        "id_plantilla_consentimiento": id
                    },
                    success: function (resp) {
                        var data = JSON.parse(resp);

                        Swal.fire({
                            title: data.message,
                            icon: data.success ? 'success' : 'error',
                            confirmButtonText: 'Ok!'
                        });

                        setTimeout(function () {
                            refrescarTablaPlantillasConsentimientos();
                            Swal.close();
                        }, 1500);
                    }
                });
            }
        });
    }
    function inicializarSelects(nuevo,modal){
        var editar = "";

        if (!nuevo) {
            editar = "_e";
            id_especialidad = $('#id_especialidad_actual' + editar).val();
        }
	        var selectEspecialidad = $('#select_especialidad' + editar);
	        var selectDocumento = $('#nombre_html' + editar);
	        selectDocumento.select2({
	            theme: "bootstrap-5",
	            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
	            placeholder: selectDocumento.data('placeholder'),
	            allowClear: true,
	            dropdownParent: modal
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
        if (!nuevo) {
            $.ajax({
                url: 'especialidades/acciones/get_especialidad_by_id.php',
                data: {id: id_especialidad},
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
        }
    }
</script>
