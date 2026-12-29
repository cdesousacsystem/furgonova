<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de usuarios</h5>
            <?php if (comprobarPermiso('crear_usuario')): ?>
                <button class="btn btn-success" onclick="modalNuevoUsuario()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo
                    usuario
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_usuarios" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Nombre de usuario</th>
                <th>Nif</th>
                <th>Fecha de nacimiento</th>
                <th>Dirección</th>
                <th>Teléfonos</th>
                <th>Email</th>
                <th>Web</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Usuario-->
<div class="modal" id="modal_nuevo_usuario" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de usuarios nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_usuario">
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
<!-- Modal Editar Usuario-->
<div class="modal" id="modal_editar_usuario" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_usuario">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_usuario')): ?>
                    <button type="button" class="btn btn-success" onclick="comprobarDatos(event, false)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal Cambiar Contraseña-->
<div class="modal custom-modal" id="modal_cambiar_contrasena" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Cambiar contraseña</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_cambiar_contrasena" style="background: white">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <button type="button" class="btn btn-success" onclick="cambiarContrasena(event)"><i
                                class="fa-solid fa-floppy-disk"></i>&nbsp;Guardar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    //VARIABLES NECESARIAS
    let table = $('#tabla_usuarios');

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        table.DataTable({
            "ajax": "usuarios/acciones/listar_usuarios.php",
            "columns": [
                {"data": "nombre"},
                {"data": "user"},
                {"data": "nif"},
                {"data": "fecha_nac"},
                {"data": "direccion"},
                {"data": "n_telefonos"},
                {"data": "email"},
                {
                    "data": "web",
                    "render": function (data) {
                        return data == 1 ? 'Si' : 'No';
                    }
                },
                {
                    "data": "id_usuario",
                    "render": function (data, type, row, meta) {
                        let disabled = "";
                        if (data === '1') {
                            disabled = "disabled";
                        }
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarUsuario('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <?php if (comprobarPermiso('borrar_usuario')): ?>
                                    <button class="btn btn-danger ${disabled}" onclick="borrarUsuario('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
                                    <?php endif; ?>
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
         $('#tabla_usuarios tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });
         //doble click para editar aviso
        $('#tabla_usuarios tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            const id_usuario = data.id_usuario;
            modalEditarUsuario(id_usuario, false);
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

        if ($('#nombre' + editar).val() === '') {
            validado = false;
        }

        if ($('#user' + editar).val() === '') {
            validado = false;
        }

        if ($('#clave' + editar).val() === '') {
            validado = false;
        }

        if ($('#select-horario' + editar).val() === null) {
            validado = false;
        }

        if (validado) {
            if (nuevo) {
                guardarUsuario();
            } else {
                editarUsuario();
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    function initSelectHorarios(nuevo, modal) {
        var editar = "";
        var idHorario = "";
        var idEspecialidad = "";

        if (!nuevo) {
            editar = "_e";
            idHorario = $('#horario').val();
            idEspecialidad = $('#id-especialidad').val();
        }

        var selectHorario = $('#select-horario' + editar);
        var selectEspecialidad = $('#especialidad' + editar);

        selectHorario.select2({
            theme: "bootstrap-5",
            width: $(this).data('width') ? $(this).data('width') : $(this).hasClass('w-100') ? '100%' : 'style',
            placeholder: $(this).data('placeholder'),
            dropdownParent: modal,
            ajax: {
                url: 'horarios/acciones/select2_horarios.php',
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
            // Cargar el valor inicial seleccionado
            $.ajax({
                url: 'horarios/acciones/get_horario_by_id.php', // Ruta a un archivo PHP que obtiene la horario por ID
                data: {id: idHorario},
                dataType: 'json',
                success: function (data) {
                    // Crear una nueva opción si no existe
                    if (selectHorario.find("option[value='" + data.id + "']").length) {
                        selectHorario.val(data.id).trigger('change');
                    } else {
                        var newOption = new Option(data.text, data.id, true, true);
                        selectHorario.append(newOption).trigger('change');
                    }
                }
            });
            // Cargar el valor inicial seleccionado
            $.ajax({
                url: 'especialidades/acciones/get_especialidad_by_id.php', // Ruta a un archivo PHP que obtiene la especialidad por ID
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
    //METODOS PARA CREAR USUARIOS
    function modalNuevoUsuario() {
        var modal = $('#modal_nuevo_usuario');

        $.ajax({
            url: 'usuarios/body_crear_usuario.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nuevo_usuario').html(resp);
                // Mostrar el modal
                modal.modal('show');

                document.getElementById('img_usuario').addEventListener('change', function (event) {
                    var divImagen = document.getElementById('div_imagen');
                    divImagen.innerHTML = ''; // Limpiar el contenido anterior

                    var file = event.target.files[0];
                    if (file) {
                        var reader = new FileReader();
                        reader.onload = function (e) {
                            var img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = 'Imagen subida';
                            img.style.maxWidth = '100%';
                            img.style.maxHeight = '320px';
                            divImagen.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                });

                initSelectHorarios(true, modal);
            }
        });
    }

    function guardarUsuario() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_usuario');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'usuarios/acciones/crear_usuario.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;

                    $('#modal_nuevo_usuario').modal('hide');

                    Swal.fire({
                        title: '¡Usuario creado correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    modalEditarUsuario(ultimoId);

                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                    }, 1500);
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

    //METODOS PARA EDITAR USUARIOS
    function modalEditarUsuario(id) {
        var modal = $('#modal_editar_usuario');

        $.ajax({
            url: 'usuarios/body_editar_usuario.php',
            method: 'POST',
            data: {
                "id_usuario": id,
            },
            success: function (response) {
                $('#body_modal_editar_usuario').html(response);
                // Mostrar el modal
                modal.modal('show');

                document.getElementById('img_usuario_e').addEventListener('change', function (event) {
                    var divImagen = document.getElementById('div_imagen_e');
                    divImagen.innerHTML = ''; // Limpiar el contenido anterior

                    var file = event.target.files[0];
                    if (file) {
                        $('#imagen_usuario').hide();
                        var reader = new FileReader();
                        reader.onload = function (e) {
                            var img = document.createElement('img');
                            img.src = e.target.result;
                            img.alt = 'Imagen subida';
                            img.style.maxWidth = '100%';
                            img.style.maxHeight = '320px';
                            divImagen.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                });

                initSelectHorarios(false, modal);
                listarDirectoriosUsuario('');
                listarNominasUsuario();

                // Activar la lógica de exclusividad de checkboxes
                const admin = document.getElementById("admin_e");
                const terminal = document.getElementById("terminal_e");

                if (admin && terminal) {
                    admin.addEventListener("change", function () {
                        if (admin.checked) terminal.checked = false;
                    });

                    terminal.addEventListener("change", function () {
                        if (terminal.checked) admin.checked = false;
                    });
                }
            }
        });
    }

    function modalCambiarContrasena(e, id_usuario, clave) {
        e.preventDefault();

        var modal = $('#modal_cambiar_contrasena');

        $.ajax({
            url: 'usuarios/body_cambiar_contrasena.php',
            method: 'POST',
            data: {
                "id_usuario": id_usuario,
                "clave": clave,
            },
            success: function (response) {
                $('#body_modal_cambiar_contrasena').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function cambiarContrasena(e) {
        e.preventDefault();

        var data = $('#form_cambiar_contrasena').serializeArray();

        $.ajax({
            url: 'usuarios/acciones/cambiar_contrasena.php',
            method: 'POST',
            data: data,
            success: function (response) {
                // Convertir la respuesta JSON en un objeto JavaScript
                var data = JSON.parse(response);

                // Verificar si la operación fue exitosa
                if (data.success) {
                    // Mostrar un mensaje de éxito
                    Swal.fire({
                        title: data.message,
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    setTimeout(function () {
                        Swal.close();
                        $('#modal_cambiar_contrasena').modal('hide');
                    }, 1500);
                } else {
                    // Mostrar un mensaje de error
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

	    function editarUsuario() {
	        // Obtener el formulario
	        var form = document.getElementById('form_editar_usuario');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'usuarios/acciones/editar_usuario.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Datos del usuario actualizados correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                    }, 1500);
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

	    function borrarFotoUsuario(idUsuario) {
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
	                url: 'usuarios/acciones/borrar_foto_usuario.php',
	                method: 'POST',
	                dataType: 'json',
	                data: {
	                    id_usuario: idUsuario
	                },
	                success: function (response) {
	                    if (response.success) {
	                        $('#contenedor_imagen_usuario').remove();
	                        $('#div_imagen_e').empty();
	                        $('#img_usuario_e').val('');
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

	    //BORRAR USUARIO
	    function borrarUsuario(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el usuario?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'usuarios/acciones/borrar_usuario.php',
                    method: 'POST',
                    data: {
                        "id_usuario": id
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

    function toggleBaja(nuevo, checked) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        document.getElementById("motivo_baja" + editar).disabled = !checked;
    }

    function listarDirectoriosUsuario(url) {
        $.ajax({
            url: 'usuarios/acciones/listar_directorios.php',
            method: 'POST',
            data: {
                id_usuario: $('#id_usuario').val(),
                url: url,
                _: Date.now()
            },
            success: function (response) {
                $('#lista_directorios_usuario').html(response);
            }
        });
    }

    function listarNominasUsuario() {
        $.ajax({
            url: 'usuarios/acciones/listar_nominas.php',
            method: 'POST',
            dataType: 'json',
            data: {
                id_usuario: $('#id_usuario').val()
            },
            success: function (response) {
                if (response.success) {
                    $('#tbody_nominas_usuario').html(response.html);
                    return;
                }

                Swal.fire({
                    title: response.message || 'Error al listar liquidaciones.',
                    icon: 'error',
                    confirmButtonText: 'Ok!'
                });
            }
        });
    }

    function crearNominaUsuario() {
        const hoy = new Date();
        const year = hoy.getFullYear();
        const month = String(hoy.getMonth() + 1).padStart(2, '0');
        const day = String(hoy.getDate()).padStart(2, '0');
        const fecha = year + '-' + month + '-' + day;
        const mes = year + '-' + month;

        $.ajax({
            url: 'usuarios/acciones/insertar_nomina.php',
            method: 'POST',
            dataType: 'json',
            data: {
                id_usuario: $('#id_usuario').val(),
                fecha: fecha,
                mes: mes,
                nombre: $('#nombre_e').val() || $('#nomina_nombre_usuario').val(),
                dni: $('#nif_e').val() || $('#nomina_dni_usuario').val()
            },
            success: function (response) {
                if (response.success) {
                    listarNominasUsuario();
                    return;
                }

                Swal.fire({
                    title: response.message || 'Error al crear la liquidacion.',
                    icon: 'error',
                    confirmButtonText: 'Ok!'
                });
            }
        });
    }

    function obtenerCampoNomina(id, campo) {
        return $('.nomina-campo-' + id + '[data-campo="' + campo + '"]');
    }

    function obtenerNumeroNomina(id, campo) {
        return parseFloat(obtenerCampoNomina(id, campo).val()) || 0;
    }

    function ponerNumeroNomina(id, campo, valor) {
        obtenerCampoNomina(id, campo).val((Math.round(valor * 100) / 100).toFixed(2));
    }

    function calcularNominaUsuario(id) {
        const salario = obtenerNumeroNomina(id, 'salario_base_extras');
        const ssTrabajador = obtenerNumeroNomina(id, 'aportaciones_ss_trabajador');
        const irpfPorcentaje = obtenerNumeroNomina(id, 'irpf_porcentaje');
        const irpfValorActual = obtenerNumeroNomina(id, 'irpf_valor');
        const ssEmpresa = obtenerNumeroNomina(id, 'aportacion_ss_empresa');
        const irpfValor = irpfValorActual > 0 ? irpfValorActual : salario * irpfPorcentaje / 100;
        const totalDeducir = ssTrabajador + irpfValor;

        if (irpfValorActual <= 0 && irpfPorcentaje > 0) {
            ponerNumeroNomina(id, 'irpf_valor', irpfValor);
        }
        ponerNumeroNomina(id, 'total_deducir', totalDeducir);
        ponerNumeroNomina(id, 'liquido_percibido', salario - totalDeducir);
        ponerNumeroNomina(id, 'total_ss', ssTrabajador + ssEmpresa);
        ponerNumeroNomina(id, 'total_coste_empresa', salario + ssEmpresa);
    }

    function datosNominaUsuario(id) {
        const datos = {
            id: id,
            id_usuario: $('#id_usuario').val()
        };

        $('.nomina-campo-' + id).each(function () {
            datos[$(this).data('campo')] = $(this).val();
        });

        return datos;
    }

    function guardarNominaUsuario(id) {
        calcularNominaUsuario(id);

        $.ajax({
            url: 'usuarios/acciones/editar_nomina.php',
            method: 'POST',
            dataType: 'json',
            data: datosNominaUsuario(id),
            success: function (response) {
                Swal.fire({
                    title: response.message || (response.success ? 'Liquidacion guardada.' : 'Error al guardar la liquidacion.'),
                    icon: response.success ? 'success' : 'error',
                    confirmButtonText: 'Ok!'
                });
                if (response.success) {
                    listarNominasUsuario();
                }
            }
        });
    }

    function borrarNominaUsuario(id) {
        Swal.fire({
            title: 'Esta seguro de que desea borrar la liquidacion?',
            showCancelButton: true,
            cancelButtonText: 'No',
            confirmButtonText: 'Si',
            icon: 'warning'
        }).then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            $.ajax({
                url: 'usuarios/acciones/borrar_nomina.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    id: id,
                    id_usuario: $('#id_usuario').val()
                },
                success: function (response) {
                    Swal.fire({
                        title: response.message || (response.success ? 'Liquidacion borrada.' : 'Error al borrar la liquidacion.'),
                        icon: response.success ? 'success' : 'error',
                        confirmButtonText: 'Ok!'
                    });
                    if (response.success) {
                        listarNominasUsuario();
                    }
                }
            });
        });
    }

    function refrescarDirectoriosUsuario(url) {
        listarDirectoriosUsuario(url);
        setTimeout(function () {
            listarDirectoriosUsuario(url);
        }, 300);
    }

    function crearDirectorioUsuario() {
        $.ajax({
            url: 'usuarios/acciones/crear_directorio.php',
            method: 'POST',
            data: {
                nuevo_directorio: $('#nuevo_directorio_usuario').val(),
                id_usuario: $('#id_usuario').val(),
                url: $('#ruta_actual_usuarios').val()
            },
            success: function (response) {
                var resp = JSON.parse(response);
                var urlActual = $('#ruta_actual_usuarios').val() || '';
                Swal.fire({
                    title: resp.message,
                    icon: resp.success ? 'success' : 'error',
                    confirmButtonText: 'Ok!'
                });
                refrescarDirectoriosUsuario(resp.url !== undefined ? resp.url : urlActual);
                if (resp.success) {
                    $('#nuevo_directorio_usuario').val('');
                }
            }
        });
    }

    function crearArchivoUsuario() {
        var archivo = $('#nuevo_archivo_usuario')[0].files[0];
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
        formData.append('id_usuario', $('#id_usuario').val());
        formData.append('url', $('#ruta_actual_usuarios').val());

        $.ajax({
            url: 'usuarios/acciones/crear_archivo.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                var resp = JSON.parse(response);
                var urlActual = $('#ruta_actual_usuarios').val() || '';
                Swal.fire({
                    title: resp.message,
                    icon: resp.success ? 'success' : 'error',
                    confirmButtonText: 'Ok!'
                });
                refrescarDirectoriosUsuario(resp.url !== undefined ? resp.url : urlActual);
                if (resp.success) {
                    $('#nuevo_archivo_usuario').val('');
                }
            }
        });
    }

    function borrarArchivoUsuario(url) {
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
                    url: 'usuarios/acciones/borrar_archivo.php',
                    method: 'POST',
                    data: {
                        id_usuario: $('#id_usuario').val(),
                        url: url
                    },
                    success: function (response) {
                        var resp = JSON.parse(response);
                        var urlActual = $('#ruta_actual_usuarios').val() || '';
                        Swal.fire({
                            title: resp.message,
                            icon: resp.success ? 'success' : 'error',
                            confirmButtonText: 'Ok!'
                        });
                        refrescarDirectoriosUsuario(resp.url !== undefined ? resp.url : urlActual);
                    }
                });
            }
        });
    }

    function descargarArchivoUsuario(url) {
        var link = document.createElement('a');
        link.href = 'usuarios/documentacion/' + $('#id_usuario').val() + '/' + url;
        link.download = url.split('/').pop();
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
</script>
