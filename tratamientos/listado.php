<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Tratamientos</h5>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div id="btn_visibilidad" class="mb-0"></div>
                <button class="btn btn-primary"
                        onclick="reorganizarTabla()"><i
                            class="fa-solid fa-rotate-left" title="Reiniciar Preferencias de la tabla"></i>
                </button>
                <button class="btn btn-warning"
                        onclick="modalExportar()"><i class="fa-solid fa-file-export"></i>&nbsp;Exportar
                </button>
                <button class="btn btn-info"
                        onclick="modalImportar()"><i class="fa-solid fa-file-import"></i>&nbsp;Importar
                </button>
                <?php if (comprobarPermiso('crear_tratamiento')): ?>
                    <button class="btn btn-success" onclick="modalNuevoTratamiento(false)"><i
                                class="fa-solid fa-plus"></i>&nbsp;Nuevo Tratamiento
                    </button>
                <?php endif; ?>
            </div>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <select id="filtro_especialidad" class="form-select form-select-sm mb-3" style="width: 300px;"
                data-placeholder="Seleccione una especialidad" onchange="refrescarTabla()">
        </select>
        <table id="tabla_tratamientos" class="table table-striped">
        </table>
    </div>
</div>
<!-- Modal Crear Tratamiento-->
<div class="modal" id="modal_nuevo_tratamiento" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de tratamientos nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_tratamiento">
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
<!-- Modal Editar Tratamiento-->
<div class="modal" id="modal_editar_tratamiento" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar tratamiento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_tratamiento">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_tratamiento')): ?>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Exportar-->
<div class="modal" id="modal_exportar" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Exportar datos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_exportar">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" id="btn-exportar" onclick="exportarDatos(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Exportar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Importar-->
<div class="modal" id="modal_importar" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true">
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
<script>
    //VARIABLES NECESARIAS
    let table = $('#tabla_tratamientos');
    let ventanasAbiertas = [];

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
        listarEspecialidadesFiltro();
        const ultimoIdTratamiento = sessionStorage.getItem('id_tratamiento');
        const nuevoTratamiento = sessionStorage.getItem('nuevo_tratamiento');
        if (ultimoIdTratamiento) {
            modalEditarTratamiento(ultimoIdTratamiento, true);
            sessionStorage.removeItem('id_tratamiento');
        }
        if (nuevoTratamiento) {
            modalNuevoTratamiento(true);
            sessionStorage.removeItem('nuevo_tratamiento');
        }
        sessionStorage.removeItem('id_tratamiento');
        sessionStorage.removeItem('nuevo_tratamiento');

        obtenerPreferenciasColumnas(table.DataTable());

        table.on('column-reorder.dt column-visibility.dt', function () {
            //esperamos un segundo para guardar las preferencias
            guardarPreferenciasColumnas(table.DataTable());
        });
    });

    function iniciarTabla() {
        <?php if (comprobarPermiso('borrar_tratamiento')):?>
        display = "";
        <?php else:?>
        display = "style=display:none";
        <?php endif;?>
        table.DataTable({
            "ajax": {
                "url": "tratamientos/acciones/listar_tratamientos.php",
                "type": "GET",
                "data": function (d) {
                    d.filtro_especialidad = $('#filtro_especialidad').val();
                }
            },
            colReorder: true, // Permitir reordenar columnas
            "columns": [
                {"data": "codigo_articulo", title: "Código"},
                {"data": "especialidad", title: "Especialidad"},
                {"data": "descripcion1", title: "Descripción"},
                {"data": "pvp1", title: "Precio"},
                {"data": "duracion", title: "Duración"},
                {
                    "data": "color", title: "Color", className: "text-start",
                    "render": function (data, type, row, meta) {
                        return `<div style="width: 20px; height: 20px; background-color: ${data}; border: 1px solid #000;"></div>`;
                    }
                },
                {
                    "data": "id_articulo", title: "Acciones",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarTratamiento('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarTratamiento('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
                },
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            },
            dom: "<'row'<'col-sm-12 col-md-10 mt-1'l><'col-sm-12 col-md-2 text-end'f>>" +
                "<'row'<'col-sm-12'tr>>" +
                "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 text-end mt-2'p>>",
            buttons: ['colvis'], // Botón para elegir columnas
            initComplete: function () {
                // Mover el contenedor de los botones al div personalizado
                table.DataTable().buttons().container().appendTo('#btn_visibilidad');
            }
        });
        $('#tabla_tratamientos tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });

        //doble click para editar aviso
        $('#tabla_tratamientos tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_articulo = data.id_articulo;
            modalEditarTratamiento(id_articulo, false);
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
        if ($('#duracion' + editar).val() === '') {
            validado = false;
        }
        if ($('#valor' + editar).val() === '') {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                guardarTratamiento();
            } else {
                editarTratamiento();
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
    function modalNuevoTratamiento(ventana) {
        var modal = $('#modal_nuevo_tratamiento');

        $.ajax({
            url: 'tratamientos/body_crear_tratamientos.php',
            method: 'POST',
            success: function (resp) {
                if (ventana) {
                    // Cargar la respuesta HTML en el cuerpo del modal
                    $('#body_modal_nuevo_tratamiento').html(resp);
                    // Mostrar el modal
                    modal.modal('show');
                } else {
                    sessionStorage.setItem('nuevo_tratamiento', 'true');
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=tratamientos/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=800,height=500');
                    //borramos el sessionStorage
                    sessionStorage.removeItem('nuevo_tratamiento');
                }
                inicializarSelects(true, modal);
            }
        });
    }

    function guardarTratamiento() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_tratamiento');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'tratamientos/acciones/crear_tratamiento.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                    Swal.fire({
                        title: '¡Tratamiento creado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    setTimeout(function () {
                        // Swal.close();
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
                } else {
                    Swal.fire({
                        title: 'Error al crear el tratamiento.',
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                    return;
                }

                $('#modal_nuevo_tratamiento').modal('hide');

                modalEditarTratamiento(ultimoId, true);

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR FAMILIAS
    function modalEditarTratamiento(id, ventana) {
        // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_tratamiento") && v.document.getElementById("id_tratamiento").value == id) {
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

        var modal = $('#modal_editar_tratamiento');
        if (ventana) {
            $.ajax({
                url: 'tratamientos/body_editar_tratamientos.php',
                method: 'POST',
                data: {
                    "id_tratamiento": id,
                },
                success: function (response) {
                    $('#body_modal_editar_tratamiento').html(response);
                    // Mostrar el modal
                    modal.modal('show');

                    inicializarSelects(false, modal);
                }
            });
        } else {
            sessionStorage.setItem('id_tratamiento', id);

            let nuevaVentana = window.open('inicio.php?page=tratamientos/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=800,height=500');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            sessionStorage.removeItem('id_tratamiento');
        }
    }

    function editarTratamiento() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_tratamiento');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'tratamientos/acciones/editar_tratamiento.php',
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
                    setTimeout(function () {
                        // Swal.close();
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                            window.opener.refrescarTabla();
                        }
                    }, 1800);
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

    function borrarFotoTratamiento(idTratamiento) {
        Swal.fire({
            title: '¿Está seguro de que desea borrar la foto?',
            icon: 'warning',
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Sí, borrar'
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: 'tratamientos/acciones/borrar_foto_tratamiento.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    id_tratamiento: idTratamiento
                },
                success: function (response) {
                    if (response.success) {
                        $('#contenedor_imagen_tratamiento').hide();
                        $('#preview_tratamiento_e').attr('src', '');
                        $('#imagen_tratamiento_e').val('');
                        refrescarTabla();
                    } else {
                        Swal.fire({
                            title: response.message || 'No se ha podido borrar la foto.',
                            icon: 'error',
                            confirmButtonText: 'Ok!'
                        });
                    }
                },
                error: function () {
                    Swal.fire({
                        title: 'Error al borrar la foto.',
                        icon: 'error',
                        confirmButtonText: 'Ok!'
                    });
                }
            });
        });
    }

    //BORRAR TRATAMIENTOS
    function borrarTratamiento(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el tratamiento?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'tratamientos/acciones/borrar_tratamiento.php',
                    method: 'POST',
                    data: {
                        "id_tratamiento": id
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

    function inicializarSelects(nuevo, modal) {
        var idEspecialidad = "";
        var editar = "";

        if (!nuevo) {
            editar = "_e";
            idEspecialidad = $('#codigo_especialidad').val();
        }

        var selectEspecialidad = modal.find('#select-especialidad' + editar);
        const campoColor = modal.find('input[name="color"]');
        const campoDuracion = modal.find('input[name="duracion"]');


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
        selectEspecialidad.on('select2:select', function (event) {
            const {color, duracion} = event.params.data;
            if (typeof color === 'string' && /^#[0-9a-f]{6}$/i.test(color)) {
                campoColor.val(color);
            }
            if (duracion != null && duracion !== '') {
                campoDuracion.val(duracion);
            }
        });

        if (!nuevo) {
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
        }
    }

    function listarEspecialidadesFiltro() {
        var filtroEspecialidad = $('#filtro_especialidad');

        filtroEspecialidad.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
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

    //FUNCIONES PARA REORGANIZAR TABLAS
    function obtenerPreferenciasColumnas(table) {
        $.ajax({
            url: 'preferencias_tablas/obtener_preferencias_columnas.php',
            data: {
                tabla: 'articulos'
            },
            method: 'GET',
            async: false, //esto hace que la funcion espere a que termine la peticion antes de continuar
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    const orden = JSON.parse(response.orden);
                    const visibilidad = JSON.parse(response.visibilidad);

                    // Aplicar el orden de columnas
                    table.colReorder.order(orden, true);

                    // Aplicar la visibilidad de columnas
                    visibilidad.forEach((visible, index) => {
                        table.column(index).visible(visible);
                    });
                    //arreglamos para que
                } else {
                    console.log('No se encontraron preferencias de columnas');
                }
            }
        });
    }

    function guardarPreferenciasColumnas(table) {
        // Obtener orden (si ColReorder está disponible) y visibilidad de columnas
        let orden = [];
        try {
            orden = table.colReorder.order();
        } catch (e) {
            console.warn('No se pudo obtener el orden de columnas:', e);
        }

        let visibilidad = [];
        try {
            const visApi = table.columns().visible();
            // Si tiene toArray (API), convertir, si no asumir que es array
            visibilidad = (typeof visApi.toArray === 'function') ? visApi.toArray() : Array.from(visApi);
        } catch (e) {
            console.error('Error al obtener la visibilidad de columnas:', e);
        }
        console.log('Orden de columnas:', orden);
        console.log('Visibilidad de columnas:', visibilidad);
        $.ajax({
            url: 'preferencias_tablas/guardar_preferencias_columnas.php',
            method: 'POST',
            async: false, //esto hace que la funcion espere a que termine la peticion antes de continuar
            data: {
                orden: JSON.stringify(orden),
                visibilidad: JSON.stringify(visibilidad),
                tabla: 'articulos'
            },
            success: function (response) {
                const resp = JSON.parse(response);
                if (resp.success) {
                    console.log('Preferencias de columnas guardadas correctamente');
                } else {
                    console.log('Error al guardar las preferencias de columnas');
                }
            }
        });
    }

    function reorganizarTabla() {
        $.ajax({
            url: 'preferencias_tablas/borrar_preferencias_columnas.php',
            data: {
                tabla: 'articulos'
            },
            method: 'POST',
            success: function (response) {
                const res = JSON.parse(response);
                if (res.success) {
                    Swal.fire({
                        title: 'Preferencias de tabla reiniciadas',
                        icon: 'success',
                        confirmButtonText: 'Ok'
                    });
                } else {
                    Swal.fire({
                        title: res.message,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                }
                setTimeout(function () {
                    //reiniciamos los ordenes y visivilidades originales
                    window.location.reload();
                }, 1500);
            }
        });
    }

    // FIN DE FUNCIONES PARA REORGANIZAR TABLAS

    function renderImagenEnDiv(inputId, previewId) {
        const input = document.getElementById(inputId);
        const preview = document.getElementById(previewId);

        input.addEventListener('change', function () {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.setAttribute('src', e.target.result);
                    preview.style.display = 'block'; // Muestra la imagen
                    if (previewId === 'preview_tratamiento_e') {
                        $('#contenedor_imagen_tratamiento').show();
                    }
                }
                reader.readAsDataURL(file);
            }
        });
    }

    //FUNCIONES IMPORTAR/EXPORTAR
    function modalExportar() {
        var modal = $('#modal_exportar');

        $.ajax({
            url: 'tratamientos/body_exportar.php',
            method: 'POST',
            success: function (response) {
                $('#body_modal_exportar').html(response);
                // Mostrar el modal
                modal.modal('show');

                var selectEspecialidad = $('#select-especialidad_exportar');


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
            }
        });
    }

    function exportarDatos(e) {
        e.preventDefault();
        document.getElementById('form_exportar').submit();
    }

    function modalImportar(tipo) {
        var modal = $('#modal_importar');

        $.ajax({
            url: 'tratamientos/body_importar.php',
            method: 'POST',
            data: {
                "tipo": tipo
            },
            success: function (response) {
                $('#body_modal_importar').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function importarDatos(e) {
        e.preventDefault();
        // Obtener el formulario
        var form = document.getElementById('form_importar');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'tratamientos/acciones/importar_datos.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Importación realizada correctamente!',
                        text: `Insertados: ${response.insertados}
                               Actualizados: ${response.actualizados}
                               Errores: ${response.errores}`,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#modal_importar').modal('hide');
                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                    }, 1000);
                } else {
                    Swal.fire({
                        title: '¡Error!',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

</script>
