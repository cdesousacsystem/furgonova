<?php require_once __DIR__ . '/../includes/reservas.php';
// Cronograma de reservas: una fila por vehículo y una columna por día, con el mismo aspecto que los
// calendarios (barra lateral con el mini calendario y los filtros desplegables, ☰ para ocultarla).
// Arrastrar sobre una fila crea una reserva; arrastrar o estirar una reserva cambia sus fechas o su vehículo;
// con el clic derecho, abrirla o cambiarle el estado.
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
// Vehículos (no dados de baja) agrupados por tipo, para el filtro.
$tiposCrono = [];
foreach ($conex->query(
    "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, COALESCE(t.id_tipo_vehiculo, 0) AS id_tipo, COALESCE(t.nombre, 'Sin tipo') AS tipo
       FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
      WHERE v.estado <> 'baja'
   ORDER BY t.nombre IS NULL, t.nombre, v.matricula")->fetch_all(MYSQLI_ASSOC) as $v) {
    $tiposCrono[(int)$v['id_tipo']]['nombre'] = $v['tipo'];
    $tiposCrono[(int)$v['id_tipo']]['vehiculos'][] = $v;
}
?>
<link rel="stylesheet" href="assets/css/calendarios.css?v=<?= filemtime(__DIR__ . '/../assets/css/calendarios.css') ?>">
<style>
    :root {
        --crono-label-w: 210px;
        --crono-dw: 60px;
        --crono-row-h: 46px;
    }
    .crono {
        position: relative; overflow: auto; height: calc(100vh - 300px); min-height: 400px;
        scrollbar-gutter: stable; /* el hueco de la barra de scroll vertical está siempre reservado */
        border: 1px solid var(--bs-border-color); background: #fff; user-select: none;
    }
    .crono-header { position: sticky; top: 0; z-index: 6; display: flex; background: #f8f9fa; border-bottom: 1px solid var(--bs-border-color); }
    .crono-esquina {
        position: sticky; left: 0; z-index: 7; flex: 0 0 var(--crono-label-w); background: #f8f9fa;
        border-right: 1px solid var(--bs-border-color); padding: 4px 8px; font-weight: 600; display: flex; align-items: flex-end;
    }
    .crono-dias { display: flex; }
    .crono-dia {
        flex: 0 0 var(--crono-dw); text-align: center; font-size: .75rem; line-height: 1.15; padding: 3px 0;
        border-right: 1px solid #eceff3; white-space: nowrap; overflow: hidden;
    }
    .crono-dia .num { font-size: .95rem; font-weight: 600; }
    .crono-dia.finde { background: #f1f3f5; }
    .crono-dia.festivo { background: #fdecef; color: #b02a37; }
    .crono-dia.hoy { background: #e7f1ff; color: #0b3d91; }
    .crono-dia .mes { display: block; font-weight: 700; text-transform: uppercase; font-size: .65rem; color: #0b3d91; }
    .crono-grupo { display: flex; background: #eef2f7; border-bottom: 1px solid var(--bs-border-color); }
    .crono-grupo-titulo {
        position: sticky; left: 0; z-index: 3; flex: 0 0 var(--crono-label-w); padding: 2px 8px;
        font-size: .8rem; font-weight: 700; text-transform: uppercase; color: #495057; background: #eef2f7;
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .crono-fila { display: flex; height: var(--crono-row-h); border-bottom: 1px solid #e9ecef; }
    .crono-etiqueta {
        position: sticky; left: 0; z-index: 4; flex: 0 0 var(--crono-label-w); background: #fff;
        border-right: 1px solid var(--bs-border-color); padding: 3px 8px; overflow: hidden; line-height: 1.15;
    }
    .crono-etiqueta .matricula { font-family: monospace; font-weight: 700; font-size: .95rem; letter-spacing: .03em; }
    .crono-etiqueta small { display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #6c757d; }
    .crono-pista { position: relative; flex: 0 0 auto; cursor: crosshair; }
    .crono-celda { position: absolute; top: 0; bottom: 0; width: var(--crono-dw); border-right: 1px solid #f1f3f5; }
    .crono-celda.finde { background: #f8f9fa; }
    .crono-celda.festivo { background: #fdf3f5; }
    .crono-celda.hoy { background: #f3f8ff; }
    .crono-ahora { position: absolute; top: 0; bottom: 0; width: 2px; background: #dc3545; z-index: 3; pointer-events: none; }
    .crono-seleccion { position: absolute; top: 4px; bottom: 4px; background: rgba(13, 110, 253, .18); border: 1px dashed #0d6efd; border-radius: 4px; z-index: 1; pointer-events: none; }
    .crono-barra {
        position: absolute; top: 5px; height: calc(var(--crono-row-h) - 10px); border-radius: 5px; color: #fff; z-index: 2;
        padding: 2px 6px; font-size: .75rem; line-height: 1.2; overflow: hidden; white-space: nowrap; cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, .25); border: 1px solid rgba(0, 0, 0, .15);
    }
    .crono-barra.movible { cursor: grab; }
    .crono-barra.arrastrando { opacity: .85; cursor: grabbing; z-index: 8; box-shadow: 0 4px 12px rgba(0, 0, 0, .35); }
    .crono-barra.oscura { color: #212529; }
    .crono-barra.cancelada { opacity: .55; text-decoration: line-through; }
    .crono-barra.retraso { outline: 2px solid #dc3545; outline-offset: 1px; }
    .crono-barra.corta-ini { border-top-left-radius: 0; border-bottom-left-radius: 0; }
    .crono-barra.corta-fin { border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .crono-barra .titulo { font-weight: 700; overflow: hidden; text-overflow: ellipsis; }
    .crono-barra .detalle { opacity: .9; overflow: hidden; text-overflow: ellipsis; }
    .crono-barra .tirador { position: absolute; top: 0; right: 0; bottom: 0; width: 8px; cursor: ew-resize; }
    .crono-barra .tirador::after { content: ''; position: absolute; top: 30%; bottom: 30%; right: 2px; width: 2px; background: rgba(255, 255, 255, .7); border-radius: 1px; }
    .crono-retraso-extra { position: absolute; top: 5px; height: calc(var(--crono-row-h) - 10px); z-index: 1; pointer-events: none;
        background: repeating-linear-gradient(135deg, rgba(220, 53, 69, .25) 0 6px, transparent 6px 12px); border-radius: 0 5px 5px 0; }
    .crono-mant {
        position: absolute; top: 3px; bottom: 3px; z-index: 1; border-radius: 4px; font-size: .7rem; color: #495057; padding: 2px 5px;
        background: repeating-linear-gradient(45deg, #e9ecef 0 6px, #ced4da 6px 12px); border: 1px solid #adb5bd; overflow: hidden; white-space: nowrap;
    }
    .crono-mant.en_curso { background: repeating-linear-gradient(45deg, #fff3cd 0 6px, #ffe08a 6px 12px); border-color: #e0a800; }
    .crono-vacio { padding: 2rem; text-align: center; color: #6c757d; }
    .crono-muestra { display: inline-block; width: 14px; height: 10px; border-radius: 2px; margin-right: 3px; vertical-align: middle; border: 1px solid rgba(0, 0, 0, .08); }
    /* Barra de navegación con el aspecto de la de FullCalendar (la de los calendarios). */
    .crono-toolbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; margin-bottom: 1.5em; }
    .crono-toolbar-grupo { display: flex; align-items: center; gap: .75em; }
    .crono-toolbar-titulo { font-size: 1.75em; margin: 0; text-transform: capitalize; }
    .btn-fc { background: #2c3e50; border-color: #2c3e50; color: #fff; font-size: 1em; padding: .4em .65em; line-height: 1.5; }
    .btn-fc:hover { background: #1e2b37; border-color: #1a252f; color: #fff; }
    .btn-fc.active, .btn-fc:active { background: #1a252f !important; border-color: #151e27 !important; color: #fff !important; }
    .btn-fc:disabled { background: #2c3e50; border-color: #2c3e50; color: #fff; opacity: .65; }
    .btn-fc:focus { box-shadow: 0 0 0 .2rem rgba(76, 91, 106, .5); }
</style>

<div class="calendario-pagina">
    <aside class="calendario-lateral" id="lateral_cronograma">
        <div class="card">
            <div class="card-header">Calendario</div>
            <div class="card-body" id="mini_calendario_cronograma"></div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_vehiculos_crono" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Vehículos<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_vehiculos_crono">
                <div class="card-body">
                    <input type="search" class="form-control form-control-sm mb-2" id="crono_buscar" placeholder="Matrícula, cliente...">
                    <?php if (!$tiposCrono): ?>
                        <div class="text-muted">No hay vehículos.</div>
                    <?php else: ?>
                        <div class="form-check filtro-todos">
                            <input class="form-check-input filtro-marcar-todos" type="checkbox" id="crono_vehiculos_todos" checked>
                            <label class="form-check-label" for="crono_vehiculos_todos">Todos</label>
                        </div>
                    <?php endif; ?>
                    <ul class="filtro-arbol filtro-lista-larga">
                        <?php foreach ($tiposCrono as $idTipo => $tipo): ?>
                            <li>
                                <div class="form-check">
                                    <input class="form-check-input filtro-grupo" type="checkbox" id="crono_tipo_<?= $idTipo ?>" data-tipo="<?= $idTipo ?>" checked>
                                    <label class="form-check-label fw-semibold" for="crono_tipo_<?= $idTipo ?>">
                                        <?= $h($tipo['nombre']) ?> <span class="contador">(<?= count($tipo['vehiculos']) ?>)</span>
                                    </label>
                                </div>
                                <ul>
                                    <?php foreach ($tipo['vehiculos'] as $v): ?>
                                        <li class="form-check">
                                            <input class="form-check-input filtro-item filtro-vehiculo-crono" type="checkbox" id="crono_vehiculo_<?= (int)$v['id_vehiculo'] ?>"
                                                   value="<?= (int)$v['id_vehiculo'] ?>" data-tipo="<?= $idTipo ?>" checked>
                                            <label class="form-check-label" for="crono_vehiculo_<?= (int)$v['id_vehiculo'] ?>" title="<?= $h(trim($v['marca'] . ' ' . $v['modelo'])) ?>">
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
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_estados_crono" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Estado<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_estados_crono">
                <div class="card-body">
                    <div class="form-check filtro-todos">
                        <input class="form-check-input filtro-marcar-todos" type="checkbox" id="crono_estados_todos">
                        <label class="form-check-label" for="crono_estados_todos">Todos</label>
                    </div>
                    <ul class="filtro-arbol">
                        <?php foreach (ESTADOS_RESERVA as $clave => [$texto, , $color]): ?>
                            <li class="form-check">
                                <input class="form-check-input filtro-item filtro-estado-crono" type="checkbox" id="crono_estado_<?= $clave ?>" value="<?= $clave ?>" <?= $clave === 'cancelada' ? '' : 'checked' ?>>
                                <label class="form-check-label" for="crono_estado_<?= $clave ?>">
                                    <span class="d-inline-block rounded me-1" style="width: 11px; height: 11px; background: <?= $color ?>; vertical-align: middle;"></span><?= $texto ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="card filtro-desplegable">
            <button type="button" class="filtro-desplegable-cabecera collapsed" data-bs-toggle="collapse" data-bs-target="#filtros_mostrar_crono" aria-expanded="false">
                <i class="fa-solid fa-chevron-right flecha"></i>Mostrar<span class="filtro-resumen"></span>
            </button>
            <div class="collapse" id="filtros_mostrar_crono">
                <div class="card-body">
                    <div class="form-check filtro-todos">
                        <input class="form-check-input filtro-marcar-todos" type="checkbox" id="crono_mostrar_todo" checked>
                        <label class="form-check-label" for="crono_mostrar_todo">Todo</label>
                    </div>
                    <ul class="filtro-arbol">
                        <li class="form-check">
                            <input class="form-check-input filtro-item filtro-mostrar-crono" type="checkbox" id="crono_mostrar_mantenimientos" value="mantenimientos" checked>
                            <label class="form-check-label" for="crono_mostrar_mantenimientos">Mantenimientos</label>
                            <div class="ms-1">
                                <span class="crono-muestra" style="background: repeating-linear-gradient(45deg, #e9ecef 0 3px, #ced4da 3px 6px)"></span><span class="text-muted me-1" style="font-size: .72rem;">programado</span>
                                <span class="crono-muestra" style="background: repeating-linear-gradient(45deg, #fff3cd 0 3px, #ffe08a 3px 6px)"></span><span class="text-muted" style="font-size: .72rem;">en taller</span>
                            </div>
                        </li>
                        <li class="form-check">
                            <input class="form-check-input filtro-item filtro-mostrar-crono" type="checkbox" id="crono_mostrar_festivos" value="festivos" checked>
                            <label class="form-check-label" for="crono_mostrar_festivos"><span class="crono-muestra" style="background: #fdecef"></span>Festivos</label>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="text-muted px-1" style="font-size: .75rem;"><i class="fa-solid fa-circle-info"></i> Arrastre sobre una fila para reservar; arrastre una reserva para cambiarle las fechas o el vehículo, o estírela por la derecha. Con el botón derecho, más opciones.</div>
    </aside>

    <div class="calendario-principal card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="$('#lateral_cronograma').toggleClass('oculta'); window.ajustarCronograma && ajustarCronograma();"
                            title="Mostrar u ocultar el calendario y los filtros"><i class="fa-solid fa-bars"></i></button>
                    <h5 class="card-title m-0">Cronograma de reservas</h5>
                </div>
                <div class="d-flex gap-2">
                    <?php if (comprobarPermiso('ver_submenu_reservas_listado')): ?>
                        <a class="btn btn-outline-secondary btn-sm" href="inicio.php?page=reservas/listado"><i class="fa-solid fa-list"></i>&nbsp;Listado de reservas</a>
                    <?php endif; ?>
                    <?php if (comprobarPermiso('crear_reserva')): ?>
                        <button class="btn btn-success btn-sm" onclick="modalNuevaReserva()"><i class="fa-solid fa-plus"></i>&nbsp;Nueva reserva</button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="crono-toolbar">
                <div class="crono-toolbar-grupo">
                    <div class="btn-group">
                        <button type="button" class="btn btn-fc" onclick="desplazar(-1)" title="Anterior"><i class="fa-solid fa-chevron-left"></i></button>
                        <button type="button" class="btn btn-fc" onclick="desplazar(1)" title="Siguiente"><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                    <button type="button" class="btn btn-fc" id="crono_hoy" onclick="irHoy()">Hoy</button>
                </div>
                <h2 class="crono-toolbar-titulo" id="crono_rango"></h2>
                <div class="btn-group" id="crono_vistas">
                    <button type="button" class="btn btn-fc" data-vista="7">Semana</button>
                    <button type="button" class="btn btn-fc" data-vista="14">2 semanas</button>
                </div>
            </div>
            <div class="crono" id="crono"><div class="crono-vacio">Cargando…</div></div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/modal_reserva.php'; ?>
<script src="assets/js/mini_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/mini_calendario.js') ?>"></script>
<script src="assets/js/filtros_calendario.js?v=<?= filemtime(__DIR__ . '/../assets/js/filtros_calendario.js') ?>"></script>
<script src="assets/js/menu_contextual.js?v=<?= filemtime(__DIR__ . '/../assets/js/menu_contextual.js') ?>"></script>

<script>
    (function () {
        var CLAVE_PREFERENCIAS = 'furgonova_cronograma';
        var DIAS_SEMANA = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];
        var MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        var HORA_POR_DEFECTO = 9;
        var prefs = Object.assign({vista: '14'}, JSON.parse(localStorage.getItem(CLAVE_PREFERENCIAS) || '{}'));
        if (['7', '14'].indexOf(String(prefs.vista)) === -1) prefs.vista = '14'; // la vista Mes ya no existe
        var inicio = lunes(sessionStorage.getItem('furgonova_cronograma_inicio') ? parseFecha(sessionStorage.getItem('furgonova_cronograma_inicio')) : hoy());
        var datos = null, numDias = 14, anchoDia = 60, miniCalendario = null;
        var gesto = null;

        /* --------------------------- fechas --------------------------- */
        function hoy() { var d = new Date(); d.setHours(0, 0, 0, 0); return d; }
        function parseFecha(texto) {
            var p = String(texto).replace('T', ' ').split(/[- :]/).map(Number);
            return new Date(p[0], p[1] - 1, p[2], p[3] || 0, p[4] || 0, p[5] || 0);
        }
        function sumarDias(fecha, n) { var d = new Date(fecha); d.setDate(d.getDate() + n); return d; }
        function lunes(fecha) {
            var d = new Date(fecha); d.setHours(0, 0, 0, 0);
            if (prefs.vista === 'mes') { d.setDate(1); return d; }
            return sumarDias(d, -((d.getDay() + 6) % 7));
        }
        function iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
        function isoHora(d) { return iso(d) + ' ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':00'; }
        function diasEntre(a, b) { return (b - a) / 86400000; }
        function corto(d) { return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + ' ' + String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); }

        /* --------------------------- carga --------------------------- */
        function calcularVista() {
            if (prefs.vista === 'mes') {
                inicio.setDate(1);
                numDias = new Date(inicio.getFullYear(), inicio.getMonth() + 1, 0).getDate();
            } else {
                numDias = parseInt(prefs.vista, 10);
            }
            // clientWidth: el ancho útil, sin bordes ni la barra de scroll vertical.
            var disponible = document.getElementById('crono').clientWidth - parseInt(getComputedStyle(document.documentElement).getPropertyValue('--crono-label-w'), 10);
            anchoDia = Math.max(prefs.vista === 'mes' ? 38 : 56, Math.floor(disponible / numDias));
            document.documentElement.style.setProperty('--crono-dw', anchoDia + 'px');
        }

        function cargar() {
            calcularVista();
            sessionStorage.setItem('furgonova_cronograma_inicio', iso(inicio));
            $('#crono_vistas button').removeClass('active').filter('[data-vista="' + prefs.vista + '"]').addClass('active');
            var fin = sumarDias(inicio, numDias - 1);
            $('#crono_rango').text(prefs.vista === 'mes' ? MESES[inicio.getMonth()] + ' de ' + inicio.getFullYear()
                : inicio.getDate() + (inicio.getMonth() !== fin.getMonth() ? ' ' + MESES[inicio.getMonth()].substring(0, 3) : '') + ' – ' + fin.getDate() + ' ' + MESES[fin.getMonth()].substring(0, 3) + ' ' + fin.getFullYear());
            $('#crono_hoy').prop('disabled', hoy() >= inicio && hoy() <= fin);
            if (miniCalendario) {
                miniCalendario.verRango(inicio, sumarDias(inicio, numDias));
                miniCalendario.recargarMarcados();
            }
            $.getJSON('reservas/acciones/cronograma.php', {desde: iso(inicio), hasta: iso(fin), canceladas: verCanceladas() ? 1 : 0})
                .done(function (r) {
                    if (!r.success) {
                        $('#crono').html('<div class="crono-vacio">' + resTexto(r.message) + '</div>');
                        return;
                    }
                    datos = r;
                    pintar();
                })
                .fail(() => $('#crono').html('<div class="crono-vacio">No se pudo cargar el cronograma.</div>'));
        }
        window.recargarCronograma = cargar;

        /* --------------------------- filtros --------------------------- */
        function marcados(selector) { return $(selector + ':checked').map((i, e) => e.value).get(); }
        function verCanceladas() { return $('#crono_estado_cancelada').is(':checked'); }
        function mostrar(que) { return $('#crono_mostrar_' + que).is(':checked'); }
        /** Vehículo marcado en el filtro. Los que no están en él (de baja) salen solo si están todos marcados. */
        function vehiculoMarcado(idVehiculo) {
            var casilla = $('#crono_vehiculo_' + idVehiculo);
            return casilla.length ? casilla.is(':checked') : !$('.filtro-vehiculo-crono:not(:checked)').length;
        }
        function reservaVisible(r) { return marcados('.filtro-estado-crono').indexOf(r.estado) !== -1 && vehiculoMarcado(r.id_vehiculo); }

        /* --------------------------- pintado --------------------------- */
        function claseDia(d) {
            var clases = [];
            if (d.getDay() === 0 || d.getDay() === 6) clases.push('finde');
            if (datos.festivos[iso(d)] && mostrar('festivos')) clases.push('festivo');
            if (iso(d) === iso(hoy())) clases.push('hoy');
            return clases.join(' ');
        }

        function vehiculosVisibles() {
            var texto = ($('#crono_buscar').val() || '').toLowerCase().trim();
            return datos.vehiculos.filter(function (v) {
                if (!vehiculoMarcado(v.id_vehiculo)) return false;
                if (!texto) return true;
                var propio = (v.matricula + ' ' + v.marca + ' ' + v.modelo).toLowerCase().indexOf(texto) !== -1;
                return propio || datos.reservas.some(r => r.id_vehiculo == v.id_vehiculo && reservaVisible(r) && (r.cliente + ' ' + (r.conductor || '')).toLowerCase().indexOf(texto) !== -1);
            });
        }

        function pintar() {
            var cont = $('#crono');
            var scroll = cont.scrollLeft();
            var html = '<div class="crono-header"><div class="crono-esquina">Vehículo</div><div class="crono-dias">';
            for (var i = 0; i < numDias; i++) {
                var d = sumarDias(inicio, i);
                var mes = (i === 0 || d.getDate() === 1) ? '<span class="mes">' + MESES[d.getMonth()].substring(0, 3) + '</span>' : '<span class="mes">&nbsp;</span>';
                html += '<div class="crono-dia ' + claseDia(d) + '" title="' + resTexto(datos.festivos[iso(d)] || '') + '">' + mes +
                    DIAS_SEMANA[d.getDay()] + ' <span class="num">' + d.getDate() + '</span></div>';
            }
            html += '</div></div>';

            var vehiculos = vehiculosVisibles();
            var hayFiltro = $('.filtro-vehiculo-crono:not(:checked)').length || ($('#crono_buscar').val() || '').trim();
            if (!vehiculos.length) {
                cont.html(html + '<div class="crono-vacio">' + (datos.vehiculos.length && hayFiltro ? 'Ningún vehículo coincide con el filtro.' : 'No hay vehículos en la flota.') + '</div>');
                return;
            }
            var celdas = '';
            for (var j = 0; j < numDias; j++) {
                celdas += '<div class="crono-celda ' + claseDia(sumarDias(inicio, j)) + '" style="left:' + (j * anchoDia) + 'px"></div>';
            }
            var ahora = parseFecha(datos.ahora);
            var posAhora = diasEntre(inicio, ahora) * anchoDia;
            var lineaAhora = posAhora >= 0 && posAhora <= numDias * anchoDia ? '<div class="crono-ahora" style="left:' + posAhora + 'px"></div>' : '';
            var grupo = null;
            vehiculos.forEach(function (v) {
                if (v.tipo !== grupo) {
                    grupo = v.tipo;
                    var cuantos = vehiculos.filter(x => x.tipo === grupo).length;
                    html += '<div class="crono-grupo"><div class="crono-grupo-titulo" title="' + resTexto(grupo) + '">' + resTexto(grupo) + ' (' + cuantos + ')</div><div style="width:' + (numDias * anchoDia) + 'px"></div></div>';
                }
                var estado = v.estado === 'taller' ? ' <span class="badge bg-warning text-dark">En taller</span>'
                    : (v.estado === 'alquilada' ? ' <span class="badge bg-primary">Fuera</span>' : (v.estado === 'baja' ? ' <span class="badge bg-secondary">Baja</span>' : ''));
                html += '<div class="crono-fila"><div class="crono-etiqueta" title="' + resTexto(v.marca + ' ' + v.modelo + ' · ' + resEuros(v.precio_dia) + '/día') + '">' +
                    '<span class="matricula">' + resTexto(v.matricula) + '</span>' + estado + '<small>' + resTexto(v.marca + ' ' + v.modelo) + '</small></div>' +
                    '<div class="crono-pista" data-vehiculo="' + v.id_vehiculo + '" style="width:' + (numDias * anchoDia) + 'px">' + celdas + lineaAhora +
                    mantenimientosHtml(v.id_vehiculo) + reservasHtml(v.id_vehiculo, ahora) + '</div></div>';
            });
            cont.html(html).scrollLeft(scroll);
        }

        function posicion(desde, hasta) {
            var total = numDias * anchoDia;
            var izq = diasEntre(inicio, desde) * anchoDia, der = diasEntre(inicio, hasta) * anchoDia;
            return {izq: Math.max(0, izq), ancho: Math.min(total, der) - Math.max(0, izq), cortaIni: izq < 0, cortaFin: der > total, visible: der > 0 && izq < total};
        }

        function mantenimientosHtml(idVehiculo) {
            if (!mostrar('mantenimientos')) return '';
            return datos.mantenimientos.filter(m => m.id_vehiculo == idVehiculo).map(function (m) {
                var desde = parseFecha(m.fecha_inicio);
                var hasta = m.fecha_fin ? sumarDias(parseFecha(m.fecha_fin), 1) : (m.estado === 'en_curso' ? sumarDias(inicio, numDias + 1) : sumarDias(desde, 1));
                var p = posicion(desde, hasta);
                if (!p.visible) return '';
                var texto = (m.estado === 'en_curso' ? 'En taller: ' : 'Mantenimiento: ') + m.concepto;
                return '<div class="crono-mant ' + m.estado + '" style="left:' + p.izq + 'px;width:' + p.ancho + 'px" title="' + resTexto(texto) + '"><i class="fa-solid fa-screwdriver-wrench"></i> ' + resTexto(m.concepto) + '</div>';
            }).join('');
        }

        /**
         * Periodo que ocupa una reserva (texto 'Y-m-d H:i:s'): desde la entrega real si ya se entregó
         * (si no, la recogida prevista) hasta la devolución real si ya se devolvió (si no, la prevista).
         */
        function periodoReserva(r) {
            var entregada = r.estado === 'entregada' || r.estado === 'devuelta';
            return {
                desde: entregada && r.fecha_entrega_real ? r.fecha_entrega_real : r.fecha_recogida,
                hasta: r.estado === 'devuelta' && r.fecha_devolucion_real ? r.fecha_devolucion_real : r.fecha_devolucion
            };
        }

        function reservasHtml(idVehiculo, ahora) {
            return datos.reservas.filter(r => r.id_vehiculo == idVehiculo && reservaVisible(r)).map(function (r) {
                var periodo = periodoReserva(r);
                var desde = parseFecha(periodo.desde), hasta = parseFecha(periodo.hasta);
                var p = posicion(desde, hasta);
                var extra = '';
                if (r.estado === 'entregada' && ahora > hasta) {      // sin devolver: se marca hasta ahora
                    var pe = posicion(hasta, ahora);
                    if (pe.visible) extra = '<div class="crono-retraso-extra" style="left:' + pe.izq + 'px;width:' + pe.ancho + 'px"></div>';
                }
                if (!p.visible) return extra;
                var color = (ESTADOS_RESERVA[r.estado] || [])[2] || '#6c757d';
                var clases = ['crono-barra', r.estado];
                if (r.movible && RESERVA_CONFIG.puedeEditar) clases.push('movible');
                if (r.estado === 'pendiente') clases.push('oscura');
                if (r.retraso) clases.push('retraso');
                if (p.cortaIni) clases.push('corta-ini');
                if (p.cortaFin) clases.push('corta-fin');
                var aviso = r.retraso === 'devolucion' ? '<i class="fa-solid fa-triangle-exclamation"></i> ' : (r.retraso === 'recogida' ? '<i class="fa-regular fa-clock"></i> ' : '');
                var titulo = 'Reserva nº ' + r.id_reserva + ' · ' + ESTADOS_RESERVA[r.estado][0] + '\n' + r.cliente + (r.conductor ? ' (conduce ' + r.conductor + ')' : '') +
                    '\nPrevista: ' + corto(parseFecha(r.fecha_recogida)) + (r.lugar_recogida ? ' ' + r.lugar_recogida : '') + ' → ' + corto(parseFecha(r.fecha_devolucion)) +
                    (r.lugar_devolucion ? ' ' + r.lugar_devolucion : '') +
                    (periodo.desde !== r.fecha_recogida ? '\nEntregada: ' + corto(desde) : '') +
                    (periodo.hasta !== r.fecha_devolucion ? '\nDevuelta: ' + corto(hasta) : '') +
                    '\n' + r.dias + ' días · ' + resEuros(r.total_reserva) +
                    (r.retraso === 'devolucion' ? '\n¡Sin devolver!' : (r.retraso === 'recogida' ? '\nRecogida pasada sin entregar' : ''));
                return extra + '<div class="' + clases.join(' ') + '" data-reserva="' + r.id_reserva + '" style="left:' + p.izq + 'px;width:' + Math.max(p.ancho, 6) + 'px;background:' + color + '" title="' + resTexto(titulo) + '">' +
                    '<div class="titulo">' + aviso + resTexto(r.cliente) + '</div><div class="detalle">' + corto(desde) + ' → ' + corto(hasta) + '</div>' +
                    (r.movible && RESERVA_CONFIG.puedeEditar && !p.cortaFin ? '<div class="tirador"></div>' : '') + '</div>';
            }).join('');
        }

        function reserva(id) { return datos.reservas.find(r => r.id_reserva == id); }
        function vehiculo(id) { return datos.vehiculos.find(v => v.id_vehiculo == id); }

        /* --------------------------- gestos --------------------------- */
        function diaEnPista(pista, clientX) {
            var x = clientX - pista.getBoundingClientRect().left;
            return Math.max(0, Math.min(numDias - 1, Math.floor(x / anchoDia)));
        }

        $(document).on('pointerdown', '#crono .crono-pista', function (e) {
            if (e.button !== 0) return;
            MenuContextual.cerrar();
            var barra = $(e.target).closest('.crono-barra');
            if (barra.length) {
                var r = reserva(barra.data('reserva'));
                gesto = {tipo: $(e.target).hasClass('tirador') ? 'estirar' : 'mover', barra: barra, reserva: r, x0: e.clientX, y0: e.clientY,
                         movido: false, pistaOrigen: this, izq0: parseFloat(barra.css('left')), ancho0: barra.outerWidth(), deltaDias: 0, pistaDestino: this};
                if (!(r.movible && RESERVA_CONFIG.puedeEditar)) gesto.tipo = 'clic';
                barra[0].setPointerCapture(e.pointerId);
                e.preventDefault();
                return;
            }
            if ($(e.target).closest('.crono-mant').length || !RESERVA_CONFIG.puedeCrear) return;
            var dia = diaEnPista(this, e.clientX);
            gesto = {tipo: 'seleccion', pista: this, diaIni: dia, diaFin: dia, sel: $('<div class="crono-seleccion">').appendTo(this)};
            pintarSeleccion();
            this.setPointerCapture(e.pointerId);
            e.preventDefault();
        });

        function pintarSeleccion() {
            var a = Math.min(gesto.diaIni, gesto.diaFin), b = Math.max(gesto.diaIni, gesto.diaFin);
            gesto.sel.css({left: a * anchoDia + 2, width: (b - a + 1) * anchoDia - 4});
        }

        $(document).on('pointermove', function (e) {
            if (!gesto) return;
            if (gesto.tipo === 'seleccion') {
                gesto.diaFin = diaEnPista(gesto.pista, e.clientX);
                pintarSeleccion();
                return;
            }
            var dx = e.clientX - gesto.x0, dy = e.clientY - gesto.y0;
            if (!gesto.movido && Math.abs(dx) < 5 && Math.abs(dy) < 5) return;
            gesto.movido = true;
            if (gesto.tipo === 'clic') return;
            gesto.barra.addClass('arrastrando');
            gesto.deltaDias = Math.round(dx / anchoDia);
            if (gesto.tipo === 'estirar') {
                gesto.barra.css('width', Math.max(anchoDia / 2, gesto.ancho0 + gesto.deltaDias * anchoDia));
                return;
            }
            gesto.barra.css('left', gesto.izq0 + gesto.deltaDias * anchoDia);
            var bajo = document.elementsFromPoint(e.clientX, e.clientY).find(el => el.classList && el.classList.contains('crono-pista'));
            if (bajo && bajo !== gesto.pistaDestino) {
                gesto.pistaDestino = bajo;
                $(bajo).append(gesto.barra);
            }
        });

        $(document).on('pointerup pointercancel', function (e) {
            if (!gesto) return;
            var g = gesto;
            gesto = null;
            if (g.tipo === 'seleccion') {
                g.sel.remove();
                if (e.type === 'pointercancel') return;
                var a = Math.min(g.diaIni, g.diaFin), b = Math.max(g.diaIni, g.diaFin);
                var recogida = sumarDias(inicio, a); recogida.setHours(HORA_POR_DEFECTO);
                var devolucion = sumarDias(inicio, b + 1); devolucion.setHours(HORA_POR_DEFECTO);
                modalNuevaReserva({id_vehiculo: $(g.pista).data('vehiculo'), fecha_recogida: isoHora(recogida), fecha_devolucion: isoHora(devolucion)});
                return;
            }
            if (!g.movido) {
                modalEditarReserva(g.reserva.id_reserva);
                return;
            }
            if (g.tipo === 'clic') return;
            var idVehiculo = $(g.pistaDestino).data('vehiculo');
            var recogidaR = parseFecha(g.reserva.fecha_recogida), devolucionR = parseFecha(g.reserva.fecha_devolucion);
            if (g.tipo === 'mover') {
                recogidaR = sumarDias(recogidaR, g.deltaDias);
                devolucionR = sumarDias(devolucionR, g.deltaDias);
            } else {
                devolucionR = sumarDias(devolucionR, g.deltaDias);
            }
            if (g.deltaDias === 0 && idVehiculo == g.reserva.id_vehiculo) {
                pintar();
                return;
            }
            if (devolucionR <= recogidaR) {
                Swal.fire({title: 'La devolución debe ser posterior a la recogida.', icon: 'error'});
                pintar();
                return;
            }
            var destino = vehiculo(idVehiculo);
            var cambio = idVehiculo != g.reserva.id_vehiculo ? ' al vehículo ' + destino.matricula : '';
            $.ajax({
                url: 'reservas/acciones/mover_reserva.php', method: 'POST', dataType: 'json',
                data: {id_reserva: g.reserva.id_reserva, id_vehiculo: idVehiculo, fecha_recogida: isoHora(recogidaR), fecha_devolucion: isoHora(devolucionR)},
                success: function (resp) {
                    if (resp.success) {
                        Swal.fire({toast: true, position: 'bottom-end', icon: 'success', timer: 2500, showConfirmButton: false,
                            title: 'Reserva nº ' + g.reserva.id_reserva + ' movida' + cambio + ': ' + resp.dias + ' días' + (resp.total_recalculado ? ', ' + resEuros(resp.total + resp.total_extras + (resp.total_cargos || 0)) : ' (alquiler ajustado a mano: no cambia)')});
                    } else {
                        Swal.fire({title: 'No se pudo mover', html: resTexto(resp.message), icon: 'error'});
                    }
                    cargar();
                },
                error: function (xhr) {
                    Swal.fire({title: (xhr.responseJSON || {}).message || 'No se pudo mover la reserva.', icon: 'error'});
                    cargar();
                }
            });
        });

        /* --------------------------- menú contextual --------------------------- */
        var TEXTOS_TRANSICION = {
            confirmada: ['Confirmar', 'fa-check'],
            entregada: ['Entregar vehículo…', 'fa-key'],
            devuelta: ['Registrar devolución…', 'fa-flag-checkered'],
            cancelada: ['Cancelar…', 'fa-ban', true],
            pendiente: ['Volver a pendiente', 'fa-rotate-left']
        };
        $(document).on('contextmenu', '#crono .crono-barra', function (e) {
            var r = reserva($(this).data('reserva'));
            var v = vehiculo(r.id_vehiculo);
            var opciones = [{texto: 'Editar', icono: 'fa-pen-to-square', accion: () => modalEditarReserva(r.id_reserva)}];
            if (r.transiciones.length) {
                opciones.push('-');
            }
            r.transiciones.forEach(function (t) {
                var o = TEXTOS_TRANSICION[t] || [t, 'fa-circle'];
                opciones.push({texto: o[0], icono: o[1], peligro: !!o[2], deshabilitado: !RESERVA_CONFIG.puedeEditar,
                    aviso: RESERVA_CONFIG.puedeEditar ? '' : 'No tiene permiso para editar reservas',
                    accion: () => cambiarEstadoReserva(r.id_reserva, t, {km_vehiculo: v ? v.km_actuales : '', km_salida: r.km_salida})});
            });
            MenuContextual.abrir(e, {titulo: 'Reserva nº ' + r.id_reserva + ' · ' + r.cliente, opciones: opciones});
        });
        $('#crono').on('scroll', () => MenuContextual.cerrar());

        /* --------------------------- barra de herramientas --------------------------- */
        function guardarPrefs() { localStorage.setItem(CLAVE_PREFERENCIAS, JSON.stringify(prefs)); }
        window.irHoy = function () { inicio = lunes(hoy()); cargar(); };
        window.desplazar = function (sentido) {
            if (prefs.vista === 'mes') inicio = new Date(inicio.getFullYear(), inicio.getMonth() + sentido, 1);
            else inicio = sumarDias(inicio, sentido * numDias);
            cargar();
        };
        /** Al ocultar o mostrar la barra lateral cambia el ancho de los días. */
        window.ajustarCronograma = function () { if (datos) { calcularVista(); pintar(); } };
        $('#crono_vistas button').on('click', function () { prefs.vista = String($(this).data('vista')); guardarPrefs(); inicio = lunes(inicio); cargar(); });
        $('#crono_buscar').on('input', () => datos && pintar());
        // Se reajusta cuando cambia el ancho del cronograma por cualquier motivo: la ventana, la barra lateral,
        // o la barra de scroll de la página que aparece al abrir un filtro.
        var temporizadorAncho = null, anchoMedido = 0;
        function vigilarAncho() {
            var ancho = document.getElementById('crono').clientWidth;
            if (ancho === anchoMedido) return;
            anchoMedido = ancho;
            clearTimeout(temporizadorAncho);
            temporizadorAncho = setTimeout(window.ajustarCronograma, 100);
        }
        if (window.ResizeObserver) {
            new ResizeObserver(vigilarAncho).observe(document.getElementById('crono'));
        } else {
            $(window).on('resize', vigilarAncho);
        }

        // Filtros de la barra lateral: las canceladas hay que pedirlas; lo demás solo se vuelve a pintar.
        var canceladasCargadas = verCanceladas();
        FiltrosCalendario.iniciar('#lateral_cronograma', function () {
            if (verCanceladas() !== canceladasCargadas) {
                canceladasCargadas = verCanceladas();
                cargar();
            } else if (datos) {
                pintar();
                miniCalendario.recargarMarcados();
            }
        });

        // Mini calendario: al elegir un día se va a su semana (o a su mes); en negrita, los días con reservas.
        miniCalendario = new MiniCalendario('#mini_calendario_cronograma', {
            alElegir: function (fecha) { inicio = lunes(fecha); cargar(); },
            diasMarcados: (desde, hasta) => $.getJSON('reservas/acciones/cronograma.php', {desde: desde, hasta: hasta, canceladas: verCanceladas() ? 1 : 0})
                .then(r => MiniCalendario.diasDeEventos((r.reservas || []).filter(reservaVisible).map(periodoReserva).map(x => ({
                    start: x.desde.replace(' ', 'T'), end: x.hasta.replace(' ', 'T'), allDay: false
                }))))
        });
        RESERVA_CONFIG.alGuardar = cargar;
        $(cargar);
    })();
</script>
