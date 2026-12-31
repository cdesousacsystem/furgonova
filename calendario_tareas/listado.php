<?php
// Calendario de tareas (Inicio): las tareas de tareas/ en un calendario, por responsable y estado.
// Al pulsar una tarea se abre en su ventana (tareas/listado.php); al pulsar un día, una tarea nueva.
// Se pueden arrastrar y alargar para cambiar sus fechas.
$usuariosTareas = $conex->query("SELECT id_usuario, nombre FROM usuarios WHERE activo = 's' AND (baja IS NULL OR baja = '' OR baja = 'n') ORDER BY nombre")
    ->fetch_all(MYSQLI_ASSOC);
?>
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title m-0">Calendario de tareas</h5>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary" href="inicio.php?page=tareas/listado"><i class="fa-solid fa-list"></i>&nbsp;Listado de tareas</a>
                <button class="btn btn-success" onclick="nuevaTareaCalendario()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva tarea</button>
            </div>
        </div>
        <div class="row g-2 my-2 align-items-center">
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_responsable_tareas">
                    <option value="">Todos los responsables</option>
                    <option value="0">Sin asignar</option>
                    <?php foreach ($usuariosTareas as $u): ?>
                        <option value="<?= (int)$u['id_usuario'] ?>"><?= htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-9 d-flex flex-wrap gap-3 small">
                <?php foreach (['abierto' => ['Abiertas', '#0d6efd', true], 'cerrado' => ['Cerradas', '#198754', true], 'cancelada' => ['Canceladas', '#6c757d', false]] as $estado => [$texto, $color, $marcado]): ?>
                    <div class="form-check m-0">
                        <input class="form-check-input filtro-estado-tarea" type="checkbox" id="filtro_tarea_<?= $estado ?>" value="<?= $estado ?>" <?= $marcado ? 'checked' : '' ?>>
                        <label class="form-check-label" for="filtro_tarea_<?= $estado ?>">
                            <span class="d-inline-block rounded" style="width: 12px; height: 12px; background: <?= $color ?>;"></span> <?= $texto ?>
                        </label>
                    </div>
                <?php endforeach; ?>
                <span class="text-muted"><i class="fa-solid fa-circle-info"></i> Arrastre una tarea para cambiarle la fecha.</span>
            </div>
        </div>
        <div id="calendario_tareas"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/es.global.min.js"></script>
<script src="calendario_tareas/calendario_tareas.js?v=<?= filemtime(__DIR__ . '/calendario_tareas.js') ?>"></script>
