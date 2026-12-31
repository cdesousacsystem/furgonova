<?php
// Calendario de la flota (Flota): mantenimientos programados y en curso, ITV y seguro,
// revisiones periódicas por hacer y entregas/devoluciones de las reservas.
// Al pulsar un mantenimiento o una reserva se abre su modal; al pulsar un vencimiento,
// una revisión o un día, se programa un mantenimiento.
$puedeMantenimientos = comprobarPermiso('ver_submenu_flota_mantenimientos');
$puedeReservas = comprobarPermiso('ver_reservas') || comprobarPermiso('ver_submenu_reservas_cronograma');
$capas = [
    'mantenimientos' => ['Mantenimientos', [['#0dcaf0', 'programado'], ['#fd7e14', 'en curso']]],
    'vencimientos' => ['ITV y seguro', [['#dc3545', 'vencido'], ['#ffc107', 'vence en 30 días'], ['#20c997', 'más adelante']]],
    'revisiones' => ['Revisiones por programar', [['#6f42c1', '']]],
];
if ($puedeReservas) {
    $capas['reservas'] = ['Entregas y devoluciones', [['#198754', 'entrega'], ['#0d6efd', 'devolución']]];
}
?>
<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title m-0">Calendario de la flota</h5>
            <?php if (comprobarPermiso('crear_mantenimiento')): ?>
                <button class="btn btn-success" onclick="nuevoMantenimientoCalendario()"><i class="fa-solid fa-plus"></i>&nbsp;Nuevo mantenimiento</button>
            <?php endif; ?>
        </div>
        <div class="row g-2 my-2 align-items-center">
            <div class="col-md-3">
                <select class="form-select form-select-sm" id="filtro_vehiculo_flota"></select>
            </div>
            <div class="col-md-9 d-flex flex-wrap gap-3 small">
                <?php foreach ($capas as $clave => [$texto, $colores]): ?>
                    <div class="form-check m-0">
                        <input class="form-check-input filtro-capa-flota" type="checkbox" id="capa_flota_<?= $clave ?>" value="<?= $clave ?>" checked>
                        <label class="form-check-label" for="capa_flota_<?= $clave ?>">
                            <?= $texto ?>
                            <?php foreach ($colores as [$color, $leyenda]): ?>
                                <span class="d-inline-block rounded ms-1" style="width: 12px; height: 12px; background: <?= $color ?>;" title="<?= $leyenda ?>"></span><?= $leyenda !== '' ? '<span class="text-muted"> ' . $leyenda . '</span>' : '' ?>
                            <?php endforeach; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div id="calendario_flota"></div>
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
<script src="calendario_flota/calendario_flota.js?v=<?= filemtime(__DIR__ . '/calendario_flota.js') ?>"></script>
