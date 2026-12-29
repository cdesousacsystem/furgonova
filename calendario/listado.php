<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><!--
  BLOQUE DE VISTA - Calendario clinico compacto
  - No incluye <html>, <head> ni <body>.
  - Bootstrap 5 CSS debe estar cargado en el layout general.
  - Si aun no lo cargas, puedes dejar activa esta linea o moverla al layout:
-->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    /* Estilos propios minimos, siempre acotados al bloque para no pisar otras vistas. */
    #ccAgendaClinica.cc-agenda-view {
        --cc-sidebar-w: 255px;
        --cc-sidebar-collapsed-w: 38px;
        --cc-slot-h: 20px;
        --cc-time-w: 44px;
        --cc-col-min: 170px;
        --cc-event-min-h: 28px;
        --cc-row-border: var(--bs-border-color, #dee2e6);
        --cc-active-bg: rgba(13, 110, 253, .12);
        height: calc(77vh - 0px);
        min-height: 540px;
        font-size: .78rem;
    }

    #ccAgendaClinica .cc-shell {
        display: grid;
        grid-template-columns: var(--cc-sidebar-w) minmax(0, 1fr);
        width: 100%;
        height: 100%;
        min-width: 0;
    }

    #ccAgendaClinica.cc-collapsed .cc-shell {
        grid-template-columns: var(--cc-sidebar-collapsed-w) minmax(0, 1fr);
    }

    #ccAgendaClinica .cc-sidebar,
    #ccAgendaClinica .cc-main,
    #ccAgendaClinica .cc-calendar-frame,
    #ccAgendaClinica .cc-day-view,
    #ccAgendaClinica .cc-day-scroll {
        min-width: 0;
        min-height: 0;
    }

    #ccAgendaClinica .cc-sidebar {
        position: relative;
        overflow: hidden;
    }

    #ccAgendaClinica .cc-sidebar-body {
        height: calc(100% - 34px);
        overflow: auto;
    }

    #ccAgendaClinica.cc-collapsed .cc-sidebar-body,
    #ccAgendaClinica.cc-collapsed .cc-sidebar-title,
    #ccAgendaClinica.cc-collapsed .cc-sidebar-subtitle,
    #ccAgendaClinica.cc-collapsed .cc-resizer {
        display: none !important;
    }

    #ccAgendaClinica .cc-resizer {
        position: absolute;
        top: 0;
        right: -4px;
        z-index: 30;
        width: 8px;
        height: 100%;
        cursor: col-resize;
    }

    #ccAgendaClinica .cc-resizer:hover,
    #ccAgendaClinica.cc-resizing .cc-resizer {
        background: rgba(13, 110, 253, .16);
    }

    #ccAgendaClinica .cc-btn-icon {
        width: 28px;
        height: 28px;
        padding: 0;
        line-height: 1;
    }

    #ccAgendaClinica .cc-topbar {
        gap: .25rem;
    }

    #ccAgendaClinica .cc-mini-cal {
        max-height: 230px;
        height: 210px;
        overflow: auto;
    }

    #ccAgendaClinica .cc-mini-months {
        display: flex;
        flex-wrap: wrap;
        gap: .35rem;
    }

    #ccAgendaClinica .cc-mini-month {
        flex: 1 1 132px;
        min-width: 132px;
    }

    #ccAgendaClinica .cc-mini-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 1px;
    }

    #ccAgendaClinica .cc-mini-day,
    #ccAgendaClinica .cc-mini-weekday {
        min-height: 18px;
        padding: 0;
        border: 0;
        border-radius: .2rem;
        font-size: .68rem;
        line-height: 18px;
        text-align: center;
    }

    #ccAgendaClinica .cc-mini-day {
        background: transparent;
        color: var(--bs-body-color, #212529);
    }

    #ccAgendaClinica .cc-mini-day:hover,
    #ccAgendaClinica .cc-mini-day.cc-current {
        background: var(--cc-active-bg);
    }

    #ccAgendaClinica .cc-mini-day.cc-selected {
        background: var(--bs-primary, #0d6efd);
        color: #fff;
    }

    #ccAgendaClinica .cc-mini-nav {
        width: 22px;
        height: 22px;
        padding: 0;
        line-height: 1;
    }

    #ccAgendaClinica .cc-tree .form-check {
        min-height: 1rem;
        margin: 0;
        padding-left: 1.2rem;
    }

    #ccAgendaClinica .cc-tree .form-check-input {
        width: .82rem;
        height: .82rem;
        margin-top: .16rem;
        margin-left: -1.05rem;
    }

    #ccAgendaClinica .cc-tree-row {
        display: flex;
        align-items: center;
        gap: .25rem;
        min-width: 0;
        padding: 1px 0;
    }

    #ccAgendaClinica .cc-tree-label {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    #ccAgendaClinica .cc-color-dot {
        width: .55rem;
        height: .55rem;
        border-radius: 999px;
        flex: 0 0 auto;
    }

    #ccAgendaClinica .cc-leyenda {
        display: flex;
        flex-wrap: wrap;
        gap: 2px 12px;
        padding: 3px 8px;
        border-bottom: 1px solid #e5e7eb;
        background: #fff;
        font-size: .68rem;
        color: #475569;
    }

    #ccAgendaClinica .cc-leyenda-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    #ccAgendaClinica .cc-leyenda-item i {
        width: 11px;
        height: 11px;
        border-radius: 3px;
        border: 1px solid rgba(0, 0, 0, .15);
        display: inline-block;
    }

    #ccAgendaClinica .cc-day-scroll {
        overflow: auto;
    }

    #ccAgendaClinica .cc-day-head,
    #ccAgendaClinica .cc-day-grid {
        display: grid;
        grid-template-columns: var(--cc-grid-cols);
        min-width: var(--cc-grid-min-w);
    }

    #ccAgendaClinica .cc-day-head {
        position: sticky;
        top: 0;
        z-index: 20;
    }

    #ccAgendaClinica .cc-corner,
    #ccAgendaClinica .cc-time-col {
        position: sticky;
        left: 0;
        z-index: 21;
    }

    #ccAgendaClinica .cc-corner {
        height: 55px;
    }

    #ccAgendaClinica .cc-col-head {
        height: 34px;
        min-width: 0;
    }

    #ccAgendaClinica .cc-time-col,
    #ccAgendaClinica .cc-column {
        position: relative;
        height: calc(var(--cc-slot-h) * var(--cc-slots));
    }

    #ccAgendaClinica .cc-time-cell,
    #ccAgendaClinica .cc-slot {
        height: var(--cc-slot-h);
        border-bottom: 1px solid var(--cc-row-border);
    }

    #ccAgendaClinica .cc-time-cell {
        padding-right: .25rem;
        font-size: .68rem;
        line-height: var(--cc-slot-h);
    }

    #ccAgendaClinica .cc-slot-list {
        position: absolute;
        inset: 0;
        z-index: 1;
    }

    #ccAgendaClinica .cc-slot {
        display: block;
        width: 100%;
        padding: 0;
        border-top: 0;
        border-left: 0;
        border-right: 0;
        background: transparent;
        cursor: crosshair;
    }

    #ccAgendaClinica .cc-slot:hover {
        background: rgba(13, 110, 253, .06);
    }

    #ccAgendaClinica .cc-column {
        border-right: 1px solid var(--bs-border-color, #dee2e6);
        background-image: linear-gradient(to bottom, rgba(0, 0, 0, .025) 1px, transparent 1px);
        background-size: 100% calc(var(--cc-slot-h) * 4);
    }

    #ccAgendaClinica .cc-selection,
    #ccAgendaClinica .cc-drop-preview {
        position: absolute;
        left: 3px;
        right: 3px;
        z-index: 4;
        min-height: var(--cc-event-min-h);
        border-radius: .35rem;
        pointer-events: none;
    }

    #ccAgendaClinica .cc-selection {
        border: 1px dashed var(--bs-primary, #0d6efd);
        background: rgba(13, 110, 253, .12);
    }

    #ccAgendaClinica .cc-drop-preview {
        border: 1px dashed var(--bs-success, #198754);
        background: rgba(25, 135, 84, .12);
    }

    #ccAgendaClinica .cc-out-hours {
        position: absolute;
        left: 3px;
        right: 3px;
        z-index: 3;
        border-radius: .35rem;
        background: repeating-linear-gradient(
                -45deg,
                rgba(108, 117, 125, .16),
                rgba(108, 117, 125, .16) 8px,
                rgba(108, 117, 125, .24) 8px,
                rgba(108, 117, 125, .24) 16px
        );
        border: 1px solid rgba(108, 117, 125, .25);
        pointer-events: none;
    }

    #ccAgendaClinica .cc-event {
        position: absolute;
        left: 3px;
        right: 3px;
        z-index: 8;
        min-height: var(--cc-event-min-h);
        box-sizing: border-box;
        overflow: visible;
        cursor: grab;
        user-select: none;
    }

    #ccAgendaClinica .cc-event.cc-overlap {
        border-radius: .25rem;
    }

    #ccAgendaClinica .cc-event:active {
        cursor: grabbing;
    }

    #ccAgendaClinica .cc-event.cc-moving {
        opacity: .55;
    }

    #ccAgendaClinica .cc-event-main,
    #ccAgendaClinica .cc-event-treatment,
    #ccAgendaClinica .cc-event-sub {
        display: block;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        line-height: 1.08;
    }

    #ccAgendaClinica .cc-event-main {
        font-size: .70rem;
    }

    #ccAgendaClinica .cc-event-treatment {
        font-size: .66rem;
        font-weight: 600;
    }

    #ccAgendaClinica .cc-event-sub {
        font-size: .63rem;
    }

    #ccAgendaClinica .cc-wait-badge {
        display: inline-flex;
        align-items: center;
        min-width: 34px;
        max-width: 58px;
        height: 15px;
        margin: 0 2px;
        padding: 0 3px;
        border-radius: 3px;
        background: rgba(255, 255, 255, .78);
        color: inherit;
        font-size: .62rem;
        line-height: 15px;
        vertical-align: middle;
        white-space: nowrap;
    }

    #ccAgendaClinica .cc-turno-badge {
        display: inline-flex;
        align-items: center;
        height: 15px;
        margin-right: 2px;
        padding: 0 4px;
        border-radius: 3px;
        background: #1f2937;
        color: #fff;
        font-size: .65rem;
        font-weight: 700;
        line-height: 15px;
        letter-spacing: .02em;
        vertical-align: middle;
        white-space: nowrap;
    }

    #ccAgendaClinica .cc-event.cc-short .cc-event-sub {
        display: none;
    }

    #ccAgendaClinica .cc-event-resize {
        position: absolute;
        left: 0;
        right: 0;
        bottom: -2px;
        height: 7px;
        cursor: ns-resize;
    }

    #ccAgendaClinica .cc-event-resize::after {
        content: "";
        position: absolute;
        left: 35%;
        right: 35%;
        bottom: 2px;
        height: 2px;
        border-radius: 2px;
        background: currentColor;
        opacity: .45;
    }

    #ccAgendaClinica .cc-month-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: .25rem;
    }

    #ccAgendaClinica .cc-month-cell {
        min-height: 82px;
        cursor: pointer;
    }

    #ccAgendaClinica .cc-month-cell:hover {
        border-color: var(--bs-primary, #0d6efd) !important;
    }

    #ccAgendaClinica .cc-month-cell.cc-selected {
        background: var(--cc-active-bg) !important;
        border-color: var(--bs-primary, #0d6efd) !important;
        box-shadow: inset 0 0 0 1px var(--bs-primary, #0d6efd);
    }

    #ccAgendaClinica .cc-month-badge {
        width: .55rem;
        height: .55rem;
        border-radius: 999px;
    }

    #ccAgendaClinica .cc-quick-panel {
        position: fixed;
        z-index: 1080;
        width: 290px;
    }

    #ccAgendaClinica .cc-quick-panel .form-label {
        margin-bottom: 1px;
        font-size: .68rem;
    }

    #ccAgendaClinica .cc-quick-panel .form-control,
    #ccAgendaClinica .cc-quick-panel .form-select {
        min-height: 28px;
        padding-top: .15rem;
        padding-bottom: .15rem;
        font-size: .75rem;
    }

    #ccAgendaClinica .cc-hidden {
        display: none !important;
    }

    #ccAgendaClinica .cc-tree-toggle {
        width: 18px;
        height: 18px;
        padding: 0;
        border: 0;
        background: transparent;
        line-height: 18px;
        font-size: .72rem;
        color: var(--bs-secondary-color, #6c757d);
    }

    #ccAgendaClinica .cc-tree-toggle:hover {
        color: var(--bs-primary, #0d6efd);
    }


    #ccAgendaClinica .cc-tree-agenda {
        padding-left: 1.25rem;
    }

    #ccAgendaClinica .cc-tree-profesional {
        padding-left: 2.5rem;
    }
</style>

<section id="ccAgendaClinica" class="cc-agenda-view border rounded overflow-hidden bg-body text-body">
    <div class="cc-shell">
        <aside class="cc-sidebar bg-body-tertiary border-end">
            <div class="d-flex align-items-center gap-1 px-1 py-1 border-bottom bg-light">
                <button type="button" class="cc-toggle-sidebar cc-btn-icon btn btn-sm btn-outline-secondary"
                        title="Expandir/contraer barra lateral"><i class="fa-solid fa-bars"></i></button>
                <div class="min-w-0 lh-sm">
                    <div class="cc-sidebar-title fw-semibold text-truncate">Agendas</div>
                    <div class="cc-sidebar-subtitle text-muted small text-truncate">Calendario y filtros</div>
                </div>
            </div>

            <div class="cc-sidebar-body p-1">
                <div class="cc-mini-cal card rounded-2 mb-1">
                    <div class="card-header px-2 py-1 fw-semibold">Calendario</div>
                    <div class="card-body p-1">
                        <div class="cc-mini-months" data-cc-mini-months></div>
                    </div>
                </div>

                <div class="card rounded-2">
                    <div class="card-header px-2 py-1 d-flex align-items-center justify-content-between gap-1">
                        <span class="fw-semibold">Centros / agendas</span>
                        <button type="button" class="btn btn-sm btn-link py-0 px-1" data-cc-clear-filters>limpiar
                        </button>
                    </div>
                    <div class="card-body p-1">
                        <div class="cc-tree" data-cc-filter-tree></div>
                    </div>
                </div>
            </div>

            <div class="cc-resizer" data-cc-sidebar-resizer></div>
        </aside>

        <main class="cc-main d-flex flex-column bg-body">
            <div class="cc-topbar d-flex align-items-center flex-wrap px-1 py-1 border-bottom bg-light-subtle">
                <button type="button" class="btn btn-sm btn-primary py-1 px-2" data-cc-open-active
                        title="Selecciona solo agendas y profesionales con citas"><i
                            class="fa-solid fa-calendar-check"></i></i></button>
                <div class="btn-group btn-group-sm" role="group" aria-label="Vistas">
                    <button type="button" class="btn btn-outline-primary" data-cc-view="mes" title="Vista mensual"><i
                                class="fa-solid fa-calendar-days"></i></button>
                    <button type="button" class="btn btn-outline-primary" data-cc-view="dia" title="Vista diaria"><i
                                class="fa-solid fa-calendar-day"></i></button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Navegacion diaria">
                    <button type="button" class="btn btn-outline-secondary cc-btn-icon" data-cc-prev-day
                            title="Dia anterior">&lsaquo;
                    </button>
                    <button type="button" class="btn btn-outline-secondary cc-btn-icon" data-cc-next-day
                            title="Dia siguiente">&rsaquo;
                    </button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Dias con actividad">
                    <button type="button" class="btn btn-outline-secondary" data-cc-prev-active
                            title="Dia anterior con actividad">&lsaquo;&lsaquo;&lsaquo;
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-cc-next-active
                            title="Dia siguiente con actividad">&rsaquo;&rsaquo;&rsaquo;
                    </button>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" data-cc-today
                        title="Ir al dia de hoy">Hoy
                </button>
                <div class="btn-group btn-group-sm" role="group" aria-label="Acciones de seleccion">
                    <?php if (comprobarPermiso('crear_cita')): ?>
                        <button type="button" class="btn btn-success py-1 px-2" data-cc-assign-selected disabled><i
                                    class="fa-solid fa-calendar-plus"></i> Agendar cita
                        </button>
                    <?php endif; ?>
                    <?php if (comprobarPermiso('crear_bloqueo')): ?>
                        <button type="button" class="btn btn-outline-dark py-1 px-2" data-cc-block-selected disabled><i
                                    class="fa-solid fa-ban"></i> Bloquear
                        </button>
                    <?php endif; ?>
                </div>
                <div class="ms-auto d-flex align-items-center gap-2 min-w-0">
                    <span class="badge text-bg-light border" data-cc-counter></span>
                    <strong class="text-truncate" data-cc-title></strong>
                </div>
            </div>
            <div class="cc-leyenda" data-cc-leyenda aria-label="Leyenda de estados"></div>

            <div class="cc-calendar-frame flex-fill position-relative overflow-hidden" data-cc-calendar-frame>
                <div class="cc-day-view h-100 d-flex flex-column" data-cc-day-view></div>
                <div class="cc-month-view h-100 overflow-auto p-2 cc-hidden" data-cc-month-view></div>
            </div>
        </main>
    </div>

    <div class="cc-quick-panel card shadow border-0 d-none" data-cc-quick-panel>
        <div class="card-header px-2 py-1 d-flex align-items-center justify-content-between gap-1">
            <strong data-cc-quick-title>Nueva cita</strong>
            <button type="button" class="btn-close" aria-label="Cerrar" data-cc-quick-close></button>
        </div>
        <div class="card-body p-2">
            <div class="row g-1">
                <div class="col-12">
                    <label class="form-label">Paciente</label>
                    <input type="text" class="form-control form-control-sm" data-cc-q-paciente
                           placeholder="Nombre del paciente">
                </div>
                <div class="col-12">
                    <label class="form-label">Motivo / titulo</label>
                    <input type="text" class="form-control form-control-sm" data-cc-q-titulo placeholder="Consulta">
                </div>
                <div class="col-6">
                    <label class="form-label">Inicio</label>
                    <input type="time" class="form-control form-control-sm" data-cc-q-inicio>
                </div>
                <div class="col-6">
                    <label class="form-label">Fin</label>
                    <input type="time" class="form-control form-control-sm" data-cc-q-fin>
                </div>
                <div class="col-12">
                    <label class="form-label">Estado</label>
                    <select class="form-select form-select-sm" data-cc-q-estado></select>
                </div>
                <div class="col-12">
                    <div class="small text-muted text-truncate" data-cc-q-info></div>
                </div>
            </div>
        </div>
        <div class="card-footer px-2 py-1 d-flex justify-content-between gap-1">
            <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 d-none" data-cc-q-delete>Eliminar
            </button>
            <div class="ms-auto d-flex gap-1">
                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" data-cc-q-block>Bloquear
                </button>
                <button type="button" class="btn btn-sm btn-light border py-1 px-2" data-cc-quick-close>Cancelar
                </button>
                <button type="button" class="btn btn-sm btn-primary py-1 px-2" data-cc-q-save>Guardar</button>
            </div>
        </div>
    </div>
</section>

<script>
    const puedeBorrarCita = <?php echo comprobarPermiso('borrar_cita') ? 'true' : 'false'; ?>;
    const puedeBorrarBloqueo = <?php echo comprobarPermiso('borrar_bloqueo') ? 'true' : 'false'; ?>;
    (() => {
        "use strict";

        const root = document.getElementById("ccAgendaClinica");
        if (!root) return;

        const centros = [];
        let citas = [];
        const usuarioIdAgenda = <?php echo json_encode((string)($_SESSION['login_id'] ?? 'sin_usuario')); ?>;
        const claveFiltrosAgenda = `ccAgendaFiltrosProfesionales:${usuarioIdAgenda}`;

        /* ============================================================
           CONFIGURACION - horarios, colores, huecos, vista y columnas
           ============================================================ */
        const hoyIso = (() => {
            const d = new Date();
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
        })();

        const configCalendario = {
            horaInicio: "08:00",
            horaFin: "21:00",
            duracionHuecoMinutos: 15,
            alturaHuecoPx: 25,
            altoMinimoCitaPx: 25,
            duracionNuevaCitaMinutos: 30,
            vistaActual: "dia",
            fechaActual: hoyIso,
            columnasPor: "agenda", // "agenda" o "profesional"
            agendasVisibles: 6,
            anchoHoraPx: 44,
            anchoMinimoColumnaPx: 165,
            sidebarInicialPx: 255,
            sidebarMinPx: 205,
            sidebarMaxPx: 390,
            miniMesesMax: 3,
            formatoHora24h: true,
            estados: [
                // El fondo de la cita es siempre el color de su estado (fijo para toda la clinica).
                // Mantener en sintonia con includes/colores_estados.php (agenda del profesional).
                {id: "Preagendada", nombre: "Preagendada", color: "#ffedd5"},
                {id: "Agendada", nombre: "Agendada", color: "#dbeafe"},
                {id: "Confirmada", nombre: "Confirmada", color: "#ccfbf1"},
                {id: "Sala-espera", nombre: "Sala espera", color: "#fde047"},
                {id: "En-consulta", nombre: "En consulta", color: "#c4b5fd"},
                {id: "Finalizada", nombre: "Finalizada", color: "#4ade80"},
                {id: "Cobrada", nombre: "Cobrada", color: "#e5e7eb"},
                {id: "Cancelada", nombre: "Cancelada", color: "#fecaca"},
            ],
            fondoBloqueo: "repeating-linear-gradient(135deg, #d6d3d1, #d6d3d1 6px, #e7e5e4 6px, #e7e5e4 12px)",
            colorTextoBloqueo: "#1f2937"
        };

        const els = {
            miniMonths: root.querySelector("[data-cc-mini-months]"),
            filterTree: root.querySelector("[data-cc-filter-tree]"),
            sidebarBody: root.querySelector(".cc-sidebar-body"),
            dayView: root.querySelector("[data-cc-day-view]"),
            monthView: root.querySelector("[data-cc-month-view]"),
            calendarFrame: root.querySelector("[data-cc-calendar-frame]"),
            title: root.querySelector("[data-cc-title]"),
            counter: root.querySelector("[data-cc-counter]"),
            quickPanel: root.querySelector("[data-cc-quick-panel]"),
            quickTitle: root.querySelector("[data-cc-quick-title]"),
            qPaciente: root.querySelector("[data-cc-q-paciente]"),
            qTitulo: root.querySelector("[data-cc-q-titulo]"),
            qInicio: root.querySelector("[data-cc-q-inicio]"),
            qFin: root.querySelector("[data-cc-q-fin]"),
            qEstado: root.querySelector("[data-cc-q-estado]"),
            qInfo: root.querySelector("[data-cc-q-info]"),
            qDelete: root.querySelector("[data-cc-q-delete]"),
            qBlock: root.querySelector("[data-cc-q-block]")
        };

        const state = {
            fechaActual: parseDate(configCalendario.fechaActual),
            mesVisibleMini: parseDate(configCalendario.fechaActual),
            mesVisibleVista: parseDate(configCalendario.fechaActual),
            vistaActual: configCalendario.vistaActual,
            filtros: {
                centros: new Set(),
                agendas: new Set(),
                profesionales: new Set()
            },
            arbolAbierto: {
                centros: new Set(),
                agendas: new Set()
            },
            columnas: [],
            columnasDia: [],
            selection: null,
            sidebarScrollTop: 0,
            restaurandoSidebar: false,
            calendarioScrollLeft: 0,
            calendarioScrollTop: 0,
            restaurandoCalendario: false,
            quick: null,
            drag: null,
            resize: null,
            fechasSeleccionadas: new Set([configCalendario.fechaActual]),
            ultimaFechaSeleccionada: configCalendario.fechaActual
        };

        inicializar();

        function inicializar() {
            root.style.setProperty("--cc-sidebar-w", `${configCalendario.sidebarInicialPx}px`);
            root.style.setProperty("--cc-slot-h", `${configCalendario.alturaHuecoPx}px`);
            root.style.setProperty("--cc-time-w", `${configCalendario.anchoHoraPx}px`);
            root.style.setProperty("--cc-event-min-h", `${configCalendario.altoMinimoCitaPx}px`);
            cargarOpcionesEstado();
            renderLeyendaEstados();
            registrarScrollSidebar();
            enlazarEventos();
            observarTamanos();
            renderTodo();
            cargarDatosCalendario();

            // Util para depurar desde consola y comprobar que el array se actualiza.
            root.ccAgendaClinica = {
                centros,
                configCalendario,
                get citas() {
                    return citas;
                },
                setCitas(nuevasCitas) {
                    citas = Array.isArray(nuevasCitas) ? nuevasCitas : citas;
                    renderTodo();
                },
                render: renderTodo
            };
        }

        function cargarDatosCalendario() {
            $.when(
                $.getJSON("calendario/acciones/listar_especialistas.php"),
                $.getJSON("calendario/acciones/obtener_citas.php")
            ).done((tecnicosResp, citasResp) => {
                construirCentrosDesdeTecnicos(tecnicosResp[0] || []);
                citas = (citasResp[0] || []).map(mapearCitaBackend).filter(Boolean);
                state.arbolAbierto.centros = new Set(centros.map(c => c.id));
                state.arbolAbierto.agendas = new Set(centros.flatMap(c => c.agendas.map(a => a.id)));
                seleccionarTodo();
                activarFiltrosGuardados();
                renderTodo();
            }).fail(() => {
                alert("No se han podido cargar los datos del calendario.");
            });
        }

        function refrescarCitas() {
            return $.getJSON("calendario/acciones/obtener_citas.php").done(data => {
                citas = (data || []).map(mapearCitaBackend).filter(Boolean);
                renderTodo();
            });
        }

        function construirCentrosDesdeTecnicos(tecnicos) {
            centros.length = 0;
            const centro = {id: 1, nombre: "Clínica Giménez Capataz", agendas: []};
            const agendas = new Map();

            tecnicos.forEach(tech => {
                const agendaId = Number(tech.id_especialidad || 0);
                if (!agendas.has(agendaId)) {
                    agendas.set(agendaId, {
                        id: agendaId,
                        nombre: tech.especialidad || "Sin especialidad",
                        color: colorDesdeId(agendaId),
                        profesionales: []
                    });
                }
                agendas.get(agendaId).profesionales.push({
                    id: Number(tech.id_usuario),
                    nombre: tech.nombre || `Usuario ${tech.id_usuario}`,
                    color: tech.color || colorDesdeId(Number(tech.id_usuario)),
                    vacaciones: tech.vacaciones || [],
                    horario: construirHorarioProfesional(tech),
                    horariosRangos: construirHorariosRangosProfesional(tech.horarios_rangos)
                });
            });

            centro.agendas = Array.from(agendas.values()).sort((a, b) => a.nombre.localeCompare(b.nombre));
            centros.push(centro);
        }

        function mapearCitaBackend(cita) {
            const id = Number(cita.id);
            const profesionalId = Number(cita.id_usuario);
            if (!id || !profesionalId || !cita.date || !cita.hora_inicio) return null;

            const agendaId = Number(cita.id_especialidad || buscarAgendaPorProfesional(profesionalId)?.id || 0);
            const duracion = parseInt(cita.duracion, 10) || configCalendario.duracionNuevaCitaMinutos;
            const horaInicio = normalizarHora(cita.hora_inicio);
            const inicioMin = timeToMinutes(horaInicio);
            const estado = cita.estado || (String(cita.bloqueo) === "1" ? "Bloqueo" : "Agendada");
            const paciente = String(cita.bloqueo) === "1" ? (String(cita.observaciones || "").trim() ? "BLOQUEADO: " + String(cita.observaciones).trim() : "BLOQUEADO") : (cita.cliente || cita.nombre_cliente || "Paciente sin asignar");

            return {
                id,
                titulo: cita.motivo || cita.tratamiento || "Consulta",
                paciente,
                fecha: cita.date,
                horaInicio,
                horaFin: minutesToTime(inicioMin + duracion),
                duracion,
                centroId: 1,
                agendaId,
                profesionalId,
                estado,
                bloqueo: String(cita.bloqueo) === "1",
                tieneBono: cita.tiene_bono,
                cobrada: cita.cobrada,
                descripcionPrimerDetalle: String(cita.primer_detalle_descripcion || "").trim(),
                movilCliente: cita.movil_cliente,
                tiempoEspera: cita.tiempo_espera,
                turno: String(cita.turno || "").trim(),
                idMotivoCancelacion: cita.id_motivo_cancelacion
            };
        }

        function normalizarHora(valor) {
            if (!valor || valor === "00:00:00") return "00:00";
            return String(valor).slice(0, 5);
        }

        function colorDesdeId(id) {
            const colores = ["#0d6efd", "#198754", "#dc3545", "#fd7e14", "#6f42c1", "#20c997", "#0dcaf0", "#6610f2"];
            return colores[Math.abs(Number(id) || 0) % colores.length];
        }

        function construirHorarioProfesional(tech) {
            return {
                1: normalizarTramosHorario([[tech.lu_m_e, tech.lu_m_s], [tech.lu_t_e, tech.lu_t_s]]),
                2: normalizarTramosHorario([[tech.ma_m_e, tech.ma_m_s], [tech.ma_t_e, tech.ma_t_s]]),
                3: normalizarTramosHorario([[tech.mi_m_e, tech.mi_m_s], [tech.mi_t_e, tech.mi_t_s]]),
                4: normalizarTramosHorario([[tech.ju_m_e, tech.ju_m_s], [tech.ju_t_e, tech.ju_t_s]]),
                5: normalizarTramosHorario([[tech.vi_m_e, tech.vi_m_s], [tech.vi_t_e, tech.vi_t_s]]),
                6: normalizarTramosHorario([[tech.sa_m_e, tech.sa_m_s], [tech.sa_t_e, tech.sa_t_s]]),
                7: normalizarTramosHorario([[tech.do_m_e, tech.do_m_s], [tech.do_t_e, tech.do_t_s]])
            };
        }

        function construirHorariosRangosProfesional(rangos) {
            if (!Array.isArray(rangos)) return [];
            return rangos.map(rango => ({
                id: Number(rango.id),
                fechaInicio: rango.fecha_inicio,
                fechaFin: rango.fecha_fin,
                horario: construirHorarioProfesional(rango)
            }))
                .filter(rango => rango.id && rango.fechaInicio && rango.fechaFin)
                .sort((a, b) => b.fechaInicio.localeCompare(a.fechaInicio) || b.id - a.id);
        }

        function normalizarTramosHorario(tramos) {
            return tramos
                .map(([inicio, fin]) => ({
                    inicio: timeToMinutes(normalizarHora(inicio)),
                    fin: timeToMinutes(normalizarHora(fin))
                }))
                .filter(t => t.inicio > 0 && t.fin > t.inicio);
        }

        function profesionalEnVacaciones(profesionalId, fechaIso) {
            const profesional = buscarProfesionalPorId(profesionalId);
            return (profesional?.vacaciones || []).some(v => fechaIso >= v.fecha_inicio && fechaIso <= v.fecha_fin);
        }

        function obtenerTramosProfesionalFecha(profesionalId, fechaIso) {
            if (profesionalEnVacaciones(profesionalId, fechaIso)) return [];
            const profesional = buscarProfesionalPorId(profesionalId);
            if (!profesional) return [];
            const diaSemana = parseDate(fechaIso).getDay() || 7;
            // Primero se usa el horario por rango de fechas; si no hay rango, se conserva el horario de la ficha.
            const rango = (profesional.horariosRangos || []).find(r => fechaIso >= r.fechaInicio && fechaIso <= r.fechaFin);
            if (rango?.horario) return rango.horario[diaSemana] || [];
            if (!profesional.horario) return [];
            return profesional.horario[diaSemana] || [];
        }

        function estaDentroHorario(profesionalId, fechaIso, inicioMin, duracionMin) {
            const duracion = parseInt(duracionMin, 10);
            if (!Number.isFinite(duracion) || duracion <= 0) return false;
            const finMin = inicioMin + duracion;
            return obtenerTramosProfesionalFecha(profesionalId, fechaIso).some(t => inicioMin >= t.inicio && finMin <= t.fin);
        }

        function mensajeHorarioProfesional(profesionalId, fechaIso) {
            if (profesionalEnVacaciones(profesionalId, fechaIso)) return "El profesional esta de vacaciones. Agenda bloqueada.";
            const tramos = obtenerTramosProfesionalFecha(profesionalId, fechaIso);
            if (!tramos.length) return "El profesional no tiene horario asignado para ese dia.";
            return "Horario: " + tramos.map(t => `${minutesToTime(t.inicio)}-${minutesToTime(t.fin)}`).join(" y ");
        }

        function activarFiltrosGuardados() {
            let guardados = null;
            try {
                guardados = localStorage.getItem(claveFiltrosAgenda);
            } catch (e) {
                guardados = sessionStorage.getItem(claveFiltrosAgenda);
            }
            if (!guardados) return;
            try {
                const profesionales = JSON.parse(guardados);
                if (!Array.isArray(profesionales)) return;
                vaciarFiltros();
                profesionales.forEach(key => cambiarProfesional(key, true));
            } catch (e) {
                try {
                    localStorage.removeItem(claveFiltrosAgenda);
                } catch (storageError) {
                    sessionStorage.removeItem(claveFiltrosAgenda);
                }
            }
        }

        function guardarFiltrosAgenda() {
            const profesionales = JSON.stringify(Array.from(state.filtros.profesionales));
            try {
                localStorage.setItem(claveFiltrosAgenda, profesionales);
            } catch (e) {
                sessionStorage.setItem(claveFiltrosAgenda, profesionales);
            }
        }

        /* ============================================================
           RENDERIZADO GENERAL
           ============================================================ */
        function renderTodo() {
            guardarScrollSidebar();
            guardarScrollCalendario();
            state.columnas = obtenerColumnasVisibles();
            actualizarAnchoColumnas();
            renderFiltros();
            renderMiniCalendarios();
            renderBarraSuperior();
            renderVistaActual();
            restaurarScrollSidebar();
            restaurarScrollCalendario();
        }

        function renderVistaActual() {
            const esDia = state.vistaActual === "dia";
            els.dayView.classList.toggle("cc-hidden", !esDia);
            els.monthView.classList.toggle("cc-hidden", esDia);
            if (esDia) renderVistaDia();
            else renderVistaMes();
        }

        function renderBarraSuperior() {
            root.querySelectorAll("[data-cc-view]").forEach(btn => {
                const activo = btn.dataset.ccView === state.vistaActual;
                btn.classList.toggle("btn-primary", activo);
                btn.classList.toggle("btn-outline-primary", !activo);
            });

            const fechas = Array.from(state.fechasSeleccionadas);
            const citasDia = citasFiltradas().filter(cita => cita.fecha === iso(state.fechaActual));
            const citasSeleccionadas = citasFiltradas().filter(cita => state.fechasSeleccionadas.has(cita.fecha)).length;
            els.title.textContent = fechas.length > 1 ? `${fechas.length} dias seleccionados` : formatearFechaLarga(state.fechaActual);
            els.counter.textContent = fechas.length > 1 ? `${state.columnas.length} col. - ${citasSeleccionadas} citas` : `${state.columnas.length} col. - ${citasDia.length} citas`;
            root.querySelectorAll("[data-cc-assign-selected], [data-cc-block-selected]").forEach(btn => {
                btn.disabled = !state.selection;
            });
        }

        /* ============================================================
           BARRA LATERAL: FILTROS Y MINI CALENDARIO
           ============================================================ */
        function renderFiltros() {
            guardarScrollSidebar();
            els.filterTree.innerHTML = centros.map(centro => {
                const centroAbierto = state.arbolAbierto.centros.has(centro.id);

                const agendasHtml = centroAbierto ? centro.agendas.map(agenda => {
                    const agendaAbierta = state.arbolAbierto.agendas.has(agenda.id);

                    const profesionalesHtml = agendaAbierta ? agenda.profesionales.map(pro => {
                        const key = claveProfesional(agenda.id, pro.id);
                        return `
                <div class="form-check ms-5 ">
	                    <input class="form-check-input" type="checkbox" data-cc-filter="profesional" data-agenda-id="${agenda.id}" data-prof-key="${key}" id="cc-prof-${agenda.id}-${pro.id}">
	                    <label class="form-check-label cc-tree-row" for="cc-prof-${agenda.id}-${pro.id}">
	                    <span class="cc-color-dot" style="background:${pro.color}"></span>
	                    <span class="cc-tree-label">${escapeHtml(pro.nombre)}</span>
	                    </label>
	                </div>`;
                    }).join("") : "";

                    return `
                <div class="d-flex align-items-center  cc-tree-agenda">
                <button type="button" class="cc-tree-toggle" data-cc-toggle-agenda="${agenda.id}">
                    ${agendaAbierta ? "-" : "+"}
                </button>

                <div class="form-check flex-fill">
                    <input class="form-check-input" type="checkbox" data-cc-filter="agenda" data-centro-id="${centro.id}" data-agenda-id="${agenda.id}" id="cc-agenda-${agenda.id}">
                    <label class="form-check-label cc-tree-row" for="cc-agenda-${agenda.id}">
	                    <span class="cc-tree-label">${escapeHtml(agenda.nombre)}</span>
                    </label>
                </div>
                </div>
                ${profesionalesHtml}`;
                }).join("") : "";

                return `
            <div class="mb-1">
                <div class="d-flex align-items-center  cc-tree-centro">
                <button type="button" class="cc-tree-toggle" data-cc-toggle-centro="${centro.id}">
                    ${centroAbierto ? "-" : "+"}
                </button>

                <div class="form-check flex-fill">
                    <input class="form-check-input" type="checkbox" data-cc-filter="centro" data-centro-id="${centro.id}" id="cc-centro-${centro.id}">
                    <label class="form-check-label cc-tree-row fw-semibold" for="cc-centro-${centro.id}">
                    <span class="cc-tree-label">${escapeHtml(centro.nombre)}</span>
                    </label>
                </div>
                </div>
                ${agendasHtml}
            </div>`;
            }).join("");

            sincronizarCheckboxes();
            restaurarScrollSidebar();
        }

        function registrarScrollSidebar() {
            if (!els.sidebarBody) return;
            els.sidebarBody.addEventListener("scroll", () => {
                if (state.restaurandoSidebar) return;
                state.sidebarScrollTop = els.sidebarBody.scrollTop;
            }, {passive: true});
        }

        function guardarScrollSidebar() {
            if (!els.sidebarBody || state.restaurandoSidebar) return;
            state.sidebarScrollTop = els.sidebarBody.scrollTop;
        }

        function restaurarScrollSidebar() {
            if (!els.sidebarBody) return;
            const scrollTop = state.sidebarScrollTop;
            state.restaurandoSidebar = true;
            els.sidebarBody.scrollTop = scrollTop;
            requestAnimationFrame(() => {
                els.sidebarBody.scrollTop = scrollTop;
                setTimeout(() => {
                    els.sidebarBody.scrollTop = scrollTop;
                    state.restaurandoSidebar = false;
                }, 0);
            });
        }

        function obtenerScrollCalendario() {
            return root.querySelector("[data-cc-day-scroll]");
        }

        function guardarScrollCalendario() {
            const scroll = obtenerScrollCalendario();
            if (!scroll || state.restaurandoCalendario) return;
            state.calendarioScrollLeft = scroll.scrollLeft;
            state.calendarioScrollTop = scroll.scrollTop;
        }

        function restaurarScrollCalendario() {
            const aplicar = () => {
                const scroll = obtenerScrollCalendario();
                if (!scroll) return;
                scroll.scrollLeft = state.calendarioScrollLeft;
                scroll.scrollTop = state.calendarioScrollTop;
            };

            state.restaurandoCalendario = true;
            aplicar();
            requestAnimationFrame(() => {
                aplicar();
                setTimeout(() => {
                    aplicar();
                    state.restaurandoCalendario = false;
                }, 0);
            });
        }

        function renderMiniCalendarios() {
            const cantidad = calcularMiniMeses();
            const base = new Date(state.mesVisibleMini.getFullYear(), state.mesVisibleMini.getMonth(), 1);
            let html = "";
            for (let i = 0; i < cantidad; i++) {
                html += miniMesHtml(addMonths(base, i), i, cantidad);
            }
            els.miniMonths.innerHTML = html;
        }

        function miniMesHtml(fechaMes, index = 0, totalMeses = 1) {
            const y = fechaMes.getFullYear();
            const m = fechaMes.getMonth();
            const primerDia = new Date(y, m, 1);
            const total = new Date(y, m + 1, 0).getDate();
            const offset = (primerDia.getDay() + 6) % 7;
            const actividad = fechasConActividad();
            const celdas = [];

            ["L", "M", "X", "J", "V", "S", "D"].forEach(d => {
                celdas.push(`<div class="cc-mini-weekday text-muted fw-semibold">${d}</div>`);
            });

            for (let i = 0; i < offset; i++) celdas.push(`<span></span>`);

            for (let dia = 1; dia <= total; dia++) {
                const fecha = new Date(y, m, dia);
                const fechaIso = iso(fecha);
                const esActual = fechaIso === iso(state.fechaActual);
                const seleccionado = state.fechasSeleccionadas.has(fechaIso);
                const tieneActividad = actividad.has(fechaIso);
                celdas.push(`
        <button type="button" class="cc-mini-day ${esActual ? "cc-current" : ""} ${seleccionado ? "cc-selected" : ""} ${tieneActividad ? "fw-bold border border-secundary" : ""}" data-cc-mini-date="${fechaIso}" title="${fechaIso}">
          ${dia}
        </button>`);
            }

            return `
      <div class="cc-mini-month border rounded-2 p-1 bg-body">
        <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
          ${index === 0
                ? `<button type="button" class="btn btn-sm btn-outline-secondary cc-mini-nav" data-cc-prev-mini-month title="Mes anterior">&lsaquo;</button>`
                : `<span class="cc-mini-nav"></span>`}

            <div class="text-center fw-semibold text-capitalize flex-fill">${nombreMes(fechaMes)} ${y}</div>

            ${index === totalMeses - 1
                ? `<button type="button" class="btn btn-sm btn-outline-secondary cc-mini-nav" data-cc-next-mini-month title="Mes siguiente">&rsaquo;</button>`
                : `<span class="cc-mini-nav"></span>`}
        </div>
        <div class="cc-mini-grid">${celdas.join("")}</div>
      </div>`;
        }

        function calcularMiniMeses() {
            const caja = els.miniMonths.closest(".cc-mini-cal");
            const ancho = Math.max(130, caja.clientWidth || configCalendario.sidebarInicialPx);
            const alto = Math.max(120, caja.clientHeight || 180);
            const porAncho = Math.max(1, Math.floor(ancho / 145));
            const porAlto = Math.max(1, Math.floor(alto / 145));
            return clamp(porAncho * porAlto, 1, configCalendario.miniMesesMax);
        }

        /* ============================================================
           VISTA DIARIA
           ============================================================ */
        function renderVistaDia() {
            guardarScrollCalendario();
            const fechasVista = Array.from(state.fechasSeleccionadas).sort();

            const columnas = state.columnas.flatMap(col =>
                fechasVista.map(fechaIso => ({
                    ...col,
                    fechaIso,
                    id: `${col.id}-${fechaIso}`
                }))
            );
            state.columnasDia = columnas;
            const slots = obtenerSlots();
            const cssCols = `${configCalendario.anchoHoraPx}px repeat(${Math.max(columnas.length, 1)}, minmax(${obtenerAnchoColumna()}px, 1fr))`;
            const minWidth = configCalendario.anchoHoraPx + Math.max(columnas.length, 1) * obtenerAnchoColumna();
            const gridStyle = `--cc-grid-cols:${cssCols};--cc-grid-min-w:${minWidth}px;--cc-slots:${slots.length};`;

            if (!columnas.length) {
                els.dayView.innerHTML = `
        <div class="h-100 d-flex align-items-center justify-content-center text-muted">
          Selecciona al menos una agenda o profesional.
        </div>`;
                return;
            }

            const header = `
      <div class="cc-day-head" style="${gridStyle}">
        <div class="cc-corner bg-light border-end border-bottom d-flex align-items-center justify-content-center text-muted">Hora</div>
        ${columnas.map(col => {
                const fecha = parseDate(col.fechaIso || iso(state.fechaActual));

                return `
                <div class="cc-col-head bg-light border-bottom px-1 py-1 overflow-hidden" style="height:55px;">
                <div class="text-center fw-semibold border-bottom mb-1"
                    style="height:15px;line-height:13px;font-size:.62rem;">
                    ${fecha.getDate()} ${nombreMes(fecha)}
                </div>

                <div class="d-flex align-items-center gap-1 min-w-0">
                    <span class="cc-color-dot" style="background:${col.color}"></span>
                    <span class="fw-semibold text-truncate">${escapeHtml(col.nombre)}</span>
                </div>

                <div class="text-muted text-truncate" style="font-size:.66rem">${escapeHtml(col.subtitulo)}</div>
                </div>`;
            }).join("")}
      </div>`;

            const timeCol = `
      <div class="cc-time-col bg-body-tertiary border-end">
        ${slots.map(slot => `<div class="cc-time-cell text-end text-muted">${slot.etiqueta}</div>`).join("")}
      </div>`;

            const columnasHtml = columnas.map((col, index) => columnaDiaHtml(col, index, slots)).join("");

            els.dayView.innerHTML = `
	      <div class="cc-day-scroll h-100" data-cc-day-scroll>
	        ${header}
        <div class="cc-day-grid" style="${gridStyle}">
          ${timeCol}
          ${columnasHtml}
        </div>
	      </div>`;

            if (state.selection) renderSeleccion();
            restaurarScrollCalendario();
        }

        function columnaDiaHtml(col, index, slots) {
            const fechaDia = col.fechaIso || iso(state.fechaActual);
            const citasCol = citasFiltradas()
                .filter(cita => cita.fecha === fechaDia && citaPerteneceAColumna(cita, col))
                .sort((a, b) => timeToMinutes(a.horaInicio) - timeToMinutes(b.horaInicio));

            const slotsHtml = slots.map(slot => `
      <button type="button" class="cc-slot" data-cc-slot data-col-index="${index}" data-minutes="${slot.minutos}" aria-label="Crear cita a las ${slot.etiqueta}"></button>`).join("");
            const fueraHorarioHtml = bloquesFueraHorarioHtml(col.profesionalId, fechaDia);

            // Divide horizontalmente las citas que se solapan dentro de la misma columna.
            // Tiene en cuenta la altura minima visual, asi una cita corta no tapa a la siguiente.
            const layoutSolapes = calcularLayoutSolapes(citasCol);
            const citasHtml = citasCol.map(cita => citaHtml(cita, layoutSolapes.get(cita.id))).join("");

            return `
      <div class="cc-column" data-cc-column data-col-index="${index}">
        <div class="cc-slot-list">${slotsHtml}</div>
        ${fueraHorarioHtml}
        ${citasHtml}
      </div>`;
        }

        function bloquesFueraHorarioHtml(profesionalId, fechaIso) {
            const tramos = obtenerTramosProfesionalFecha(profesionalId, fechaIso);
            const inicioDia = timeToMinutes(configCalendario.horaInicio);
            const finDia = timeToMinutes(configCalendario.horaFin);
            if (profesionalEnVacaciones(profesionalId, fechaIso)) {
                return bloqueFueraHorarioHtml(inicioDia, finDia).replaceAll("FUERA HORARIO", "VACACIONES");
            }
            let cursor = inicioDia;
            const bloques = [];

            tramos
                .map(t => ({inicio: Math.max(t.inicio, inicioDia), fin: Math.min(t.fin, finDia)}))
                .filter(t => t.fin > t.inicio)
                .sort((a, b) => a.inicio - b.inicio)
                .forEach(t => {
                    if (cursor < t.inicio) bloques.push(bloqueFueraHorarioHtml(cursor, t.inicio));
                    cursor = Math.max(cursor, t.fin);
                });

            if (cursor < finDia) bloques.push(bloqueFueraHorarioHtml(cursor, finDia));
            return bloques.join("");
        }

        function bloqueFueraHorarioHtml(inicio, fin) {
            const duracion = fin - inicio;
            const top = minutosATop(inicio);
            const alto = Math.max(duracionAAlto(duracion), configCalendario.altoMinimoCitaPx);
            return `
      <div class="cc-out-hours d-flex flex-column align-items-center justify-content-center text-muted small"
           title="FUERA HORARIO\n${minutesToTime(inicio)} - ${duracion} min"
           style="top:${top}px;height:${alto}px;">
        <span class="fw-semibold">FUERA HORARIO</span>
        <span>${minutesToTime(inicio)} - ${duracion} min</span>
      </div>`;
        }

        function citaHtml(cita, layout = null) {
            const inicio = timeToMinutes(cita.horaInicio);
            const fin = timeToMinutes(cita.horaFin);
            const top = minutosATop(inicio);
            const altoReal = duracionAAlto(fin - inicio);
            const altoVisual = Math.max(altoReal, configCalendario.altoMinimoCitaPx);
            const corta = altoReal < 34;
            const agenda = buscarAgenda(cita.agendaId);
            const pro = buscarProfesional(cita.agendaId, cita.profesionalId);
            const estado = buscarEstado(cita.estado) || {nombre: cita.estado || "Sin estado", color: "#e5e7eb"};
            const bg = cita.bloqueo ? configCalendario.fondoBloqueo : (estado.color || "#e5e7eb");
            const colorTexto = cita.bloqueo ? configCalendario.colorTextoBloqueo : colorLegible(bg);
            const colorFranja = pro?.color || agenda?.color || "#94a3b8";
            const espera = cita.estado === "Sala-espera" && cita.tiempoEspera ? ` - Espera: ${formatearTiempoEspera(cita.tiempoEspera)}` : "";
            const tratamiento = cita.descripcionPrimerDetalle;
            const mostrarTratamientoSeparado = tratamiento && altoReal >= 44;
            const textoPrincipal = tratamiento && !mostrarTratamientoSeparado ? `${tratamiento} - ${cita.paciente}` : cita.paciente;
            const tituloTratamiento = tratamiento ? `\nTratamiento: ${tratamiento}` : "";
            const turnoActivo = turnoActivoCita(cita);
            const tituloTurno = turnoActivo ? `Turno ${turnoActivo}\n` : "";
            const titulo = `${tituloTurno}${cita.paciente}${tituloTratamiento}\n${estado.nombre}\n${cita.horaInicio} - ${duracionCita(cita)} min${cita.tieneBono === "s" ? " - Bono" : ""}${espera}`;
            const laneCount = Math.max(1, layout?.laneCount || 1);
            const laneIndex = Math.max(0, layout?.laneIndex || 0);
            const laneWidth = 100 / laneCount;
            const laneLeft = laneIndex * laneWidth;
            const solapada = laneCount > 1;
            const posicion = `left:calc(${laneLeft}% + 3px);width:calc(${laneWidth}% - 5px);right:auto;`;

            return `
      <div class="cc-event rounded-2 border shadow-sm px-1 py-1 ${corta ? "cc-short" : ""} ${solapada ? "cc-overlap" : ""} ${cita.bloqueo ? "cc-blocked" : ""}" data-cc-event-id="${cita.id}"
           title="${escapeHtml(titulo)}"
           style="top:${top}px;height:${altoVisual}px;${posicion}background:${bg};color:${colorTexto};border-left:4px solid ${colorFranja};">
        <span class="cc-event-main fw-semibold">
          ${iconosCitaHtml(cita)}
          ${escapeHtml(textoPrincipal)}
        </span>
        ${mostrarTratamientoSeparado ? `<span class="cc-event-treatment">${escapeHtml(tratamiento)}</span>` : ""}
        <span class="cc-event-sub">${escapeHtml(estado.nombre)} - ${cita.horaInicio} - duracion ${duracionCita(cita)}</span>
        ${cita.bloqueo ? "" : '<span class="cc-event-resize" data-cc-event-resize></span>'}
      </div>`;
        }

        function iconosCitaHtml(cita) {
            if (cita.bloqueo) return "";
            const partes = [];
            const turnoActivo = turnoActivoCita(cita);
            if (turnoActivo) {
                partes.push(`<span class="cc-turno-badge" title="Turno">${escapeHtml(turnoActivo)}</span>`);
            }
            if (cita.tieneBono === "s") {
                partes.push('<i class="fa-solid fa-ticket" title="Tiene bono"></i>');
            }
            if (cita.estado === "Sala-espera") {
                partes.push(`<i class="fa-solid fa-hourglass-half" title="Sala de espera"></i><span class="cc-wait-badge" title="Tiempo de espera">${escapeHtml(formatearTiempoEspera(cita.tiempoEspera))}</span>`);
            }
            if (cita.estado === "En-consulta") {
                partes.push('<i class="fa-solid fa-user-doctor" title="En consulta"></i>');
            }
            if (cita.cobrada === "s") {
                partes.push('<i class="fa-solid fa-money-bill-wave" title="Cita cobrada"></i>');
            }
            return partes.length ? `${partes.join(" ")} ` : "";
        }

        // El turno solo se muestra mientras la cita esta en sala de espera o en consulta.
        function turnoActivoCita(cita) {
            if (cita.bloqueo || !cita.turno) return "";
            return cita.estado === "Sala-espera" || cita.estado === "En-consulta" ? cita.turno : "";
        }

        function formatearTiempoEspera(valor) {
            if (!valor) return "";
            const partes = String(valor).split(":");
            if (partes.length >= 2) {
                const horas = parseInt(partes[0], 10) || 0;
                const minutos = parseInt(partes[1], 10) || 0;
                const totalMin = horas * 60 + minutos;
                if (totalMin >= 60) return `${Math.floor(totalMin / 60)}:${String(totalMin % 60).padStart(2, "0")} h`;
                return `${totalMin} min`;
            }
            return String(valor);
        }

        function calcularLayoutSolapes(citasCol) {
            const resultado = new Map();
            if (!citasCol.length) return resultado;

            const items = citasCol.map(cita => {
                const inicio = timeToMinutes(cita.horaInicio);
                const fin = timeToMinutes(cita.horaFin);
                const top = minutosATop(inicio);
                const altoReal = duracionAAlto(fin - inicio);
                return {
                    cita,
                    inicio,
                    fin,
                    top,
                    bottom: top + Math.max(altoReal, configCalendario.altoMinimoCitaPx),
                    laneIndex: 0,
                    laneCount: 1
                };
            }).sort((a, b) => a.top - b.top || a.bottom - b.bottom || a.cita.id - b.cita.id);

            let grupo = [];
            let finGrupo = -Infinity;

            items.forEach(item => {
                if (!grupo.length || item.top < finGrupo - 0.5) {
                    grupo.push(item);
                    finGrupo = Math.max(finGrupo, item.bottom);
                } else {
                    distribuirGrupoSolapado(grupo, resultado);
                    grupo = [item];
                    finGrupo = item.bottom;
                }
            });

            distribuirGrupoSolapado(grupo, resultado);
            return resultado;
        }

        function distribuirGrupoSolapado(grupo, resultado) {
            if (!grupo.length) return;
            const carriles = [];

            grupo.forEach(item => {
                let carril = carriles.findIndex(finCarril => finCarril <= item.top + 0.5);
                if (carril === -1) {
                    carril = carriles.length;
                    carriles.push(item.bottom);
                } else {
                    carriles[carril] = item.bottom;
                }
                item.laneIndex = carril;
            });

            const totalCarriles = Math.max(1, carriles.length);
            grupo.forEach(item => {
                resultado.set(item.cita.id, {
                    laneIndex: item.laneIndex,
                    laneCount: totalCarriles
                });
            });
        }

        /* ============================================================
           VISTA MENSUAL
           ============================================================ */
        function renderVistaMes() {
            const fecha = state.mesVisibleVista;
            const y = fecha.getFullYear();
            const m = fecha.getMonth();
            const primerDia = new Date(y, m, 1);
            const total = new Date(y, m + 1, 0).getDate();
            const offset = (primerDia.getDay() + 6) % 7;
            const actividad = resumenActividadMes(y, m);
            const celdas = [];

            ["Lunes", "Martes", "Miercoles", "Jueves", "Viernes", "Sabado", "Domingo"].forEach(d => {
                celdas.push(`<div class="fw-semibold text-center text-muted small py-1">${d}</div>`);
            });

            for (let i = 0; i < offset; i++) celdas.push(`<div class="cc-month-cell border rounded-2 bg-body-tertiary opacity-50"></div>`);

            for (let dia = 1; dia <= total; dia++) {
                const f = new Date(y, m, dia);
                const fIso = iso(f);
                const totalDia = actividad.get(fIso) || 0;
                const actual = fIso === iso(state.fechaActual);
                const seleccionado = state.fechasSeleccionadas.has(fIso);
                celdas.push(`
        <button type="button" class="cc-month-cell border rounded-2 bg-body text-start p-1 ${actual ? "border-primary" : ""} ${seleccionado ? "cc-selected" : ""}" data-cc-month-date="${fIso}">
          <div class="d-flex align-items-center justify-content-between gap-1">
            <span class="fw-semibold">${dia}</span>
            ${totalDia ? `<span class="badge text-bg-primary rounded-pill">${totalDia}</span>` : ""}
          </div>
          <div class="mt-1 small text-muted">${totalDia ? "Citas / actividad" : "Sin actividad"}</div>
          ${totalDia ? `<div class="d-flex gap-1 mt-1"><span class="cc-month-badge bg-success"></span><span class="cc-month-badge bg-warning"></span></div>` : ""}
        </button>`);
            }

            els.monthView.innerHTML = `
      <div class="d-flex align-items-center justify-content-between mb-2">
       <div class="d-flex align-items-center justify-content-between position-relative mx-auto"
     style="width:280px;">

  <button type="button"
          class="btn btn-sm btn-outline-secondary cc-btn-icon"
          data-cc-prev-month
          title="Mes anterior">
    &lsaquo;
  </button>

  <h6 class="m-0 text-capitalize position-absolute start-50 translate-middle-x text-center"
      style="width:180px;">
    ${nombreMes(fecha)} ${y}
  </h6>

  <button type="button"
          class="btn btn-sm btn-outline-secondary cc-btn-icon"
          data-cc-next-month
          title="Mes siguiente">
    &rsaquo;
  </button>

</div>
        <span class="text-muted small">Ctrl para varios dias. Shift para rango.</span>
      </div>
      <div class="cc-month-grid">${celdas.join("")}</div>`;
        }

        /* ============================================================
           EVENTOS
           ============================================================ */
        function enlazarEventos() {
            root.addEventListener("click", onClickRoot);
            root.addEventListener("change", onChangeRoot);
            root.addEventListener("pointerdown", onPointerDownRoot);
            root.addEventListener("contextmenu", onContextMenuRoot);

            root.querySelector("[data-cc-sidebar-resizer]").addEventListener("pointerdown", iniciarResizeSidebar);
        }

        function onContextMenuRoot(event) {
            const citaEl = event.target.closest("[data-cc-event-id]");
            if (!citaEl) return;
            event.preventDefault();
            const cita = buscarCita(Number(citaEl.dataset.ccEventId));
            if (cita) mostrarMenuCita(event, cita);
        }

        function mostrarMenuCita(event, cita) {
            cerrarMenuContextual();

            const menu = document.createElement("div");
            menu.id = "calendar-context-menu";
            menu.className = "bg-body border rounded-2 shadow";
            menu.style.position = "fixed";
            menu.style.zIndex = "99999";
            menu.style.width = "205px";
            menu.style.padding = "6px 0";

            const addItem = (label, fn, danger = false) => {
                const item = document.createElement("button");
                item.type = "button";
                item.className = `dropdown-item small ${danger ? "text-danger" : ""}`;
                item.textContent = label;
                item.onclick = () => {
                    fn();
                    cerrarMenuContextual();
                };
                menu.appendChild(item);
            };

            if (cita.bloqueo) {
                if (puedeBorrarBloqueo) addItem("Desbloquear", () => eliminarCita(cita.id), true);
                addItem("Programar", () => modalEditarBloqueo(cita.id));
            } else {
                addItem("Editar", () => modalEditarCita(cita.id));
                if (puedeBorrarCita) addItem("Eliminar", () => eliminarCita(cita.id), true);
                if (cita.movilCliente) {
                    addItem("Enviar WhatsApp", () => {
                        window.open(`citas/body_elegir_plantilla_whatsapp.php?telefono=${cita.movilCliente}&id_cita=${cita.id}`, "_blank", "width=650,height=100");
                    });
                }
                menu.appendChild(estadoMenu(cita));
            }

            document.body.appendChild(menu);
            const rect = menu.getBoundingClientRect();
            menu.style.left = `${clamp(event.clientX, 8, window.innerWidth - rect.width - 8)}px`;
            menu.style.top = `${clamp(event.clientY, 8, window.innerHeight - rect.height - 8)}px`;
            setTimeout(() => document.addEventListener("mousedown", cerrarMenuSiClickFuera), 0);
        }

        function estadoMenu(cita) {
            const wrap = document.createElement("div");
            wrap.className = "px-3 py-2 border-top";
            const select = document.createElement("select");
            select.className = "form-select form-select-sm";
            select.innerHTML = configCalendario.estados.map(estado => `<option value="${estado.id}" ${estado.id === cita.estado ? "selected" : ""}>${estado.nombre}</option>`).join("");
            select.onchange = () => {
                cambiarEstadoCita(cita.id, select.value);
                if (select.value === "Cancelada") mostrarSelectorMotivoCancelacion(wrap, cita);
            };
            wrap.appendChild(select);
            if (cita.estado === "Cancelada") mostrarSelectorMotivoCancelacion(wrap, cita);
            return wrap;
        }

        function mostrarSelectorMotivoCancelacion(wrap, cita) {
            let select = wrap.querySelector("[data-cc-motivo-cancelacion]");
            if (select) return;
            select = document.createElement("select");
            select.className = "form-select form-select-sm mt-2";
            select.dataset.ccMotivoCancelacion = "1";
            select.innerHTML = '<option value="">Motivo...</option>';
            $.getJSON("calendario/acciones/obtener_motivos_cancelacion.php").done(motivos => {
                motivos.forEach(motivo => {
                    const option = document.createElement("option");
                    option.value = motivo.id;
                    option.textContent = motivo.descripcion;
                    option.selected = String(motivo.id) === String(cita.idMotivoCancelacion || "");
                    select.appendChild(option);
                });
            });
            select.onchange = () => cambiarMotivoCancelacion(cita.id, select.value);
            wrap.appendChild(select);
        }

        function cerrarMenuSiClickFuera(event) {
            const menu = document.getElementById("calendar-context-menu");
            if (menu && !menu.contains(event.target)) cerrarMenuContextual();
        }

        function cerrarMenuContextual() {
            document.removeEventListener("mousedown", cerrarMenuSiClickFuera);
            document.getElementById("calendar-context-menu")?.remove();
        }

        function onClickRoot(event) {
            const miniDate = event.target.closest("[data-cc-mini-date]");
            if (miniDate) {
                seleccionarFechaCalendario(miniDate.dataset.ccMiniDate, event);
                return;
            }
            const toggleCentro = event.target.closest("[data-cc-toggle-centro]");
            if (toggleCentro) {
                const id = Number(toggleCentro.dataset.ccToggleCentro);
                if (state.arbolAbierto.centros.has(id)) state.arbolAbierto.centros.delete(id);
                else state.arbolAbierto.centros.add(id);
                renderFiltros();
                return;
            }

            const toggleAgenda = event.target.closest("[data-cc-toggle-agenda]");
            if (toggleAgenda) {
                const id = Number(toggleAgenda.dataset.ccToggleAgenda);
                if (state.arbolAbierto.agendas.has(id)) state.arbolAbierto.agendas.delete(id);
                else state.arbolAbierto.agendas.add(id);
                renderFiltros();
                return;
            }

            const monthDate = event.target.closest("[data-cc-month-date]");
            if (monthDate) {
                seleccionarFechaCalendario(monthDate.dataset.ccMonthDate, event);
                return;
            }

            const viewBtn = event.target.closest("[data-cc-view]");
            if (viewBtn) {
                state.vistaActual = viewBtn.dataset.ccView;
                cerrarPanelRapido();
                renderTodo();
                return;
            }

            if (event.target.closest(".cc-toggle-sidebar")) {
                root.classList.toggle("cc-collapsed");
                setTimeout(() => {
                    actualizarAnchoColumnas();
                    renderVistaActual();
                }, 0);
                return;
            }

            if (event.target.closest("[data-cc-prev-mini-month]")) return cambiarMiniMes(-1);
            if (event.target.closest("[data-cc-next-mini-month]")) return cambiarMiniMes(1);
            const prevMonth = event.target.closest("[data-cc-prev-month]");
            if (prevMonth) return cambiarMes(-1, prevMonth.dataset.ccMonthBase);
            const nextMonth = event.target.closest("[data-cc-next-month]");
            if (nextMonth) return cambiarMes(1, nextMonth.dataset.ccMonthBase);
            if (event.target.closest("[data-cc-prev-day]")) return cambiarDia(-1);
            if (event.target.closest("[data-cc-next-day]")) return cambiarDia(1);
            if (event.target.closest("[data-cc-prev-active]")) return irActividad(-1);
            if (event.target.closest("[data-cc-next-active]")) return irActividad(1);
            if (event.target.closest("[data-cc-today]")) {

                const hoy = new Date();

                state.fechaActual = hoy;

                state.mesVisibleMini = new Date(
                    hoy.getFullYear(),
                    hoy.getMonth(),
                    1
                );

                state.mesVisibleVista = new Date(
                    hoy.getFullYear(),
                    hoy.getMonth(),
                    1
                );

                seleccionarSoloFecha(iso(hoy));

                cerrarPanelRapido();
                renderTodo();
                return;
            }

            if (event.target.closest("[data-cc-open-active]")) {
                const citasActividad = citasDesdeHoy();
                seleccionarAgendasConActividad(citasActividad);
                guardarFiltrosAgenda();

                const fechasActividad = [...new Set(citasActividad.map(cita => cita.fecha))].sort();

                if (fechasActividad.length) {
                    state.fechasSeleccionadas = new Set(fechasActividad);
                    state.fechaActual = parseDate(fechasActividad[0]);
                    state.ultimaFechaSeleccionada = fechasActividad[0];

                    state.mesVisibleMini = new Date(
                        state.fechaActual.getFullYear(),
                        state.fechaActual.getMonth(),
                        1
                    );

                    state.mesVisibleVista = new Date(
                        state.fechaActual.getFullYear(),
                        state.fechaActual.getMonth(),
                        1
                    );
                }

                cerrarPanelRapido();
                renderTodo();
                return;
            }

            if (event.target.closest("[data-cc-assign-selected]")) {
                agendarSeleccionActual();
                return;
            }

            if (event.target.closest("[data-cc-block-selected]")) {
                bloquearSeleccionActual();
                return;
            }

            if (event.target.closest("[data-cc-clear-filters]")) {
                vaciarFiltros();
                guardarFiltrosAgenda();
                cerrarPanelRapido();
                renderTodo();
                return;
            }

            if (event.target.closest("[data-cc-quick-close]")) {
                cerrarPanelRapido();
                return;
            }

            if (event.target.closest("[data-cc-q-save]")) {
                guardarPanelRapido();
                return;
            }

            if (event.target.closest("[data-cc-q-block]")) {
                bloquearPanelRapido();
                return;
            }

            if (event.target.closest("[data-cc-q-delete]")) {
                eliminarCitaPanel();
                return;
            }
        }

        function onChangeRoot(event) {
            const filtro = event.target.closest("[data-cc-filter]");
            if (filtro) {
                cambiarFiltro(filtro);
                cerrarPanelRapido();
                state.columnas = obtenerColumnasVisibles();
                actualizarAnchoColumnas();
                sincronizarCheckboxes();
                renderMiniCalendarios();
                renderBarraSuperior();
                renderVistaActual();
                guardarFiltrosAgenda();
            }
        }

        function onPointerDownRoot(event) {
            if (event.button !== 0) return;

            const resizeHandle = event.target.closest("[data-cc-event-resize]");
            if (resizeHandle) {
                iniciarResizeCita(event, resizeHandle.closest("[data-cc-event-id]"));
                return;
            }

            const citaEl = event.target.closest("[data-cc-event-id]");
            if (citaEl) {
                iniciarArrastreCita(event, citaEl);
                return;
            }

            const slot = event.target.closest("[data-cc-slot]");
            if (slot) {
                iniciarSeleccionHueco(event, slot);
            }
        }

        /* ============================================================
           SELECCION DE HUECOS PARA CREAR CITA
           ============================================================ */
        function iniciarSeleccionHueco(event, slot) {
            event.preventDefault();
            const colIndex = Number(slot.dataset.colIndex);
            const inicio = Number(slot.dataset.minutes);
            state.selection = {
                colIndex,
                anchorMin: inicio,
                startMin: inicio,
                endMin: Math.min(inicio + configCalendario.duracionNuevaCitaMinutos, timeToMinutes(configCalendario.horaFin)),
                moved: false,
                x: event.clientX,
                y: event.clientY
            };
            renderSeleccion();

            window.addEventListener("pointermove", moverSeleccionHueco);
            window.addEventListener("pointerup", terminarSeleccionHueco, {once: true});
        }

        function moverSeleccionHueco(event) {
            if (!state.selection) return;
            const colEl = obtenerColumnaEl(state.selection.colIndex);
            if (!colEl) return;

            state.selection.moved = state.selection.moved || Math.abs(event.clientY - state.selection.y) > 4;
            const currentMin = pointerAMinutos(event, colEl, "floor");
            const a = state.selection.anchorMin;
            const b = currentMin;
            state.selection.startMin = Math.min(a, b);
            state.selection.endMin = Math.max(a, b) + configCalendario.duracionHuecoMinutos;
            state.selection.endMin = clamp(state.selection.endMin, state.selection.startMin + configCalendario.duracionHuecoMinutos, timeToMinutes(configCalendario.horaFin));
            renderSeleccion();
        }

        function terminarSeleccionHueco(event) {
            window.removeEventListener("pointermove", moverSeleccionHueco);
            if (!state.selection) return;

            if (!state.selection.moved) {
                state.selection.endMin = Math.min(state.selection.startMin + configCalendario.duracionNuevaCitaMinutos, timeToMinutes(configCalendario.horaFin));
            }

            renderSeleccion();
            renderBarraSuperior();
        }

        function renderSeleccion() {
            root.querySelectorAll(".cc-selection").forEach(el => el.remove());
            if (!state.selection) return;
            const colEl = obtenerColumnaEl(state.selection.colIndex);
            if (!colEl) return;
            const div = document.createElement("div");
            div.className = "cc-selection d-flex align-items-start px-1 small text-primary fw-semibold";
            div.style.top = `${minutosATop(state.selection.startMin)}px`;
            div.style.height = `${Math.max(duracionAAlto(state.selection.endMin - state.selection.startMin), configCalendario.altoMinimoCitaPx)}px`;
            div.textContent = `${minutesToTime(state.selection.startMin)}-${minutesToTime(state.selection.endMin)}`;
            colEl.appendChild(div);
        }

        function citaDesdeSeleccionActual() {
            if (!state.selection) return null;
            const columna = state.columnasDia[state.selection.colIndex] || state.columnas[state.selection.colIndex];
            if (!columna) return null;
            return {
                fecha: columna.fechaIso || iso(state.fechaActual),
                horaInicio: minutesToTime(state.selection.startMin),
                horaFin: minutesToTime(state.selection.endMin),
                centroId: columna.centroId,
                agendaId: columna.agendaId,
                profesionalId: profesionalPorDefecto(columna),
                titulo: "Consulta",
                paciente: "Paciente sin asignar",
                estado: "Agendada",
                color: ""
            };
        }

        function agendarSeleccionActual() {
            const nueva = citaDesdeSeleccionActual();
            if (!nueva) {
                alert("No hay una seleccion pendiente para agendar.");
                return;
            }
            if (!validarHorarioCita(nueva)) return;

            crearCitaServidor(nueva).done(response => {
                if (response.success) {
                    limpiarSeleccionActual();
                    refrescarCitas();
                    modalEditarCita(response.id);
                } else {
                    alert(response.message || "Error al crear la cita.");
                }
            });
        }

        function bloquearSeleccionActual() {
            const bloqueo = citaDesdeSeleccionActual();
            if (!bloqueo) {
                alert("No hay una seleccion pendiente para bloquear.");
                return;
            }
            if (!validarHorarioCita(bloqueo)) return;

            crearBloqueoServidor(bloqueo).done(response => {
                if (response.success) {
                    limpiarSeleccionActual();
                    refrescarCitas();
                }
            });
        }

        function limpiarSeleccionActual() {
            state.selection = null;
            root.querySelectorAll(".cc-selection").forEach(el => el.remove());
            renderBarraSuperior();
        }

        function validarHorarioCita(cita) {
            if (estaDentroHorario(cita.profesionalId, cita.fecha, timeToMinutes(cita.horaInicio), duracionCita(cita))) return true;
            alert(mensajeHorarioProfesional(cita.profesionalId, cita.fecha));
            return false;
        }

        /* ============================================================
           ARRASTRAR CITAS
           ============================================================ */
        function iniciarArrastreCita(event, citaEl) {
            event.preventDefault();
            const cita = buscarCita(Number(citaEl.dataset.ccEventId));
            if (!cita) return;

            const rect = citaEl.getBoundingClientRect();
            state.drag = {
                citaId: cita.id,
                startX: event.clientX,
                startY: event.clientY,
                offsetY: event.clientY - rect.top,
                duration: timeToMinutes(cita.horaFin) - timeToMinutes(cita.horaInicio),
                moved: false,
                targetColIndex: null,
                targetStartMin: null
            };

            citaEl.classList.add("cc-moving");
            window.addEventListener("pointermove", moverCita);
            window.addEventListener("pointerup", terminarArrastreCita, {once: true});
        }

        function moverCita(event) {
            if (!state.drag) return;
            const distancia = Math.abs(event.clientX - state.drag.startX) + Math.abs(event.clientY - state.drag.startY);
            if (distancia < 4) return;
            state.drag.moved = true;

            const colEl = columnaDesdePunto(event.clientX);
            if (!colEl) return;

            const colIndex = Number(colEl.dataset.colIndex);
            const startMin = pointerAMinutos(event, colEl, "round", state.drag.offsetY);
            const maxStart = timeToMinutes(configCalendario.horaFin) - state.drag.duration;
            state.drag.targetColIndex = colIndex;
            state.drag.targetStartMin = clamp(startMin, timeToMinutes(configCalendario.horaInicio), maxStart);
            renderDropPreview(colEl, state.drag.targetStartMin, state.drag.duration);
        }

        function terminarArrastreCita(event) {
            window.removeEventListener("pointermove", moverCita);
            root.querySelectorAll(".cc-event.cc-moving").forEach(el => el.classList.remove("cc-moving"));
            limpiarDropPreview();

            if (!state.drag) return;
            const cita = buscarCita(state.drag.citaId);

            if (cita && !state.drag.moved) {
                if (cita.bloqueo) modalEditarBloqueo(cita.id);
                else modalEditarCita(cita.id);
                state.drag = null;
                return;
            }

            if (cita && state.drag.targetColIndex !== null) {
                const anterior = {...cita};
                const columna = state.columnasDia[state.drag.targetColIndex];
                const inicio = state.drag.targetStartMin;
                const fin = inicio + state.drag.duration;
                aplicarColumnaACita(cita, columna);
                cita.fecha = columna.fechaIso || iso(state.fechaActual);
                cita.horaInicio = minutesToTime(inicio);
                cita.horaFin = minutesToTime(fin);
                if (!validarHorarioCita(cita)) {
                    Object.assign(cita, anterior);
                    state.drag = null;
                    renderTodo();
                    return;
                }
                guardarMovimientoCita(cita).fail(() => {
                    Object.assign(cita, anterior);
                    renderTodo();
                });
            }

            state.drag = null;
            renderTodo();
        }

        function renderDropPreview(colEl, inicio, duracion) {
            limpiarDropPreview();
            const div = document.createElement("div");
            div.className = "cc-drop-preview d-flex align-items-start px-1 small text-success fw-semibold";
            div.style.top = `${minutosATop(inicio)}px`;
            div.style.height = `${Math.max(duracionAAlto(duracion), configCalendario.altoMinimoCitaPx)}px`;
            div.textContent = `${minutesToTime(inicio)}-${minutesToTime(inicio + duracion)}`;
            colEl.appendChild(div);
        }

        function limpiarDropPreview() {
            root.querySelectorAll(".cc-drop-preview").forEach(el => el.remove());
        }

        /* ============================================================
           REDIMENSIONAR CITAS
           ============================================================ */
        function iniciarResizeCita(event, citaEl) {
            event.preventDefault();
            event.stopPropagation();
            const cita = buscarCita(Number(citaEl.dataset.ccEventId));
            if (!cita) return;

            state.resize = {
                citaId: cita.id,
                startY: event.clientY,
                inicioMin: timeToMinutes(cita.horaInicio),
                finOriginal: timeToMinutes(cita.horaFin),
                finNuevo: timeToMinutes(cita.horaFin)
            };

            window.addEventListener("pointermove", moverResizeCita);
            window.addEventListener("pointerup", terminarResizeCita, {once: true});
        }

        function moverResizeCita(event) {
            if (!state.resize) return;
            const deltaPx = event.clientY - state.resize.startY;
            const deltaSlots = Math.round(deltaPx / configCalendario.alturaHuecoPx);
            const deltaMin = deltaSlots * configCalendario.duracionHuecoMinutos;
            const minFin = state.resize.inicioMin + configCalendario.duracionHuecoMinutos;
            state.resize.finNuevo = clamp(state.resize.finOriginal + deltaMin, minFin, timeToMinutes(configCalendario.horaFin));

            const citaEl = root.querySelector(`[data-cc-event-id="${state.resize.citaId}"]`);
            if (citaEl) {
                const alto = Math.max(duracionAAlto(state.resize.finNuevo - state.resize.inicioMin), configCalendario.altoMinimoCitaPx);
                citaEl.style.height = `${alto}px`;
                const main = citaEl.querySelector(".cc-event-main");
                if (main) main.textContent = `${minutesToTime(state.resize.inicioMin)}-${minutesToTime(state.resize.finNuevo)}`;
            }
        }

        function terminarResizeCita() {
            window.removeEventListener("pointermove", moverResizeCita);
            if (!state.resize) return;
            const cita = buscarCita(state.resize.citaId);
            if (cita) {
                const anterior = {...cita};
                cita.horaFin = minutesToTime(state.resize.finNuevo);
                if (!validarHorarioCita(cita)) {
                    Object.assign(cita, anterior);
                    state.resize = null;
                    renderTodo();
                    return;
                }
                guardarMovimientoCita(cita).fail(() => {
                    Object.assign(cita, anterior);
                    renderTodo();
                });
            }
            state.resize = null;
            renderTodo();
        }

        /* ============================================================
           PANEL RAPIDO: CREAR, EDITAR, CAMBIAR COLOR
           ============================================================ */
        function abrirPanelCrear(columna, inicioMin, finMin, x, y) {
            state.quick = {modo: "crear", columna, citaId: null};
            els.quickTitle.textContent = "Nueva cita";
            els.qPaciente.value = "";
            els.qTitulo.value = "Consulta";
            els.qInicio.value = minutesToTime(inicioMin);
            els.qFin.value = minutesToTime(finMin);
            els.qEstado.value = "Agendada";
            els.qInfo.textContent = descripcionColumna(columna);
            els.qDelete.classList.add("d-none");
            els.qBlock.classList.remove("d-none");
            mostrarPanel(x, y);
            els.qPaciente.focus();
        }

        function abrirPanelEditar(cita, x, y) {
            const columna = columnaDeCita(cita) || state.columnas[0];
            state.quick = {modo: "editar", columna, citaId: cita.id, bloqueo: !!cita.bloqueo};
            els.quickTitle.textContent = "Editar cita";
            els.qPaciente.value = cita.paciente;
            els.qTitulo.value = cita.titulo;
            els.qInicio.value = cita.horaInicio;
            els.qFin.value = cita.horaFin;
            els.qEstado.value = cita.estado;
            els.qInfo.textContent = `${descripcionColumna(columna)} - ${cita.fecha}`;
            els.qDelete.classList.toggle("d-none", cita.bloqueo ? !puedeBorrarBloqueo : !puedeBorrarCita);
            els.qBlock.classList.add("d-none");
            mostrarPanel(x, y);
        }

        function mostrarPanel(x, y) {
            els.quickPanel.classList.remove("d-none");
            const rect = els.quickPanel.getBoundingClientRect();
            const left = clamp(x + 8, 8, window.innerWidth - rect.width - 8);
            const top = clamp(y + 8, 8, window.innerHeight - rect.height - 8);
            els.quickPanel.style.left = `${left}px`;
            els.quickPanel.style.top = `${top}px`;
        }

        function cerrarPanelRapido() {
            els.quickPanel.classList.add("d-none");
            state.quick = null;
            state.selection = null;
            root.querySelectorAll(".cc-selection").forEach(el => el.remove());
        }

        function guardarPanelRapido() {
            if (!state.quick) return;
            const inicio = clamp(timeToMinutes(els.qInicio.value), timeToMinutes(configCalendario.horaInicio), timeToMinutes(configCalendario.horaFin) - configCalendario.duracionHuecoMinutos);
            let fin = clamp(timeToMinutes(els.qFin.value), inicio + configCalendario.duracionHuecoMinutos, timeToMinutes(configCalendario.horaFin));
            if (fin <= inicio) fin = inicio + configCalendario.duracionHuecoMinutos;

            if (state.quick.modo === "crear") {
                const nueva = {
                    id: null,
                    titulo: els.qTitulo.value.trim() || "Consulta",
                    paciente: els.qPaciente.value.trim() || "Paciente sin nombre",
                    fecha: state.quick.columna.fechaIso || iso(state.fechaActual),
                    horaInicio: minutesToTime(inicio),
                    horaFin: minutesToTime(fin),
                    centroId: state.quick.columna.centroId,
                    agendaId: state.quick.columna.agendaId,
                    profesionalId: profesionalPorDefecto(state.quick.columna),
                    estado: els.qEstado.value
                };
                crearCitaServidor(nueva).done(response => {
                    if (response.success) {
                        cerrarPanelRapido();
                        refrescarCitas();
                        modalEditarCita(response.id);
                    } else {
                        alert(response.message || "Error al crear la cita.");
                    }
                });
                return;
            } else {
                const cita = buscarCita(state.quick.citaId);
                if (cita) {
                    const anterior = {...cita};
                    cita.horaInicio = minutesToTime(inicio);
                    cita.horaFin = minutesToTime(fin);
                    cita.estado = els.qEstado.value;
                    guardarMovimientoCita(cita).fail(() => Object.assign(cita, anterior));
                    cambiarEstadoCita(cita.id, cita.estado);
                }
            }

            cerrarPanelRapido();
            renderTodo();
        }

        function bloquearPanelRapido() {
            if (!state.quick || state.quick.modo !== "crear") return;
            const inicio = clamp(timeToMinutes(els.qInicio.value), timeToMinutes(configCalendario.horaInicio), timeToMinutes(configCalendario.horaFin) - configCalendario.duracionHuecoMinutos);
            let fin = clamp(timeToMinutes(els.qFin.value), inicio + configCalendario.duracionHuecoMinutos, timeToMinutes(configCalendario.horaFin));
            if (fin <= inicio) fin = inicio + configCalendario.duracionHuecoMinutos;

            const bloqueo = {
                fecha: state.quick.columna.fechaIso || iso(state.fechaActual),
                horaInicio: minutesToTime(inicio),
                horaFin: minutesToTime(fin),
                profesionalId: profesionalPorDefecto(state.quick.columna)
            };

            crearBloqueoServidor(bloqueo).done(response => {
                if (response.success) {
                    cerrarPanelRapido();
                    refrescarCitas();
                }
            });
        }

        function eliminarCitaPanel() {
            if (!state.quick || state.quick.modo !== "editar") return;
            eliminarCita(state.quick.citaId);
        }

        function crearCitaServidor(cita) {
            return $.ajax({
                url: "calendario/acciones/crear_cita.php",
                method: "POST",
                dataType: "json",
                data: {
                    fecha: cita.fecha,
                    hora_inicio: cita.horaInicio,
                    id_usuario: cita.profesionalId,
                    duracion: duracionCita(cita)
                }
            }).fail(() => alert("Error al crear la cita en el servidor."));
        }

        function guardarMovimientoCita(cita) {
            return Swal.fire({
                title: "¿Mover la cita?",
                text: "Se cambiará la fecha, hora o profesional de la cita.",
                icon: "question",
                showCancelButton: true,
                confirmButtonText: "Sí, mover",
                cancelButtonText: "Cancelar",
                reverseButtons: true
            }).then(result => {
                if (!result.isConfirmed) {
                    return $.Deferred().reject("cancelado").promise();
                }

                return $.ajax({
                    url: "calendario/acciones/actualizar_cita.php",
                    method: "POST",
                    dataType: "json",
                    data: {
                        id: cita.id,
                        fecha: cita.fecha,
                        hora_inicio: cita.horaInicio,
                        id_usuario: cita.profesionalId,
                        duracion: duracionCita(cita)
                    }
                });
            }).then(response => {
                if (!response.success) {
                    Swal.fire({
                        title: "Error",
                        text: response.message || "No se pudo actualizar la cita.",
                        icon: "error"
                    });

                    return $.Deferred().reject().promise();
                }
                renderTodo();
                return response;
            }).catch(error => {
                // Si el usuario ha cancelado, no mostramos ningún error
                if (error === "cancelado") {
                    return $.Deferred().reject().promise();
                }

                Swal.fire({
                    title: "Error",
                    text: "Error al actualizar la cita en el servidor.",
                    icon: "error"
                });

                return $.Deferred().reject().promise();
            });
        }

        function crearBloqueoServidor(cita) {
            const resultado = $.Deferred();
            Swal.fire({
                title: "Bloquear agenda",
                input: "textarea",
                inputLabel: "Motivo del bloqueo (opcional)",
                inputPlaceholder: "Por ejemplo: reunion, formacion o asuntos personales",
                showCancelButton: true,
                confirmButtonText: "Bloquear",
                cancelButtonText: "Cancelar"
            }).then(respuesta => {
                if (!respuesta.isConfirmed) {
                    resultado.resolve({success: false, cancelado: true});
                    return;
                }
                enviarBloqueoServidor(cita, String(respuesta.value || "").trim())
                    .done(respuestaServidor => resultado.resolve(respuestaServidor))
                    .fail(error => resultado.reject(error));
            });
            return resultado.promise();
        }

        function enviarBloqueoServidor(cita, motivo) {
            return $.ajax({
                url: "calendario/acciones/crear_bloqueo.php",
                method: "POST",
                dataType: "json",
                data: {
                    motivo_bloqueo: motivo, fecha: cita.fecha,
                    hora_inicio: cita.horaInicio,
                    id_usuario: cita.profesionalId,
                    duracion: duracionCita(cita)
                }
            }).done(response => {
                if (!response.success) alert(response.message || "Error al crear el bloqueo.");
            }).fail(() => alert("Error al crear el bloqueo en el servidor."));
        }

        function eliminarCita(id) {
            Swal.fire({
                title: "¿Eliminar cita?",
                text: "Esta acción no se puede deshacer.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, eliminar",
                cancelButtonText: "Cancelar"
            }).then(result => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: "calendario/acciones/eliminar_cita.php",
                    method: "POST",
                    dataType: "json",
                    data: {id}
                })
                    .done(response => {
                        if (response.success) {
                            cerrarPanelRapido();
                            refrescarCitas();
                        } else {
                            alert(response.message || "Error al eliminar la cita.");
                        }
                    })
                    .fail(() => {
                        alert("Error al eliminar la cita en el servidor.");
                    });
            });
        }

        function cambiarEstadoCita(id, estado) {
            return $.ajax({
                url: "calendario/acciones/cambiar_estado_cita.php",
                method: "POST",
                dataType: "json",
                data: {id, estado}
            }).done(response => {
                if (response.success) {
                    refrescarCitas();
                } else {
                    alert(response.message || "Error al cambiar el estado.");
                    refrescarCitas();
                }
            });
        }

        function cambiarMotivoCancelacion(id, idMotivo) {
            return $.ajax({
                url: "calendario/acciones/cambiar_motivo_cancelacion.php",
                method: "POST",
                dataType: "json",
                data: {id, id_motivo: idMotivo}
            }).done(response => {
                if (response.success) refrescarCitas();
                else alert(response.message || "Error al guardar el motivo de cancelacion.");
            });
        }

        function modalEditarCita(id) {
            sessionStorage.setItem("id_cita", id);
            window.open("inicio.php?page=citas/listado", "", "toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1050,height=800");
            sessionStorage.removeItem("id_cita");
            window.onfocus = () => refrescarCitas();
        }

        function modalEditarBloqueo(id) {
            sessionStorage.setItem("id_bloqueo", id);
            window.open("inicio.php?page=citas/listado", "", "toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=900,height=300");
            sessionStorage.removeItem("id_bloqueo");
            window.onfocus = () => refrescarCitas();
        }

        function duracionCita(cita) {
            return Math.max(configCalendario.duracionHuecoMinutos, timeToMinutes(cita.horaFin) - timeToMinutes(cita.horaInicio));
        }

        function cargarOpcionesEstado() {
            els.qEstado.innerHTML = configCalendario.estados.map(estado => `<option value="${estado.id}">${estado.nombre}</option>`).join("");
        }

        // Leyenda de colores de estado bajo la barra superior.
        function renderLeyendaEstados() {
            const leyenda = root.querySelector("[data-cc-leyenda]");
            if (!leyenda) return;
            const items = configCalendario.estados.map(estado =>
                `<span class="cc-leyenda-item"><i style="background:${estado.color}"></i>${escapeHtml(estado.nombre)}</span>`
            );
            items.push(`<span class="cc-leyenda-item"><i style="background:${configCalendario.fondoBloqueo}"></i>Bloqueo</span>`);
            leyenda.innerHTML = items.join("");
        }

        /* ============================================================
           FILTROS
           ============================================================ */
        function seleccionarTodo() {
            centros.forEach(centro => {
                state.filtros.centros.add(centro.id);
                centro.agendas.forEach(agenda => {
                    state.filtros.agendas.add(agenda.id);
                    agenda.profesionales.forEach(pro => state.filtros.profesionales.add(claveProfesional(agenda.id, pro.id)));
                });
            });
        }

        function vaciarFiltros() {
            state.filtros.centros.clear();
            state.filtros.agendas.clear();
            state.filtros.profesionales.clear();
        }

        function seleccionarAgendasConActividad(citasActividad = citas) {
            vaciarFiltros();
            citasActividad.forEach(cita => activarFiltroParaCita(cita));
        }

        function citasDesdeHoy() {
            return citas
                .filter(cita => !cita.bloqueo && fechaIsoValida(cita.fecha) && cita.fecha >= hoyIso)
                .sort((a, b) => a.fecha.localeCompare(b.fecha));
        }

        function activarFiltroParaCita(cita) {
            state.filtros.centros.add(cita.centroId);
            state.filtros.agendas.add(cita.agendaId);
            state.filtros.profesionales.add(claveProfesional(cita.agendaId, cita.profesionalId));
        }

        function cambiarFiltro(input) {
            const tipo = input.dataset.ccFilter;
            const activo = input.checked;
            if (tipo === "centro") cambiarCentro(Number(input.dataset.centroId), activo);
            if (tipo === "agenda") cambiarAgenda(Number(input.dataset.agendaId), activo);
            if (tipo === "profesional") cambiarProfesional(input.dataset.profKey, activo);
        }

        function cambiarCentro(centroId, activo) {
            const centro = buscarCentro(centroId);
            if (!centro) return;
            if (activo) state.filtros.centros.add(centroId);
            else state.filtros.centros.delete(centroId);

            centro.agendas.forEach(agenda => cambiarAgenda(agenda.id, activo, false));
            actualizarPadresFiltro();
        }

        function cambiarAgenda(agendaId, activo, actualizar = true) {
            const datos = buscarAgendaConCentro(agendaId);
            if (!datos) return;
            if (activo) {
                state.filtros.centros.add(datos.centro.id);
                state.filtros.agendas.add(agendaId);
                datos.agenda.profesionales.forEach(pro => state.filtros.profesionales.add(claveProfesional(agendaId, pro.id)));
            } else {
                state.filtros.agendas.delete(agendaId);
                datos.agenda.profesionales.forEach(pro => state.filtros.profesionales.delete(claveProfesional(agendaId, pro.id)));
            }
            if (actualizar) actualizarPadresFiltro();
        }

        function cambiarProfesional(proKey, activo) {
            const [agendaId, profesionalId] = proKey.split(":").map(Number);
            const datos = buscarAgendaConCentro(agendaId);
            if (!datos) return;

            if (activo) {
                state.filtros.centros.add(datos.centro.id);
                state.filtros.agendas.add(agendaId);
                state.filtros.profesionales.add(claveProfesional(agendaId, profesionalId));
            } else {
                state.filtros.profesionales.delete(claveProfesional(agendaId, profesionalId));
            }
            actualizarPadresFiltro();
        }

        function actualizarPadresFiltro() {
            centros.forEach(centro => {
                centro.agendas.forEach(agenda => {
                    const algunPro = agenda.profesionales.some(pro => state.filtros.profesionales.has(claveProfesional(agenda.id, pro.id)));
                    if (algunPro) state.filtros.agendas.add(agenda.id);
                    else state.filtros.agendas.delete(agenda.id);
                });
                const algunaAgenda = centro.agendas.some(agenda => state.filtros.agendas.has(agenda.id));
                if (algunaAgenda) state.filtros.centros.add(centro.id);
                else state.filtros.centros.delete(centro.id);
            });
        }

        function sincronizarCheckboxes() {
            root.querySelectorAll("[data-cc-filter='centro']").forEach(input => {
                const centro = buscarCentro(Number(input.dataset.centroId));
                const agendas = centro.agendas.map(a => a.id);
                const seleccionadas = agendas.filter(id => state.filtros.agendas.has(id));
                input.checked = seleccionadas.length === agendas.length;
                input.indeterminate = seleccionadas.length > 0 && seleccionadas.length < agendas.length;
            });

            root.querySelectorAll("[data-cc-filter='agenda']").forEach(input => {
                const agendaId = Number(input.dataset.agendaId);
                const agenda = buscarAgenda(agendaId);
                const keys = agenda.profesionales.map(pro => claveProfesional(agendaId, pro.id));
                const seleccionadas = keys.filter(key => state.filtros.profesionales.has(key));
                input.checked = seleccionadas.length === keys.length;
                input.indeterminate = seleccionadas.length > 0 && seleccionadas.length < keys.length;
            });

            root.querySelectorAll("[data-cc-filter='profesional']").forEach(input => {
                input.checked = state.filtros.profesionales.has(input.dataset.profKey);
                input.indeterminate = false;
            });
        }

        /* ============================================================
           COLUMNAS, MOVIMIENTOS Y ACTIVIDAD
           ============================================================ */
        function obtenerColumnasVisibles() {
            const columnas = [];
            centros.forEach(centro => {
                if (!state.filtros.centros.has(centro.id)) return;
                centro.agendas.forEach(agenda => {
                    if (!state.filtros.agendas.has(agenda.id)) return;
                    if (configCalendario.columnasPor === "profesional") {
                        agenda.profesionales.forEach(pro => {
                            if (!state.filtros.profesionales.has(claveProfesional(agenda.id, pro.id))) return;
                            columnas.push({
                                id: `p-${agenda.id}-${pro.id}`,
                                tipo: "profesional",
                                centroId: centro.id,
                                agendaId: agenda.id,
                                profesionalId: pro.id,
                                nombre: pro.nombre,
                                subtitulo: agenda.nombre,
                                color: pro.color
                            });
                        });
                    } else {
                        agenda.profesionales.forEach(pro => {
                            if (!state.filtros.profesionales.has(claveProfesional(agenda.id, pro.id))) return;
                            columnas.push({
                                id: `a-${agenda.id}-${pro.id}`,
                                tipo: "agenda",
                                centroId: centro.id,
                                agendaId: agenda.id,
                                profesionalId: pro.id,
                                nombre: pro.nombre,
                                subtitulo: agenda.nombre,
                                color: pro.color
                            });
                        });
                    }
                });
            });
            return columnas;
        }

        function citaPerteneceAColumna(cita, col) {
            return cita.agendaId === col.agendaId && cita.profesionalId === col.profesionalId;
        }

        function columnaDeCita(cita) {
            return state.columnas.find(col => citaPerteneceAColumna(cita, col));
        }

        function aplicarColumnaACita(cita, columna) {
            cita.centroId = columna.centroId;
            cita.agendaId = columna.agendaId;
            cita.profesionalId = profesionalPorDefecto(columna, cita.profesionalId);
            activarFiltroParaCita(cita);
        }

        function profesionalPorDefecto(columna, preferidoId) {
            if (columna.profesionalId) return columna.profesionalId;
            const agenda = buscarAgenda(columna.agendaId);
            const preferidoValido = agenda?.profesionales.some(pro => pro.id === preferidoId);
            if (preferidoValido) return preferidoId;
            const seleccionado = agenda?.profesionales.find(pro => state.filtros.profesionales.has(claveProfesional(agenda.id, pro.id)));
            return seleccionado?.id || agenda?.profesionales[0]?.id || null;
        }

        function citasFiltradas() {
            return citas.filter(cita => {
                return state.filtros.centros.has(cita.centroId)
                    && state.filtros.agendas.has(cita.agendaId)
                    && state.filtros.profesionales.has(claveProfesional(cita.agendaId, cita.profesionalId));
            });
        }

        function fechasConActividad() {
            return new Set(citasFiltradas().map(cita => cita.fecha));
        }

        function resumenActividadMes(year, month) {
            const map = new Map();
            citasFiltradas().forEach(cita => {
                const f = parseDate(cita.fecha);
                if (f.getFullYear() === year && f.getMonth() === month) map.set(cita.fecha, (map.get(cita.fecha) || 0) + 1);
            });
            return map;
        }

        function seleccionarFechaCalendario(fechaIso, event) {
            const agregar = event.ctrlKey || event.metaKey;
            const rango = event.shiftKey && state.ultimaFechaSeleccionada;

            state.fechaActual = parseDate(fechaIso);

            if (state.vistaActual === "mes") {
                state.mesVisibleVista = new Date(state.fechaActual.getFullYear(), state.fechaActual.getMonth(), 1);
            }

            if (rango) {
                if (!agregar) state.fechasSeleccionadas.clear();
                rangoFechas(state.ultimaFechaSeleccionada, fechaIso).forEach(fecha => state.fechasSeleccionadas.add(fecha));
            } else if (agregar) {
                if (state.fechasSeleccionadas.has(fechaIso) && state.fechasSeleccionadas.size > 1) {
                    state.fechasSeleccionadas.delete(fechaIso);
                } else {
                    state.fechasSeleccionadas.add(fechaIso);
                }
                state.ultimaFechaSeleccionada = fechaIso;
            } else {
                seleccionarSoloFecha(fechaIso);
                state.vistaActual = "dia";
            }

            if (!rango) state.ultimaFechaSeleccionada = fechaIso;
            cerrarPanelRapido();
            renderTodo();
        }

        function seleccionarSoloFecha(fechaIso) {
            state.fechasSeleccionadas = new Set([fechaIso]);
            state.ultimaFechaSeleccionada = fechaIso;
        }

        function rangoFechas(inicioIso, finIso) {
            const inicio = parseDate(inicioIso);
            const fin = parseDate(finIso);
            const delta = inicio <= fin ? 1 : -1;
            const fechas = [];
            for (let f = inicio; delta > 0 ? f <= fin : f >= fin; f = addDays(f, delta)) {
                fechas.push(iso(f));
            }
            return fechas;
        }

        function cambiarDia(delta) {
            state.fechaActual = addDays(state.fechaActual, delta);
            seleccionarSoloFecha(iso(state.fechaActual));
            cerrarPanelRapido();
            renderTodo();
        }

        function cambiarMiniMes(delta) {
            state.mesVisibleMini = addMonths(state.mesVisibleMini, delta);
            cerrarPanelRapido();
            renderTodo();
        }

        function cambiarMes(delta, fechaBaseIso = null) {
            const base = fechaBaseIso ? parseDate(fechaBaseIso) : state.mesVisibleVista;
            const nuevoMes = addMonths(base, delta);

            if (fechaBaseIso) {
                state.mesVisibleMini = nuevoMes;
            } else {
                state.mesVisibleVista = nuevoMes;
            }

            cerrarPanelRapido();
            renderTodo();
        }

        function irActividad(delta) {
            const desde = state.fechaActual;
            for (let i = 1; i <= 370; i++) {
                const candidato = addDays(desde, i * delta);
                const fechaIso = iso(candidato);
                const hay = citasFiltradas().some(cita => cita.fecha === fechaIso);
                if (hay) {
                    state.fechaActual = candidato;
                    state.vistaActual = "dia";
                    seleccionarSoloFecha(fechaIso);
                    cerrarPanelRapido();
                    renderTodo();
                    return;
                }
            }
        }

        /* ============================================================
           SIDEBAR REDIMENSIONABLE Y RESPONSIVE
           ============================================================ */
        function iniciarResizeSidebar(event) {
            if (root.classList.contains("cc-collapsed")) return;
            event.preventDefault();
            const rectRoot = root.getBoundingClientRect();
            const inicioX = event.clientX;
            const anchoInicial = parseInt(getComputedStyle(root).getPropertyValue("--cc-sidebar-w"), 10) || configCalendario.sidebarInicialPx;
            root.classList.add("cc-resizing");

            const mover = ev => {
                const delta = ev.clientX - inicioX;
                const maxPorVista = Math.max(configCalendario.sidebarMinPx, rectRoot.width - 520);
                const max = Math.min(configCalendario.sidebarMaxPx, maxPorVista);
                const nuevo = clamp(anchoInicial + delta, configCalendario.sidebarMinPx, max);
                root.style.setProperty("--cc-sidebar-w", `${nuevo}px`);
                renderMiniCalendarios();
                actualizarAnchoColumnas();
            };

            const soltar = () => {
                root.classList.remove("cc-resizing");
                window.removeEventListener("pointermove", mover);
            };

            window.addEventListener("pointermove", mover);
            window.addEventListener("pointerup", soltar, {once: true});
        }

        function observarTamanos() {
            if (!window.ResizeObserver) return;
            const ro = new ResizeObserver(() => {
                actualizarAnchoColumnas();
                renderMiniCalendarios();
                if (state.vistaActual === "dia") renderVistaDia();
            });
            ro.observe(root);
        }

        function actualizarAnchoColumnas() {
            const ancho = obtenerAnchoColumna();
            root.style.setProperty("--cc-col-min", `${ancho}px`);
        }

        function obtenerAnchoColumna() {
            const disponible = Math.max(360, (els.calendarFrame.clientWidth || 900) - configCalendario.anchoHoraPx);
            const porVisibles = Math.floor(disponible / Math.max(1, configCalendario.agendasVisibles));
            return Math.max(configCalendario.anchoMinimoColumnaPx, porVisibles);
        }

        /* ============================================================
           HELPERS DOM / POSICION
           ============================================================ */
        function obtenerColumnaEl(index) {
            return root.querySelector(`[data-cc-column][data-col-index="${index}"]`);
        }

        function columnaDesdePunto(x) {
            const columnas = Array.from(root.querySelectorAll("[data-cc-column]"));
            return columnas.find(col => {
                const rect = col.getBoundingClientRect();
                return x >= rect.left && x <= rect.right;
            });
        }

        function pointerAMinutos(event, colEl, modo = "round", offsetY = 0) {
            const rect = colEl.getBoundingClientRect();
            const y = event.clientY - rect.top - offsetY;
            const slotsFloat = y / configCalendario.alturaHuecoPx;
            const slots = modo === "floor" ? Math.floor(slotsFloat) : Math.round(slotsFloat);
            const minutos = timeToMinutes(configCalendario.horaInicio) + slots * configCalendario.duracionHuecoMinutos;
            return clamp(minutos, timeToMinutes(configCalendario.horaInicio), timeToMinutes(configCalendario.horaFin) - configCalendario.duracionHuecoMinutos);
        }

        function minutosATop(minutos) {
            return ((minutos - timeToMinutes(configCalendario.horaInicio)) / configCalendario.duracionHuecoMinutos) * configCalendario.alturaHuecoPx;
        }

        function duracionAAlto(minutos) {
            return (minutos / configCalendario.duracionHuecoMinutos) * configCalendario.alturaHuecoPx;
        }

        function obtenerSlots() {
            const inicio = timeToMinutes(configCalendario.horaInicio);
            const fin = timeToMinutes(configCalendario.horaFin);
            const slots = [];
            for (let min = inicio; min < fin; min += configCalendario.duracionHuecoMinutos) {
                slots.push({minutos: min, etiqueta: minutesToTime(min)});
            }
            return slots;
        }

        /* ============================================================
           HELPERS DE DATOS
           ============================================================ */
        function buscarCentro(id) {
            return centros.find(centro => centro.id === id);
        }

        function buscarAgenda(id) {
            return centros.flatMap(centro => centro.agendas).find(agenda => agenda.id === id);
        }

        function buscarAgendaPorProfesional(profesionalId) {
            return centros.flatMap(centro => centro.agendas).find(agenda => agenda.profesionales.some(pro => pro.id === profesionalId));
        }

        function buscarAgendaConCentro(id) {
            for (const centro of centros) {
                const agenda = centro.agendas.find(item => item.id === id);
                if (agenda) return {centro, agenda};
            }
            return null;
        }

        function buscarProfesional(agendaId, profesionalId) {
            return buscarAgenda(agendaId)?.profesionales.find(pro => pro.id === profesionalId);
        }

        function buscarProfesionalPorId(profesionalId) {
            return centros
                .flatMap(centro => centro.agendas)
                .flatMap(agenda => agenda.profesionales)
                .find(pro => pro.id === profesionalId);
        }

        function buscarEstado(id) {
            return configCalendario.estados.find(estado => estado.id === id) || configCalendario.estados[0];
        }

        function buscarCita(id) {
            return citas.find(cita => cita.id === id);
        }

        function siguienteIdCita() {
            return citas.length ? Math.max(...citas.map(cita => cita.id)) + 1 : 1;
        }

        function claveProfesional(agendaId, profesionalId) {
            return `${agendaId}:${profesionalId}`;
        }

        function descripcionColumna(columna) {
            if (!columna) return "Sin columna";
            if (columna.tipo === "profesional") return `${columna.nombre} - ${columna.subtitulo}`;
            return `${columna.nombre} - ${columna.subtitulo}`;
        }

        /* ============================================================
           HELPERS FECHAS, HORAS, TEXTO Y COLOR
           ============================================================ */
        function parseDate(value) {
            if (value instanceof Date) return new Date(value.getFullYear(), value.getMonth(), value.getDate());
            const [y, m, d] = String(value).split("-").map(Number);
            return new Date(y, m - 1, d);
        }

        function fechaIsoValida(value) {
            if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value))) return false;
            const date = parseDate(value);
            return iso(date) === value;
        }

        function iso(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, "0");
            const d = String(date.getDate()).padStart(2, "0");
            return `${y}-${m}-${d}`;
        }

        function addDays(date, days) {
            const d = parseDate(date);
            d.setDate(d.getDate() + days);
            return d;
        }

        function addMonths(date, months) {
            return new Date(date.getFullYear(), date.getMonth() + months, 1);
        }

        function addMonthsConDia(date, months) {
            const dia = date.getDate();
            const destino = new Date(date.getFullYear(), date.getMonth() + months, 1);
            const ultimoDia = new Date(destino.getFullYear(), destino.getMonth() + 1, 0).getDate();
            destino.setDate(Math.min(dia, ultimoDia));
            return destino;
        }

        function nombreMes(date) {
            return new Intl.DateTimeFormat("es-ES", {month: "long"}).format(date);
        }

        function formatearFechaLarga(date) {
            return new Intl.DateTimeFormat("es-ES", {
                weekday: "long",
                day: "2-digit",
                month: "long",
                year: "numeric"
            }).format(date);
        }

        function timeToMinutes(value) {
            const [h, m] = String(value || "00:00").split(":").map(Number);
            return h * 60 + (m || 0);
        }

        function minutesToTime(minutes) {
            const h = Math.floor(minutes / 60);
            const m = minutes % 60;
            return `${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}`;
        }

        function clamp(value, min, max) {
            return Math.min(Math.max(value, min), max);
        }

        function escapeHtml(value) {
            return String(value ?? "")
                .replaceAll("&", "&amp;")
                .replaceAll("<", "&lt;")
                .replaceAll(">", "&gt;")
                .replaceAll('"', "&quot;")
                .replaceAll("'", "&#039;");
        }

        function colorLegible(hex) {
            const limpio = String(hex || "#ffffff").replace("#", "");
            const normal = limpio.length === 3 ? limpio.split("").map(c => c + c).join("") : limpio;
            const r = parseInt(normal.slice(0, 2), 16) || 255;
            const g = parseInt(normal.slice(2, 4), 16) || 255;
            const b = parseInt(normal.slice(4, 6), 16) || 255;
            const yiq = (r * 299 + g * 587 + b * 114) / 1000;
            return yiq >= 150 ? "#111827" : "#ffffff";
        }
    })();
</script>


