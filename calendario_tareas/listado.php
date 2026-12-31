<?php
// Calendario de tareas (Inicio): las tareas de tareas/ en un calendario, por responsable y estado.
// A la izquierda, el mini calendario del mes y los filtros desplegables (responsables y estados).
// Al pulsar una tarea se abre en su ventana (tareas/listado.php); al pulsar un hueco, una tarea nueva.
// Se pueden arrastrar y alargar para cambiar sus fechas. Con el clic derecho: editar, eliminar y cambiar el estado.
$usuariosTareas = $conex->query("SELECT id_usuario, nombre, color FROM usuarios WHERE activo = 's' AND (baja IS NULL OR baja = '' OR baja = 'n') ORDER BY nombre")
    ->fetch_all(MYSQLI_ASSOC);
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$estadosTarea = ['abierto' => ['Abiertas', '#0d6efd', true], 'cerrado' => ['Cerradas', '#198754', true], 'cancelada' => ['Canceladas', '#6c757d', false]];
?>
<link rel="stylesheet" href="assets/css/calendarios.css?v=<?= filemtime(__DIR__ . '/../assets/css/calendarios.css') ?>">
<div class="calendario-pagina">
    <aside class="calendario-lateral" id="lateral_tareas">
        <div class="card">
            <div class="card-header">Calendario</div>
            <div class="card-body" id="mini_calendario_tareas"></div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_responsables_tareas" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Responsables<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_responsables_tareas">
                <div class="card-body">
                    <div class="form-check filtro-todos">
                        <input class="form-check-input filtro-marcar-todos" type="checkbox" id="filtro_resp_todos" checked>
                        <label class="form-check-label" for="filtro_resp_todos">Todos</label>
                    </div>
                    <ul class="filtro-arbol filtro-lista-larga">
                        <?php foreach ($usuariosTareas as $u): ?>
                            <li class="form-check">
                                <input class="form-check-input filtro-item filtro-responsable-tarea" type="checkbox" id="filtro_resp_<?= (int)$u['id_usuario'] ?>" value="<?= (int)$u['id_usuario'] ?>" checked>
                                <label class="form-check-label" for="filtro_resp_<?= (int)$u['id_usuario'] ?>">
                                    <span class="punto" style="background: <?= $h($u['color'] ?: '#adb5bd') ?>;"></span><?= $h($u['nombre']) ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                        <li class="form-check">
                            <input class="form-check-input filtro-item filtro-responsable-tarea" type="checkbox" id="filtro_resp_0" value="0" checked>
                            <label class="form-check-label text-muted" for="filtro_resp_0"><span class="punto" style="background: #dee2e6;"></span>Sin asignar</label>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_estados_tareas" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Estado<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_estados_tareas">
                <div class="card-body">
                    <div class="form-check filtro-todos">
                        <input class="form-check-input filtro-marcar-todos" type="checkbox" id="filtro_estado_todos">
                        <label class="form-check-label" for="filtro_estado_todos">Todos</label>
                    </div>
                    <ul class="filtro-arbol">
                        <?php foreach ($estadosTarea as $estado => [$texto, $color, $marcado]): ?>
                            <li class="form-check">
                                <input class="form-check-input filtro-item filtro-estado-tarea" type="checkbox" id="filtro_tarea_<?= $estado ?>" value="<?= $estado ?>" <?= $marcado ? 'checked' : '' ?>>
                                <label class="form-check-label" for="filtro_tarea_<?= $estado ?>">
                                    <span class="d-inline-block rounded me-1" style="width: 11px; height: 11px; background: <?= $color ?>; vertical-align: middle;"></span><?= $texto ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="text-muted px-1" style="font-size: .75rem;"><i class="fa-solid fa-circle-info"></i> Arrastre una tarea para cambiarle la fecha. Con el botón derecho, más opciones.</div>
    </aside>

    <div class="calendario-principal card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="$('#lateral_tareas').toggleClass('oculta'); calendarioTareas && calendarioTareas.updateSize();"
                            title="Mostrar u ocultar el calendario y los filtros"><i class="fa-solid fa-bars"></i></button>
                    <h5 class="card-title m-0">Calendario de tareas</h5>
                </div>
                <div class="d-flex gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="inicio.php?page=tareas/listado"><i class="fa-solid fa-list"></i>&nbsp;Listado de tareas</a>
                    <button class="btn btn-success btn-sm" onclick="nuevaTareaCalendario()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva tarea</button>
                </div>
            </div>
            <div id="calendario_tareas"></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/es.global.min.js"></script>
<script src="assets/js/mini_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/mini_calendario.js') ?>"></script>
<script src="assets/js/filtros_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/filtros_calendario.js') ?>"></script>
<script src="assets/js/menu_contextual.js?v=<?= filemtime(__DIR__ . '/../assets/js/menu_contextual.js') ?>"></script>
<script>
    // Lo que se puede hacer desde el menú del clic derecho.
    var TAREAS_CALENDARIO = {
        puedeEditar: <?= comprobarPermiso('editar_tarea') ? 'true' : 'false' ?>,
        puedeBorrar: <?= comprobarPermiso('borrar_tarea') ? 'true' : 'false' ?>,
        estados: [{valor: 'abierto', texto: 'Abierta'}, {valor: 'cerrado', texto: 'Cerrada'}, {valor: 'cancelada', texto: 'Cancelada'}]
    };
</script>
<script src="calendario_tareas/calendario_tareas.js?v=<?= filemtime(__DIR__ . '/calendario_tareas.js') ?>"></script>
