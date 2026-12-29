<?php
require_once __DIR__ . "/../../includes/horarios_citas.php";
$conexionHorariosUsuario = isset($conexion) ? $conexion : $conex;
$rangosHorarioUsuario = obtenerRangosHorarioUsuario($conexionHorariosUsuario, $idUsuario);
$horarioEfectivoHoy = obtenerHorarioCompletoUsuarioFecha($conexionHorariosUsuario, $idUsuario, date('Y-m-d'));
?>
<div class="row mb-3">
    <div class="col-12 mb-3">
        <button type="button" class="btn btn-outline-primary btn-sm" onclick="copiarUrlVisionarAgenda(this)">
            Copiar URL visionar agenda
        </button>
        <span class="ms-2 text-muted small">https://www.clinicagimenezcapataz.com/gestion/inicio.php?page=agenda_profesional/listado</span>
    </div>
    <div class="col-md-3 mb-3">
        <label for="nombre" class="form-label">Nombre <span class="required">* </span>:</label>
        <input type="text" class="form-control" id="nombre_e" name="nombre" value="<?php echo $row['nombre']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="user" class="form-label">Nombre de usuario <span class="required">* </span>:</label>
        <input type="text" class="form-control" id="user_e" name="user" value="<?php echo $row['user']; ?>">
    </div>
    <div class="col-md-1 mb-3">
        <label for="clave_e" class="form-label">Clave:</label>
        <div style="display: flex; justify-content: center">
            <button class="btn btn-primary"
                onclick="modalCambiarContrasena(event, '<?php echo $idUsuario; ?>', '<?php echo $row['clave']; ?>')">
                Cambiar
            </button>
        </div>
        <input type="hidden" class="form-control" id="clave_e" name="clave" value="<?php echo $row['clave']; ?>">
    </div>
    <div class="col-md-5 mb-3 mt-4">
        <div style="display: flex; gap: 10%">
            <div class="p-2" style="display: flex; align-items: center">
                <input class="form-check-input" type="checkbox" value="s" id="activo_e"
                    name="activo" <?php if ($row['activo'] == 's') echo 'checked'; ?>>
                <label class="form-check-label" for="activo">
                    &nbsp;Activo
                </label>
            </div>
            <div class="p-2" style="display: flex; align-items: center">
                <input class="form-check-input" type="checkbox" value="s" id="geolocalizar_e"
                    name="geolocalizar" <?php if ($row['geolocalizar'] == "s") {
                                            echo "checked";
                                        } ?>>
                <label class="form-check-label" for="geolocalizar_e">
                    &nbsp;Geolocalizar
                </label>
            </div>
            <div class="p-2" style="display: flex; align-items: center">
                <input class="form-check-input" type="checkbox" value="1" id="web_e"
                    name="web" <?php if (!empty($row['web'])) echo "checked"; ?>>
                <label class="form-check-label" for="web_e">
                    &nbsp;Citas web
                </label>
            </div>
            <div class="p-2" style="display: flex; align-items: center">
                <input class="form-check-input" type="checkbox" value="1" id="tarea_web_e"
                    name="tarea_web" <?php if (!empty($row['tarea_web'])) echo "checked"; ?>>
                <label class="form-check-label" for="tarea_web_e">
                    &nbsp;Tarea web
                </label>
            </div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <label for="nif" class="form-label">NIF:</label>
        <input type="text" class="form-control" id="nif_e" name="nif" value="<?php echo $row['nif']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="select-rol" class="form-label">Rol:</label>
        <select class="form-select" id="select-rol_e" name="rol">
            <option disabled selected>SIN ASIGNAR</option>
            <?php while ($rowRoles = mysqli_fetch_assoc($result)) { ?>
                <option value="<?php echo $rowRoles['id']; ?>" <?php if ($rowRoles['id'] == $row['id_rol']) echo 'selected'; ?>><?php echo $rowRoles['nombre']; ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label for="fecha_nac" class="form-label">Fecha de nacimiento:</label>
        <input type="date" class="form-control" id="fecha_nac_e" name="fecha_nac"
            value="<?php echo $row['fecha_nac']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="select-sexo" class="form-label">Sexo:</label>
        <select class="form-select" id="select-sexo_e" name="sexo">
            <option value="h" <?php if ($row['sexo'] == 'h') echo 'selected'; ?>>Hombre</option>
            <option value="m" <?php if ($row['sexo'] == 'm') echo 'selected'; ?>>Mujer</option>
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label for="cp" class="form-label">Código postal:</label>
        <input type="text" class="form-control" id="cp_e" name="cp" value="<?php echo $row['cp']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="poblacion" class="form-label">Población:</label>
        <input type="text" class="form-control" id="poblacion_e" name="poblacion"
            value="<?php echo $row['poblacion']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="provincia" class="form-label">Provincia:</label>
        <input type="text" class="form-control" id="provincia_e" name="provincia"
            value="<?php echo $row['provincia']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="direccion" class="form-label">Dirección:</label>
        <input type="text" class="form-control" id="direccion_e" name="direccion"
            value="<?php echo $row['direccion']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="tlfn" class="form-label">Teléfono:</label>
        <input type="text" class="form-control" id="tlfn_e" name="tlfn" value="<?php echo $row['telefonos']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="movil" class="form-label">Móvil:</label>
        <input type="text" class="form-control" id="movil_e" name="movil" value="<?php echo $row['movil']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="email" class="form-label">Email:</label>
        <input type="text" class="form-control" id="email_e" name="email" value="<?php echo $row['email']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="especialidad_e" class="form-label">Especialidad:</label>
        <select class="form-select" id="especialidad_e" name="especialidad">
        </select>
    </div>
    <div class="col-md-3 mb-3">
        <label for="consulta_e" class="form-label">Consulta:</label>
        <input type="text" class="form-control" id="consulta_e" name="consulta" maxlength="10"
               placeholder="Ej.: 3"
               value="<?php echo htmlspecialchars($row['consulta'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <div class="col-md-6 mb-3">
        <label for="sec_soc" class="form-label">Nº Seguridad Social:</label>
        <input type="text" class="form-control" id="sec_soc_e" name="sec_soc" value="<?php echo $row['sec_soc']; ?>">
    </div>
    <div class="col-md-6 mb-3">
        <label for="banco" class="form-label">Cuenta de banco:</label>
        <input type="text" class="form-control" id="banco_e" name="banco" value="<?php echo $row['banco']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="pin_e" class="form-label">PIN:</label>
        <input type="text" class="form-control" id="pin_e" name="pin" value="<?php echo $row['pin']; ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="select-horario_e" class="form-label">Horario:</label>
        <select class="form-select" id="select-horario_e" name="horario" data-placeholder="Seleccione un horario">
        </select>
        <div class="form-text">Se usa como horario base si no hay un rango por fechas activo.</div>
    </div>
    <div class="col-md-9 mb-3">
        <div class="border rounded p-2 bg-light">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <strong>Horarios por fechas</strong>
                    <div class="text-muted small">
                        Hoy aplica:
                        <?php
                        if ($horarioEfectivoHoy && !empty($horarioEfectivoHoy['nombre'])) {
                            echo htmlspecialchars($horarioEfectivoHoy['nombre'], ENT_QUOTES, 'UTF-8');
                            if (!empty($horarioEfectivoHoy['id_rango_horario'])) {
                                echo ' (' . htmlspecialchars($horarioEfectivoHoy['rango_fecha_inicio'], ENT_QUOTES, 'UTF-8') . ' - ' . htmlspecialchars($horarioEfectivoHoy['rango_fecha_fin'], ENT_QUOTES, 'UTF-8') . ')';
                            } else {
                                echo ' (horario base)';
                            }
                        } else {
                            echo 'Sin horario asignado';
                        }
                        ?>
                    </div>
                </div>
                <a class="btn btn-outline-primary btn-sm" href="inicio.php?page=horarios_profesionales/listado">
                    <i class="fa-solid fa-calendar-days"></i>&nbsp;Gestionar rangos
                </a>
            </div>
            <?php if (empty($rangosHorarioUsuario)): ?>
                <div class="text-muted small">No hay rangos configurados para este profesional.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                        <tr>
                            <th>Horario</th>
                            <th>Inicio</th>
                            <th>Fin</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rangosHorarioUsuario as $rangoHorarioUsuario): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($rangoHorarioUsuario['horario'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($rangoHorarioUsuario['fecha_inicio'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($rangoHorarioUsuario['fecha_fin'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <label for="dias_vacaciones_e" class="form-label">Días de vacaciones:</label>
        <input type="number" class="form-control" id="dias_vacaciones_e" name="dias_vacaciones"
            value="<?= $row['dias_vacaciones']; ?>">
    </div>
    <div class="col-md-3 mb-3 mt-4">
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="tipo_vacaciones" id="tipo_vacaciones_1_e"
                value="h" <?php if ($row['tipo_vacaciones'] == "h") {
                                echo "checked";
                            } ?>>
            <label class="form-check-label" for="tipo_vacaciones_1_e">Hábiles</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="tipo_vacaciones" id="tipo_vacaciones_2_e"
                value="l" <?php if ($row['tipo_vacaciones'] == "l") {
                                echo "checked";
                            } ?>>
            <label class="form-check-label" for="tipo_vacaciones_2_e">Laborables</label>
        </div>
    </div>
    <div class="col-md-3 mb-3" style="align-content: end;">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="baja_e" name="baja"
                value="s" <?php if ($row['baja'] == 's') {
                                echo "checked";
                            } ?> onchange="toggleBaja(false, this.checked)">
            <label class="form-check-label" for="baja_e">Baja</label>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <label for="motivo_baja_e" class="form-label">Motivo baja:</label>
        <input type="text" class="form-control" id="motivo_baja_e" name="motivo_baja"
            value="<?php echo $row['motivo_baja']; ?>" <?php if ($row['baja'] != 's') {
                                                            echo "disabled";
                                                        } ?>>
    </div>
    <div class="col-md-12 mb-3">
        <label for="obs_e" class="form-label">Observaciones:</label>
        <textarea class="form-control" id="obs_e" name="obs" rows="3"><?php echo $row['obs']; ?></textarea>
    </div>
    <div class="col-md-6 mb-3">
        <label for="img_usuario" class="form-label">Subir foto:</label>
        <input type="file" class="form-control" id="img_usuario_e" accept="image/*" name="img_usuario">
    </div>
    <div class="col-md-6 mb-3">
        <label for="color_e" class="form-label">Color:</label>
        <input type="color" class="form-control" id="color_e" name="color" value="<?php echo $row['color']; ?>">
    </div>
    <div class="col-md-6 mb-3">
        <?php
        if ($imageExists) {
            echo '<div id="contenedor_imagen_usuario" class="d-inline-block">';
            echo '<img id="imagen_usuario" src="usuarios/' . $imagePath . '" style="max-width: 100%; max-height: 320px;">';
            if (comprobarPermiso('borrar_foto-usuario')) {
                echo '<div class="mt-2">';
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="borrarFotoUsuario(' . (int) $idUsuario . ')"><i class="fa-solid fa-trash-can"></i>&nbsp;Borrar foto</button>';
                echo '</div>';
            }
            echo '</div>';
        }
        ?>
        <div id="div_imagen_e"></div>
    </div>
</div>
<script>
    function copiarUrlVisionarAgenda(button) {
        const url = 'https://www.clinicagimenezcapataz.com/gestion/inicio.php?page=agenda_profesional/listado';

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(function() {
                const originalText = button.textContent;
                button.textContent = 'URL copiada';
                setTimeout(function() {
                    button.textContent = originalText;
                }, 1500);
            });
            return;
        }

        const textarea = document.createElement('textarea');
        textarea.value = url;
        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.focus();
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);

        const originalText = button.textContent;
        button.textContent = 'URL copiada';
        setTimeout(function() {
            button.textContent = originalText;
        }, 1500);
    }
</script>
