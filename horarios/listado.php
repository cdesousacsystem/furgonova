<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between">
            <h5 class="card-title">Listado de horarios</h5>
            <?php if (comprobarPermiso('crear_horario')): ?>
                <button class="btn btn-success" onclick="modalNuevoHorario()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo
                    horario
                </button>
            <?php endif; ?>
        </div>
        <h6 class="card-subtitle mb-2 text-body-secondary">Filtros</h6>
        <table id="tabla_horarios" class="table table-striped">
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Horas totales</th>
                <th>Horas lunes</th>
                <th>Horas martes</th>
                <th>Horas miércoles</th>
                <th>Horas jueves</th>
                <th>Horas viernes</th>
                <th>Horas sábado</th>
                <th>Horas domingo</th>
                <th>Acciones</th>
            </tr>
            </thead>
        </table>
    </div>
</div>
<!-- Modal Crear Horario-->
<div class="modal" id="modal_nuevo_horario" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Gestión de horarios nuevos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_nuevo_horario">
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
<!-- Modal Editar Horario-->
<div class="modal" id="modal_editar_horario" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar horario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="body_modal_editar_horario">
            </div>
            <div class="modal-footer">
                <div class="w-100" style="display: flex; justify-content: space-between">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i
                                class="fa-solid fa-xmark"></i>&nbsp;Cancelar
                    </button>
                    <?php if (comprobarPermiso('editar_horario')): ?>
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
    let table = $('#tabla_horarios');
    let initialStartMinute = 0,
        initialEndMinute = 1440,
        step = 5;
    // Mapeo de las letras a los nombres completos de los días
    const diasMap = {
        'L': 'lunes',
        'M': 'martes',
        'X': 'miercoles',
        'J': 'jueves',
        'V': 'viernes',
        'S': 'sabado',
        'D': 'domingo'
    };

    //METODOS GENERALES
    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        table.DataTable({
            "ajax": "horarios/acciones/listar_horarios.php",
            "columns": [
                {"data": "nombre"},
                {"data": "horas_totales"},
                {"data": "horas_lunes"},
                {"data": "horas_martes"},
                {"data": "horas_miercoles"},
                {"data": "horas_jueves"},
                {"data": "horas_viernes"},
                {"data": "horas_sabado"},
                {"data": "horas_domingo"},
                {
                    "data": "id",
                    "render": function (data, type, row, meta) {
                        let disabled = "";
                        if (data === '1') {
                            disabled = "disabled";
                        }
                        return `<div style="display: flex; justify-content: left; gap: 5px;">
                                    <button class="btn btn-warning" onclick="modalEditarHorario('${data}')"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                    <?php if (comprobarPermiso('borrar_horario')): ?>
                                    <button class="btn btn-danger ${disabled}" onclick="borrarHorario('${data}')"><i class="fa-solid fa-trash-can"></i> Borrar</button>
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
    }

    function refrescarTabla() {
        table.DataTable().ajax.reload();
    }

    function comprobarDatos(e, nuevo) {
        e.preventDefault();

        var editar = "";
        var tipoHorario = "_crear";

        if (!nuevo) {
            editar = "_e";
            tipoHorario = "_editar";
        }

        var validado = true;

        if ($('#nombre' + editar).val() === '') {
            validado = false;
        }

        var dias = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

        var validacionHorario = true;

        for (i = 0; i < dias.length; i++) {
            var array_turnos = $('#contenedor_turnos_' + dias[i] + tipoHorario).find('input[type=text]');

            if (array_turnos.length > 2) {

                var hora_fin_primero = array_turnos[1].value;
                var hora_inicio_segundo = array_turnos[2].value;

                if (hora_fin_primero != null && hora_inicio_segundo != null) {
                    //Convertir a minutos
                    var minutos_fin_primero = (parseInt(hora_fin_primero.split(':')[0]) * 60) + parseInt(hora_fin_primero.split(':')[1]);
                    var minutos_inicio_segundo = (parseInt(hora_inicio_segundo.split(':')[0]) * 60) + parseInt(hora_inicio_segundo.split(':')[1]);

                    if (minutos_fin_primero >= minutos_inicio_segundo) {
                        validacionHorario = false;
                    }
                }
            }
        }

        if (validado) {
            if (validacionHorario) {
                if (nuevo) {
                    guardarHorario();
                } else {
                    editarHorario();
                }
            } else {
                Swal.fire({
                    title: 'El segundo turno no puede empezar antes del fin del primero en un mismo dia.',
                    icon: 'error',
                    confirmButtonText: 'Cerrar'
                });
            }
        } else {
            Swal.fire({
                title: 'Rellene los campos obligatorios.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
        }
    }

    //METODOS PARA LOS HORARIOS
    function toggleDay(day, nuevo) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        let id = day + editar;

        const button = document.getElementById(`btn_${id}`);
        const dayDiv = document.getElementById(id);

        if (dayDiv.style.display === "none") {
            dayDiv.style.removeProperty("display");
            button.classList.remove('btn-outline-primary');
            button.classList.add('btn-primary');
        } else {
            dayDiv.style.display = "none";
            button.classList.remove('btn-primary');
            button.classList.add('btn-outline-primary');
        }
    }

    function asignarTurno() {
        let formulario = document.getElementById('form_crear_horario');
        const inicioManana = document.getElementById("inicio_manana").value;
        const finManana = document.getElementById("fin_manana").value;
        const inicioTarde = document.getElementById("inicio_tarde").value;
        const finTarde = document.getElementById("fin_tarde").value;
        let soloManana = false;

        // Validación del turno de mañana
        if (!inicioManana || !finManana) {
            Swal.fire({
                title: 'El turno de la mañana no puede estar vacío.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        if (!inicioTarde || !finTarde) {
            soloManana = true;
        }

        // Seleccionar solo los días actualmente marcados
        const diasSeleccionados = formulario.querySelectorAll('.btn-group .btn-primary');

        diasSeleccionados.forEach(btn => {
            const letraDia = btn.innerText.trim(); // Obtengo la letra (ej. L, M, X)
            const dia = diasMap[letraDia]; // Mapeo a lunes, martes, etc.
            const contenedor = document.getElementById(`contenedor_turnos_${dia}_crear`);
            let idDia = "contenedor_turnos_" + dia + "_crear";

            // Contar cuántos inputs de tiempo hay en el contenedor
            const totalInputs = contenedor.querySelectorAll('input[type="time"]').length;

            if ((!soloManana && totalInputs < 4) || (soloManana && totalInputs < 2)) {
                // Crear inputs de los turnos
                let turnoHTML = `
                    <div class="row mb-2">
                        <div class="col-md-5">
                            <label class="form-label">Primer turno:</label>
                            <div style="display: flex; gap: 5px">
                                <input type="time" class="form-control" name="turno[${dia}_1][inicio]" value="${inicioManana}" onchange="recalcularHoras('${dia}', '${idDia}')">
                                <input type="time" class="form-control"  name="turno[${dia}_1][fin]" value="${finManana}" onchange="recalcularHoras('${dia}', '${idDia}')">
                            </div>
                        </div>
                        ${inicioTarde && finTarde ? `<div class="col-md-5">
                            <label class="form-label">Segundo turno:</label>
                            <div style="display: flex; gap: 5px">
                                <input type="time" class="form-control" name="turno[${dia}_2][inicio]" value="${inicioTarde}" onchange="recalcularHoras('${dia}', '${idDia}')">
                                <input type="time" class="form-control" name="turno[${dia}_2][fin]" value="${finTarde}" onchange="recalcularHoras('${dia}', '${idDia}')">
                            </div>
                        </div>` : ''}
	                        <?php if (comprobarPermiso('borrar_horario')): ?>
	                        <div class="col-md-2 text-right" style="margin-top: 2.0rem !important;">
	                            <button type="button" class="btn btn-danger" onclick="borrarTurno(this, '${dia}', true)">
	                                <i class="fa fa-trash"></i>
	                            </button>
	                        </div>
	                        <?php endif; ?>
                    </div>
                `;

                contenedor.insertAdjacentHTML('beforeend', turnoHTML);
                recalcularHoras(dia, idDia);

                // Desmarcar el botón después de procesarlo
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            }
        });

        // Limpiar inputs después de asignar
        document.getElementById("inicio_manana").value = '';
        document.getElementById("fin_manana").value = '';
        document.getElementById("inicio_tarde").value = '';
        document.getElementById("fin_tarde").value = '';
    }

    function desmarcarBotonesSeleccionados() {
        const botonesSeleccionados = document.querySelectorAll('.btn-group .btn-primary');
        botonesSeleccionados.forEach(btn => {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-outline-primary');
        });
    }

    function recalcularHoras(dia, idDia) {
        let element = document.getElementById(idDia),
            totalHoras = 0;
        const inputs = element.querySelectorAll('input[type="time"]');

        if (inputs.length > 0) {
            totalHoras = calcularDiferencia(inputs[0].value, inputs[1].value);

            if (inputs.length > 2) {
                totalHoras += calcularDiferencia(inputs[2].value, inputs[3].value);
            }
            document.getElementById(`horas_${dia}`).value = totalHoras;
            sumarHorasTotales(true);
        }
    }

    function recalcularHorasEditar(dia, idDia) {
        console.log(idDia);
        let element = document.getElementById(idDia),
        totalHoras = 0;
        const inputs = element.querySelectorAll('input[type="time"]');

        if (inputs.length > 0) {
            totalHoras = calcularDiferencia(inputs[0].value, inputs[1].value);

            if (inputs.length > 2) {
                totalHoras += calcularDiferencia(inputs[2].value, inputs[3].value);
            }
            document.getElementById(`horas_${dia}_e`).value = totalHoras;
            sumarHorasTotales(false);
        }
    }

    function calcularDiferencia(inicio, fin) {
        const [horaInicio, minutoInicio] = inicio.split(":").map(Number);
        const [horaFin, minutoFin] = fin.split(":").map(Number);

        const inicioMinutos = horaInicio * 60 + minutoInicio;
        const finMinutos = horaFin * 60 + minutoFin;

        return (finMinutos - inicioMinutos) / 60;
    }

    function borrarTurno(button, dia, nuevo) {
        let idParent = '';

        if (nuevo) {
            document.getElementById(`horas_${dia}`).value = 0;
        } else {
            // Obtener los inputs de tiempo en el contenedor del botón
            const inputs = button.parentElement.querySelectorAll('input[type="time"]');
            idParent = button.parentElement.parentElement.parentElement.id;

            if (inputs.length === 2) {
                const horaInicio = inputs[0].value;
                const horaFin = inputs[1].value;

                // Verificar que ambos valores estén presentes
                if (horaInicio && horaFin) {
                    // Convertir las horas a minutos para calcular la diferencia
                    const [inicioHoras, inicioMinutos] = horaInicio.split(':').map(Number);
                    const [finHoras, finMinutos] = horaFin.split(':').map(Number);

                    const minutosInicio = inicioHoras * 60 + inicioMinutos;
                    const minutosFin = finHoras * 60 + finMinutos;

                    // Calcular la diferencia en horas (puede ser negativa si fin < inicio)
                    let diferenciaHoras = (minutosFin - minutosInicio) / 60;

                    // Si la diferencia es negativa, ajustarla a cero (asumimos que es un turno inválido)
                    if (diferenciaHoras < 0) {
                        diferenciaHoras = 0;
                    }

                    // Restar la diferencia al valor de `horas_${dia}`
                    const horasInput = document.getElementById(`horas_${dia}_e`);
                    if (horasInput) {
                        let horasActuales = parseFloat(horasInput.value) || 0;
                        horasInput.value = Math.max(0, horasActuales - diferenciaHoras); // Evitar valores negativos
                    }
                }
            }
        }

        // Eliminar el contenedor del turno
        button.parentElement.parentElement.remove();
        sumarHorasTotales(nuevo);
        checkMaximoTurnos(idParent);
    }

    function sumarHorasTotales(nuevo) {
        let total = 0;

        var editar = "",
            idElemento = "form_crear_horario";

        if (!nuevo) {
            editar = "_e";
            idElemento = "form_editar_horario";
        }

        let element = document.getElementById(idElemento);

        element.querySelectorAll('[id^="horas_"]').forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        document.getElementById(`total_horas${editar}`).value = total;
    }

    function checkMaximoTurnos(dia) {
        array_turnos = $('#' + dia).find('input[type=time]');

        if ((array_turnos.length / 2) >= 2) {
            $('#btn_add_' + dia).addClass('disabled');
        } else {
            $('#btn_add_' + dia).removeClass('disabled');
        }

        return (array_turnos.length / 2) < 2;
    }

    function addTurno(dia, id_dia) {
        if (checkMaximoTurnos(id_dia)) {
            let orden = 1,
            turno = "Primer turno:";

            if ($('#turno_' + dia + '_1').length > 0) {
                orden = 2;
                turno = "Segundo turno:";
            }

            name_turno = dia + '_' + orden;

            turno_nuevo =
                '<div class="col-md-6">' +
                    '<label class="form-label">' + turno + '</label>' +
                    '<div style="display: flex; gap: 5px; align-items: center;">' +
                        '<input type="time" class="form-control" name="turno[' + name_turno + '][inicio]" onchange="recalcularHorasEditar(\'' + dia + '\', \'' + id_dia + '\')">' +
                        '<input type="time" class="form-control" name="turno[' + name_turno + '][fin]" onchange="recalcularHorasEditar(\'' + dia + '\', \'' + id_dia + '\')">' +
	                        <?php if (comprobarPermiso('borrar_horario')): ?>
	                        '<button type="button" class="btn btn-danger" onclick="borrarTurno(this, \'' + dia + '\', false)">' +
	                            '<i class="fa fa-trash"></i>' +
	                        '</button>' +
	                        <?php endif; ?>
                    '</div>' +
                    '<input type="hidden" id="turno_' + name_turno + '">' +
                '</div>';

            $('#' + id_dia).append(turno_nuevo);
            checkMaximoTurnos(id_dia);
        }
    }


    //CREAR HORARIOS
    function modalNuevoHorario() {
        var modal = $('#modal_nuevo_horario');

        $.ajax({
            url: 'horarios/body_crear_horario.php',
            method: 'POST',
            success: function (resp) {
                // Cargar la respuesta HTML en el cuerpo del modal
                $('#body_modal_nuevo_horario').html(resp);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function guardarHorario() {
        // Obtener el formulario
        var form = document.getElementById('form_crear_horario');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'horarios/acciones/crear_horario.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    var ultimoId = response.ultimoId;
                }

                $('#modal_nuevo_horario').modal('hide');

                Swal.fire({
                    title: '¡Horario creado correctamente!',
                    icon: 'success',
                    confirmButtonText: 'Ok!'
                });

                modalEditarHorario(ultimoId);

                setTimeout(function () {
                    Swal.close();
                    refrescarTabla();
                }, 1500);
            }
        });
    }

    //EDITAR HORARIOS
    function modalEditarHorario(id) {
        var modal = $('#modal_editar_horario');

        $.ajax({
            url: 'horarios/body_editar_horario.php',
            method: 'POST',
            data: {
                "id_horario": id,
            },
            success: function (response) {
                $('#body_modal_editar_horario').html(response);
                // Mostrar el modal
                modal.modal('show');

                let diasSemana = ["L_e", "M_e", "X_e", "J_e", "V_e", "S_e", "D_e"];

                for (let i = 0; i < diasSemana.length; i++) {
                    checkMaximoTurnos(diasSemana[i]);
                }
            }
        });
    }

    function editarHorario() {
        // Obtener el formulario
        var form = document.getElementById('form_editar_horario');

        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'horarios/acciones/editar_horario.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                Swal.fire({
                    title: '¡Horario actualizado correctamente!',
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

    //BORRAR HORARIOS
    function borrarHorario(id) {
        Swal.fire({
            title: "¿Está seguro de que desea borrar el horario?",
            showCancelButton: true,
            cancelButtonText: "No",
            confirmButtonText: "Sí",
            icon: "warning"
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'horarios/acciones/borrar_horario.php',
                    method: 'POST',
                    data: {
                        "id_horario": id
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
