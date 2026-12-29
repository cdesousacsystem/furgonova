<?php
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/horarios_citas.php";

mysqli_set_charset($conex, "utf8");
asegurarTablaUsuariosHorariosRangos($conex);

$usuarios = array();
$resultadoUsuarios = $conex->query("SELECT id_usuario, nombre FROM usuarios WHERE activo = 's' ORDER BY nombre ASC");
if ($resultadoUsuarios) {
    while ($row = $resultadoUsuarios->fetch_assoc()) {
        $usuarios[] = $row;
    }
}

$horarios = array();
$resultadoHorarios = $conex->query("SELECT id, nombre FROM horarios ORDER BY nombre ASC");
if ($resultadoHorarios) {
    while ($row = $resultadoHorarios->fetch_assoc()) {
        $horarios[] = $row;
    }
}
?>
<div class="container-fluid py-3">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Horarios por profesional</h5>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn_limpiar_rango">
                <i class="fa-solid fa-rotate-left"></i> Limpiar
            </button>
        </div>
        <div class="card-body">
            <form id="form_horario_profesional" class="row g-3">
                <input type="hidden" id="id_rango" name="id" value="">
                <div class="col-md-4">
                    <label for="id_usuario_rango" class="form-label">Profesional</label>
                    <select class="form-select" id="id_usuario_rango" name="id_usuario">
                        <option value="">Seleccione un profesional</option>
                        <?php foreach ($usuarios as $usuario): ?>
                            <option value="<?php echo (int) $usuario['id_usuario']; ?>"><?php echo htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="id_horario_rango" class="form-label">Horario</label>
                    <select class="form-select" id="id_horario_rango" name="id_horario">
                        <option value="">Seleccione un horario</option>
                        <?php foreach ($horarios as $horario): ?>
                            <option value="<?php echo (int) $horario['id']; ?>"><?php echo htmlspecialchars($horario['nombre'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="fecha_inicio_rango" class="form-label">Fecha inicio</label>
                    <input type="date" class="form-control" id="fecha_inicio_rango" name="fecha_inicio">
                </div>
                <div class="col-md-2">
                    <label for="fecha_fin_rango" class="form-label">Fecha fin</label>
                    <input type="date" class="form-control" id="fecha_fin_rango" name="fecha_fin">
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100" id="btn_guardar_rango">
                        <i class="fa-solid fa-floppy-disk"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mt-3">
        <div class="card-header">
            <h6 class="mb-0">Rangos configurados</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-sm align-middle mb-0" id="tabla_horarios_profesionales">
                    <thead>
                    <tr>
                        <th>Horario</th>
                        <th>Fecha inicio</th>
                        <th>Fecha fin</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td colspan="4" class="text-muted text-center">Seleccione un profesional.</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
$(function () {
    const $usuario = $('#id_usuario_rango');
    const $horario = $('#id_horario_rango');
    const $tabla = $('#tabla_horarios_profesionales tbody');

    $usuario.select2({ theme: 'bootstrap-5', width: '100%' });
    $horario.select2({ theme: 'bootstrap-5', width: '100%' });

    $usuario.on('change', function () {
        limpiarFormularioRango(false);
        cargarRangos();
    });

    $('#btn_limpiar_rango').on('click', function () {
        limpiarFormularioRango(true);
    });

    $('#form_horario_profesional').on('submit', function (event) {
        event.preventDefault();
        guardarRango();
    });

    function aviso(icon, title, text) {
        Swal.fire({ icon: icon, title: title, text: text });
    }

    function cargarRangos() {
        const idUsuario = $usuario.val();
        if (!idUsuario) {
            $tabla.html('<tr><td colspan="4" class="text-muted text-center">Seleccione un profesional.</td></tr>');
            return;
        }

        $tabla.html('<tr><td colspan="4" class="text-muted text-center">Cargando...</td></tr>');
        $.getJSON('horarios_profesionales/acciones/listar_rangos.php', { id_usuario: idUsuario })
            .done(function (resp) {
                if (!resp.success) {
                    aviso('warning', 'Aviso', resp.message || 'No se han podido cargar los rangos.');
                    $tabla.html('<tr><td colspan="4" class="text-muted text-center">Sin datos.</td></tr>');
                    return;
                }

                if (!resp.data.length) {
                    $tabla.html('<tr><td colspan="4" class="text-muted text-center">No hay rangos configurados.</td></tr>');
                    return;
                }

                const filas = resp.data.map(function (rango) {
                    return `<tr>
                        <td>${escapeHtml(rango.horario)}</td>
                        <td>${escapeHtml(rango.fecha_inicio)}</td>
                        <td>${escapeHtml(rango.fecha_fin)}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-warning btn-sm me-1" data-editar="${encodeURIComponent(JSON.stringify(rango))}">
                                <i class="fa-solid fa-pen-to-square"></i> Editar
                            </button>
                            <button type="button" class="btn btn-danger btn-sm" data-borrar="${rango.id}">
                                <i class="fa-solid fa-trash-can"></i> Eliminar
                            </button>
                        </td>
                    </tr>`;
                }).join('');
                $tabla.html(filas);
            })
            .fail(function () {
                aviso('error', 'Error', 'No se han podido cargar los rangos.');
            });
    }

    $tabla.on('click', '[data-editar]', function () {
        const rango = JSON.parse(decodeURIComponent($(this).attr('data-editar')));
        $('#id_rango').val(rango.id);
        $horario.val(rango.id_horario).trigger('change');
        $('#fecha_inicio_rango').val(rango.fecha_inicio);
        $('#fecha_fin_rango').val(rango.fecha_fin);
        $('#btn_guardar_rango').html('<i class="fa-solid fa-floppy-disk"></i>');
    });

    $tabla.on('click', '[data-borrar]', function () {
        const id = $(this).data('borrar');
        Swal.fire({
            icon: 'warning',
            title: 'Eliminar rango',
            text: 'Esta accion desactivara el rango seleccionado.',
            showCancelButton: true,
            confirmButtonText: 'Eliminar',
            cancelButtonText: 'Cancelar'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post('horarios_profesionales/acciones/borrar_rango.php', { id: id }, null, 'json')
                .done(function (resp) {
                    aviso(resp.success ? 'success' : 'warning', resp.success ? 'Correcto' : 'Aviso', resp.message || '');
                    if (resp.success) {
                        limpiarFormularioRango(false);
                        cargarRangos();
                    }
                })
                .fail(function () {
                    aviso('error', 'Error', 'No se ha podido eliminar el rango.');
                });
        });
    });

    function guardarRango() {
        $.post('horarios_profesionales/acciones/guardar_rango.php', $('#form_horario_profesional').serialize(), null, 'json')
            .done(function (resp) {
                aviso(resp.success ? 'success' : 'warning', resp.success ? 'Correcto' : 'Aviso', resp.message || '');
                if (resp.success) {
                    limpiarFormularioRango(false);
                    cargarRangos();
                }
            })
            .fail(function () {
                aviso('error', 'Error', 'No se ha podido guardar el rango.');
            });
    }

    function limpiarFormularioRango(limpiarUsuario) {
        $('#id_rango').val('');
        $horario.val('').trigger('change');
        $('#fecha_inicio_rango').val('');
        $('#fecha_fin_rango').val('');
        if (limpiarUsuario) {
            $usuario.val('').trigger('change');
        }
        $('#btn_guardar_rango').html('<i class="fa-solid fa-floppy-disk"></i>');
    }

    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }
});
</script>
