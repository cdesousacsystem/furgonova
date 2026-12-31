<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de Tareas</h5>
            <div style="display: flex; align-items: center; gap: 8px;">
                <div id="btn_visibilidad" class="mb-0"></div>
                <button class="btn btn-primary"
                        onclick="reorganizarTabla()"><i 
                        class="fa-solid fa-rotate-left" title="Reiniciar Preferencias de la tabla"></i>
                </button>
                <?php if (comprobarPermiso('crear_tarea')):?>
                    <button class="btn btn-success" onclick="sessionStorage.setItem('nueva_tarea', true);modalNuevoTarea(false)"><i class="fa-solid fa-plus"></i>&nbsp;Nueva tarea
                    </button>
                <?php endif;?>
            </div>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <div class="row">
            <div class="col-md-1 ">
                <label for="select-estado" class="form-label">Estado:</label>
                <select class="form-select" id="select-estado" data-placeholder="Busque un estado" onchange="refrescarTabla();">
                    <option value="abierto" selected>Abierto</option>
                    <option value="cerrado">Cerrado</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
            <div class="col-md-2">
                <label for="select-responsable" class="form-label">Responsable:</label>
                <select class="form-select" id="select-responsable" data-placeholder="Busque un responsable" onchange="refrescarTabla();">
                </select>
            </div>
        </div>
        <table id="tabla_tareas" class="table table-striped">
        </table>
    </div>
</div>
<!-- Modal Crear Tarea-->
<div class="modal" id="modal_nuevo_tareas" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de tareas nuevas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_tareas">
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
<!-- Modal Editar Tarea-->
<div class="modal" id="modal_editar_tareas" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar tareas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="window.close();"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_tareas">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="window.close();"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                        <?php if (comprobarPermiso('editar_tarea')): ?>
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
    let table = $('#tabla_tareas');
    let ventanasAbiertas = [];

    //METODOS GENERALES
	    $(document).ready(function () {
	        iniciarTabla();
	        cargarResponsables();

        const ultimoIdTarea = sessionStorage.getItem('id_tarea');
        const nuevaTarea = sessionStorage.getItem('nueva_tarea');
        // Desde el calendario de tareas: el día pulsado.
        const fechaNuevaTarea = sessionStorage.getItem('nueva_tarea_fecha');
        sessionStorage.removeItem('nueva_tarea_fecha');
        if(ultimoIdTarea) {
            modalEditarTarea(ultimoIdTarea,true);
            sessionStorage.removeItem('id_tarea');
        }
        if(nuevaTarea) {
            modalNuevoTarea(true, fechaNuevaTarea);
            sessionStorage.removeItem('nueva_tarea');
        }
        sessionStorage.removeItem('id_tarea');
        sessionStorage.removeItem('nueva_tarea');

         obtenerPreferenciasColumnas(table.DataTable());

        table.on('column-reorder.dt column-visibility.dt', function () {
            //esperamos un segundo para guardar las preferencias
                guardarPreferenciasColumnas(table.DataTable());
        });
    });

    function iniciarTabla() {
        function formatearFecha(data, type) {
            if (!data) return '';
            if (type !== 'display' && type !== 'filter') return data;

            const partes = String(data).split(/[T ]/)[0].split('-');
            if (partes.length === 3 && partes[0].length === 4) {
                return partes[2].padStart(2, '0') + '/' +
                    partes[1].padStart(2, '0') + '/' + partes[0];
            }
            return data;
        }

        <?php if (comprobarPermiso('borrar_tarea')):?>
            display = "";
        <?php else:?>
            display = "style=display:none";
            <?php endif;?>
        table.DataTable({
            "ajax": {
                "url": "tareas/acciones/listar_tareas.php",
                "type": "POST",
                "processing": true,
                "serverSide": true,
                "data": function (d) {
                    d.estado = $('#select-estado').val(); // Enviamos el estado seleccionado al servidor
                    d.IdResponsable = $('#select-responsable').val(); // Enviamos el responsable seleccionado al servidor
                },
            },
            "colReorder": true, // Permitir reordenar columnas
            "columns": [
                {"data": "tarea", title : "Nombre"},
                {"data": "fecha_creacion", title : "Fecha Creación", "render": formatearFecha},
                {"data": "creada_por_nombre", title : "Creada Por"},
                {"data": "fecha_hora_ini" , title : "Fecha Inicio", "render": formatearFecha},
                {"data": "fecha_hora_fin" , title : "Fecha Fin", "render": formatearFecha},
                {"data": "obs" , title : "Descripción"},
                {"data": "responsable", title : "Responsable"},
                {
                    "data": "telefono" , title : "Teléfono",
                    "render": function (data, type, row, meta) {
                        let telefono = data || '';
                        let whatsappIcon = '<img src="img/whatsapp.jpg" width="20px">';
                        if (telefono) {
                            // Enlace WhatsApp con el número de teléfono
                            let whatsappLink = '<a title="WhatsApp" href="#" onclick="window.open(`citas/body_elegir_plantilla_whatsapp.php?telefono=' + telefono.replace(/\D/g, '') + '`, \'_blank\', \'width=650,height=100\'); return false;">' + whatsappIcon + '</a>';
                            return '<span style="white-space:nowrap;">' + telefono + ' ' + whatsappLink + '</span>';
                        } else {
                            return '';
                        }
                    }
                },
                {"data": "estado" , title : "Estado"},
                {
                    "data": "id_tarea", title : "Acciones",
                    "render": function (data, type, row, meta) {
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarTarea('${data}',false)"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <button class="btn btn-danger" ${display} onclick="borrarTarea('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
                },
                url: 'https://cdn.datatables.net/plug-ins/2.3.5/i18n/es-ES.json'
            },
            dom: "<'row'<'col-sm-12 col-md-10 mt-1'l><'col-sm-12 col-md-2 text-end'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7 text-end mt-2'p>>" ,
            buttons: ['colvis'], // Botón para elegir columnas
            drawCallback: function () {
                notificacionTarea();
            },
            initComplete: function () {
                // Mover el contenedor de los botones al div personalizado
                table.DataTable().buttons().container().appendTo('#btn_visibilidad');
            }
        });
        $('#tabla_tareas tbody').on('click', 'tr', function () {

            $(this).addClass('table-primary').siblings().removeClass('table-primary');

        });

        //doble click para editar aviso
        $('#tabla_tareas tbody').on('dblclick', 'tr', function () {
            const data = table.DataTable().row(this).data(); // Obtener los datos de la fila seleccionada
            id_tarea = data.id_tarea;
            modalEditarTarea(id_tarea,false);
        });
    }

    function refrescarTabla() {
        var currentPage = table.DataTable().page();
        table.DataTable().ajax.reload(null, false); // false = mantener la paginación
        table.DataTable().page(currentPage).draw('page');
        // notificacionTarea();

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

        if (validado) {
            if (nuevo) {
                guardarTarea();
            } else {
                editarTarea();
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
    function modalNuevoTarea(ventana, fecha) {
        var modal = $('#modal_nuevo_tareas');

        $.ajax({
            url: 'tareas/body_crear_tareas.php',
            method: 'POST',
            success: function (response) {
                var resp = JSON.parse(response);
                if (ventana) {
                    
                    $('#body_modal_nuevo_tareas').html(resp.htmlContent);
                    if (fecha) {
                        $('#fecha_ini, #fecha_fin').val(fecha);
                    }
                    // Mostrar el modal
                    modal.modal('show');
                }else{
                    //abrimos una ventana nueva
                    window.open('inicio.php?page=tareas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
                    //borramos el sessionStorage
                    sessionStorage.removeItem('nueva_tarea');
                }

            }
        });
    }

    function guardarTarea() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_tareas');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'tareas/acciones/crear_tareas.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId; // Aquí tienes el $ultimoId desde PHP

                    Swal.fire({
                        title: '¡Tarea creada correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });

                    $('#modal_nuevo_tareas').modal('hide');

                    modalEditarTarea(ultimoId,true);

                    setTimeout(function () {
                        Swal.close();
                        refrescarTabla();
                        if (typeof window.opener !== "undefined" && window.opener !== null) {
                        window.opener.refrescarTabla();
                    }
                    }, 1500);
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                }
            }
        });

    }

    //EDITAR FAMILIAS
    function modalEditarTarea(id,ventana) {
         // Buscar si ya hay una ventana abierta con la cita
        let ventanaExistente = null;
        ventanasAbiertas = ventanasAbiertas.filter(v => v && !v.closed);
        for (let v of ventanasAbiertas) {
            try {
                if (v.document.getElementById("id_tarea") && v.document.getElementById("id_tarea").value == id) {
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
        var modal = $('#modal_editar_tareas');
        if(ventana){

            $.ajax({
                url: 'tareas/body_editar_tareas.php',
                method: 'POST',
                data: {
                    "id_tarea": id,
                },
                success: function (response) {
                    var resp = JSON.parse(response);
                    //SI TIENE CIRCULO ROJO, LO QUITAMOS
                    $('button[onclick="modalEditarTarea(\'' + id + '\',false)"]').html('<i class="fa-solid fa-pen-to-square"></i> Editar');
                    if (typeof window.actualizarPuntoTareasTopbar === 'function') {
                        window.actualizarPuntoTareasTopbar();
                    }
                        $('#body_modal_editar_tareas').html(resp.htmlContent);
                        // Mostrar el modal
                        modal.modal('show');   
                    // Función para calcular el próximo ID basado en las filas existentes
                    function getNextId() {
                        const rows = document.querySelectorAll('#div_descripcion tr');
                        let maxId = 0;
                        
                        rows.forEach(row => {
                            const idMatch = row.id.match(/row(\d+)/);
                            if (idMatch) {
                                const currentId = parseInt(idMatch[1]);
                                if (currentId > maxId) {
                                    maxId = currentId;
                                }
                            }
                        });

                        return maxId + 1;
                    }

                    // Función para añadir una nueva fila
                    document.getElementById('addDescripcionButton').addEventListener('click', function() {
                        const descripcionTextarea = document.getElementById('descripcion');
                        const descripcionText = descripcionTextarea.value.trim();
                        
                        if (descripcionText) {
                            const tbody = document.getElementById('div_descripcion');
                            const nextId = getNextId(); // Obtener el próximo ID dinámicamente
                            
                            // Obtener fecha y hora actuales
                            const now = new Date();
                            const fechaHora = now.toLocaleString('es-ES', {
                                year: 'numeric',
                                month: '2-digit', 
                                day: '2-digit',
                                hour: '2-digit',
                                minute: '2-digit'
                            });
                            
                            // Crear nueva fila
                            const row = document.createElement('tr');
                            row.id = 'row' + nextId;
                            
                            row.innerHTML = `<td>
                                                <small class="text-muted">${fechaHora}</small><br>
                                                <textarea class="form-control me-2" rows="1" id="descripcion${nextId}" name="descripcion[new_${nextId}]">${descripcionText}</textarea>
                                            </td>
                                            <td>
                                                <button class="btn btn-danger" type="button" onclick="removeDescripcion('row${nextId}')"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                            </td>`;
                            
                            tbody.appendChild(row);
                            
                            // Limpiar textarea
                            descripcionTextarea.value = '';
                        }
                    });

                    // Función para eliminar una fila
                    window.removeDescripcion = function(rowId, idDet) {
                        $.ajax({
                            url: 'tareas/acciones/borrar_det_tareas.php',
                            method: 'POST',
                            data: {
                                "idDet": idDet
                            },
                            success: function (resp) {
                                resp = JSON.parse(resp);
                                if (resp.success) {
                                    Swal.fire({
                                        title: resp.message,
                                        icon: 'success',
                                        confirmButtonText: 'Ok!'
                                    });
                                    const row = document.getElementById(rowId);
                                    if (row) {
                                        row.parentNode.removeChild(row);
                                    }
                                } else {
                                    Swal.fire({
                                        title: resp.message,
                                        icon: 'error',
                                        confirmButtonText: 'Ok!'
                                    });
                                }
                            }
                        });
                    
                    };
                }
            });
        }else{
            sessionStorage.setItem('id_tarea', id);
            //abrimos una ventana nueva
            let nuevaVentana = window.open('inicio.php?page=tareas/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800');
            if (nuevaVentana) {
                ventanasAbiertas.push(nuevaVentana);
            }
            //borramos el sessionStorage
            sessionStorage.removeItem('id_tarea');
        }
    }

    function editarTarea() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_tareas');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'tareas/acciones/editar_tareas.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);
                if (response.success) {  
                    Swal.fire({
                        title: '¡Datos de la tarea actualizados correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                }else{
                    Swal.fire({
                        title: 'Error',
                        text: response.error,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                }

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
                //actualizamos cualquier ventana del navegador que tenga la pagina aviso listado abierta.
                    if (typeof window.opener !== "undefined" && window.opener !== null) {
                        window.opener.refrescarTabla();
                    }
            }
        });
    }

    //BORRAR FAMILIAS
    function borrarTarea(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar la tarea?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'tareas/acciones/borrar_tareas.php',
                    method: 'POST',
                    data: {
                        "id_tarea": id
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
    function notificacionTarea() {
        //le ponemos retraso de 2 segundos para que de tiempo a que se cargue la tabla
        setTimeout(function() {
            // Asegurarse de que la tabla esté inicializada y tenga datos
            var dataTable = table.DataTable();
            var allData = dataTable.rows().data();

            if (allData.length === 0) {
                return; // No hay filas, salir
            }

            for (var i = 0; i < allData.length; i++) {
                var rowData = allData[i];
                let id_tarea = rowData.id_tarea; // Usar let para capturar el valor correcto en cada iteración
                if (id_tarea) {
                    // Llamar a la función de notificación para cada id_tarea
                    $.ajax({
                        url: 'tareas/acciones/notificacion_tarea.php',
                        method: 'POST',
                        data: {
                            "id_tarea": id_tarea
                        },
                        success: function (resp) {
                            var data = JSON.parse(resp);
                            if (data.success) {
                                // Colocamos un círculo verde más vistoso en el botón de editar, sin aumentar el tamaño del botón
                                $('button[onclick="modalEditarTarea(\'' + id_tarea + '\',false)"]').html(
                                    '<i class="fa-solid fa-pen-to-square"></i> Editar ' +
                                    '<span style="vertical-align:middle; display:inline-block; margin-left:4px;">' +
                                    '<span style="display:inline-block; width:15px; height:15px; background:#ff2d2d; border-radius:50%; box-shadow:0 0 4px #1eff00ff; border:2px solid #fff;"></span>' +
                                    '</span>'
                                );
                            } else {
                                
                            }
                        }
                    });
                }
            }
        }, 2000);
    }
    function cargarResponsables() {
        $.ajax({
            url: 'usuarios/acciones/listar_usuarios.php',
            method: 'POST',
            success: function (response) {
                var resp = JSON.parse(response);
                var select = $('#select-responsable');
                select.empty(); // Limpiar opciones existentes
                select.append('<option value="" selected>Todos</option>'); // Opción por defecto
                resp.data.forEach(function(responsable) {
                    
                    select.append('<option value="' + responsable.id_usuario + '">' + responsable.nombre + '</option>');
                });
            }
        });
    }
        //FUNCIONES PARA REORGANIZAR TABLAS
    function obtenerPreferenciasColumnas(table) {
        $.ajax({
            url: 'preferencias_tablas/obtener_preferencias_columnas.php',
            data: {
                tabla: 'tareas'
            },
            method: 'GET',
            async: false, //esto hace que la funcion espere a que termine la peticion antes de continuar
            dataType: 'json',
            success: function (response) {
                if (response.success) {
                    const orden = JSON.parse(response.orden);
                    const visibilidad = JSON.parse(response.visibilidad);

                    // Aplicar el orden de columnas
                    table.colReorder.order(orden,true);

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
                tabla: 'tareas'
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
                tabla: 'tareas'
            },
            method: 'POST',
            success: function (response) {
                const res = JSON.parse(response);
                if (res.success){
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
</script>
