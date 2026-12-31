<?php
// Calendario de la flota (Flota): mantenimientos programados y en curso, ITV y seguro,
// revisiones periódicas por hacer y entregas/devoluciones de las reservas.
// A la izquierda, el mini calendario del mes y los filtros desplegables (vehículos por tipo y qué mostrar).
// Al pulsar un mantenimiento o una reserva se abre su modal; al pulsar un vencimiento,
// una revisión o un día, se programa un mantenimiento. Con el clic derecho: editar y, en las reservas, registrar la devolución.
$puedeMantenimientos = comprobarPermiso('ver_submenu_flota_mantenimientos');
$puedeReservas = comprobarPermiso('ver_reservas') || comprobarPermiso('ver_submenu_reservas_cronograma');
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$capas = [
    'mantenimientos' => ['Mantenimientos', [['#0dcaf0', 'programado'], ['#fd7e14', 'en curso']]],
    'vencimientos' => ['ITV y seguro', [['#dc3545', 'vencido'], ['#ffc107', 'vence en 30 días'], ['#20c997', 'más adelante']]],
    'revisiones' => ['Revisiones por programar', [['#6f42c1', '']]],
];
if ($puedeReservas) {
    $capas['reservas'] = ['Entregas y devoluciones', [['#198754', 'entrega'], ['#0d6efd', 'devolución']]];
}
// Vehículos (no dados de baja) agrupados por tipo.
$tiposFlota = [];
foreach ($conex->query(
    "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.estado, COALESCE(t.id_tipo_vehiculo, 0) AS id_tipo, COALESCE(t.nombre, 'Sin tipo') AS tipo
       FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      WHERE v.estado <> 'baja'
   ORDER BY t.nombre IS NULL, t.nombre, v.matricula")->fetch_all(MYSQLI_ASSOC) as $v) {
    $tiposFlota[(int)$v['id_tipo']]['nombre'] = $v['tipo'];
    $tiposFlota[(int)$v['id_tipo']]['vehiculos'][] = $v;
}
?>
<link rel="stylesheet" href="assets/css/calendarios.css?v=<?= filemtime(__DIR__ . '/../assets/css/calendarios.css') ?>">
<div class="calendario-pagina">
    <aside class="calendario-lateral" id="lateral_flota">
        <div class="card">
            <div class="card-header">Calendario</div>
            <div class="card-body" id="mini_calendario_flota"></div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_vehiculos_flota" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Vehículos<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_vehiculos_flota">
                <div class="card-body">
                    <?php if (!$tiposFlota): ?>
                        <div class="text-muted">No hay vehículos.</div>
                    <?php else: ?>
                        <div class="form-check filtro-todos">
                            <input class="form-check-input filtro-marcar-todos" type="checkbox" id="filtro_vehiculos_todos" checked>
                            <label class="form-check-label" for="filtro_vehiculos_todos">Todos</label>
                        </div>
                    <?php endif; ?>
                    <ul class="filtro-arbol filtro-lista-larga">
                        <?php foreach ($tiposFlota as $idTipo => $tipo): ?>
                            <li>
                                <div class="form-check">
                                    <input class="form-check-input filtro-grupo" type="checkbox" id="filtro_tipo_flota_<?= $idTipo ?>" data-tipo="<?= $idTipo ?>" checked>
                                    <label class="form-check-label fw-semibold" for="filtro_tipo_flota_<?= $idTipo ?>">
                                        <?= $h($tipo['nombre']) ?> <span class="contador">(<?= count($tipo['vehiculos']) ?>)</span>
                                    </label>
                                </div>
                                <ul>
                                    <?php foreach ($tipo['vehiculos'] as $v): ?>
                                        <li class="form-check">
                                            <input class="form-check-input filtro-item filtro-vehiculo-flota" type="checkbox" id="filtro_vehiculo_flota_<?= (int)$v['id_vehiculo'] ?>"
                                                   value="<?= (int)$v['id_vehiculo'] ?>" data-tipo="<?= $idTipo ?>" checked>
                                            <label class="form-check-label" for="filtro_vehiculo_flota_<?= (int)$v['id_vehiculo'] ?>" title="<?= $h(trim($v['marca'] . ' ' . $v['modelo'])) ?>">
                                                <span class="font-monospace"><?= $h($v['matricula']) ?></span>
                                                <span class="text-muted"><?= $h(trim($v['marca'] . ' ' . $v['modelo'])) ?></span>
                                            </label>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_capas_flota" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Mostrar<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_capas_flota">
                <div class="card-body">
                    <div class="form-check filtro-todos">
                        <input class="form-check-input filtro-marcar-todos" type="checkbox" id="filtro_capas_todas" checked>
                        <label class="form-check-label" for="filtro_capas_todas">Todo</label>
                    </div>
                    <ul class="filtro-arbol">
                        <?php foreach ($capas as $clave => [$texto, $colores]): ?>
                            <li class="form-check">
                                <input class="form-check-input filtro-item filtro-capa-flota" type="checkbox" id="capa_flota_<?= $clave ?>" value="<?= $clave ?>" checked>
                                <label class="form-check-label" for="capa_flota_<?= $clave ?>"><?= $texto ?></label>
                                <div class="ms-1">
                                    <?php foreach ($colores as [$color, $leyenda]): ?>
                                        <span class="d-inline-block rounded" style="width: 10px; height: 10px; background: <?= $color ?>; vertical-align: middle;"></span>
                                        <span class="text-muted me-1" style="font-size: .72rem;"><?= $leyenda ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </aside>

    <div class="calendario-principal card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="$('#lateral_flota').toggleClass('oculta'); calendarioFlota && calendarioFlota.updateSize();"
                            title="Mostrar u ocultar el calendario y los filtros"><i class="fa-solid fa-bars"></i></button>
                    <h5 class="card-title m-0">Calendario de la flota</h5>
                </div>
                <?php if (comprobarPermiso('crear_mantenimiento')): ?>
                    <button class="btn btn-success btn-sm" onclick="nuevoMantenimientoCalendario()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo mantenimiento</button>
                <?php endif; ?>
            </div>
            <div id="calendario_flota"></div>
        </div>
    </div>
</div>

<?php
if ($puedeMantenimientos) {
    include __DIR__ . '/../mantenimientos/modal_mantenimiento.php';
}
if ($puedeReservas) {
    include __DIR__ . '/../reservas/modal_reserva.php';
}
?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/es.global.min.js"></script>
<script src="assets/js/mini_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/mini_calendario.js') ?>"></script>
<script src="assets/js/filtros_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/filtros_calendario.js') ?>"></script>
<script src="assets/js/menu_contextual.js?v=<?= filemtime(__DIR__ . '/../assets/js/menu_contextual.js') ?>"></script>
<script src="calendario_flota/calendario_flota.js?v=<?= filemtime(__DIR__ . '/calendario_flota.js') ?>"></script>
