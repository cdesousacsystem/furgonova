<?php
require_once 'includes/conex.php';

$conexion = $conex;

$sql_solicitudes = "SELECT * FROM vacaciones WHERE estado = 'pendiente' OR estado = 'pendiente_a'";
$resultado = mysqli_query($conexion, $sql_solicitudes);
$solicitudes = $resultado->num_rows;

$login_id = isset($_SESSION['login_id']) ? (int) $_SESSION['login_id'] : 0;
$filtroTareasUsuario = ($login_id == 1) ? "1=1" : "(t.responsable = $login_id OR t.responsable = 0)";
$sql_tareas_sin_leer = "
    SELECT COUNT(DISTINCT t.id_tarea) AS total
    FROM tareas t
    LEFT JOIN (
        SELECT id_tarea, MAX(id_det) AS ultimo_id_det
        FROM tareas_det
        GROUP BY id_tarea
    ) td ON td.id_tarea = t.id_tarea
    LEFT JOIN (
        SELECT id_tarea, id_usuario, MAX(ultimo_id_det_visto) AS ultimo_id_det_visto
        FROM tareas_notificacion
        WHERE id_usuario = $login_id
        GROUP BY id_tarea, id_usuario
    ) tn ON tn.id_tarea = t.id_tarea
    WHERE t.estado = 'abierto'
      AND $filtroTareasUsuario
      AND (
            tn.id_tarea IS NULL
         OR COALESCE(td.ultimo_id_det, 0) > COALESCE(tn.ultimo_id_det_visto, -1)
      )
";
$resultado_tareas_sin_leer = mysqli_query($conexion, $sql_tareas_sin_leer);
$fila_tareas_sin_leer = $resultado_tareas_sin_leer ? mysqli_fetch_assoc($resultado_tareas_sin_leer) : ['total' => 0];
$tareas_sin_leer = (int) $fila_tareas_sin_leer['total'];

/**
 * Botón grande del menú (icono + texto en dos líneas).
 * $badge: HTML opcional que se coloca en la esquina (contadores).
 */
function topbarBoton($url, $icono, $linea1, $linea2 = '&nbsp;', $badge = '')
{
    return '<a href="' . $url . '" class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1 position-relative">'
        . '<i class="' . $icono . ' fa-2x text-warning mb-1"></i>'
        . '<small class="text-dark">' . $linea1 . '<br>' . $linea2 . '</small>'
        . $badge
        . '</a>';
}

/**
 * Botón con el mismo aspecto que topbarBoton() para un módulo que aún no existe: al pulsarlo
 * solo avisa de que está en desarrollo. Cuando el módulo exista, se cambia por topbarBoton().
 */
function topbarBotonProximamente($icono, $linea1, $linea2 = '&nbsp;')
{
    $nombre = trim(strip_tags(str_replace('&nbsp;', ' ', $linea1 . ' ' . $linea2)));
    $aviso = htmlspecialchars(json_encode($nombre, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
    return '<a href="#" class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1 position-relative" title="Próximamente"'
        . ' onclick="Swal.fire({title: ' . $aviso . ', text: \'Este apartado está en desarrollo.\', icon: \'info\', confirmButtonText: \'Cerrar\'}); return false;">'
        . '<i class="' . $icono . ' fa-2x text-warning mb-1"></i>'
        . '<small class="text-dark">' . $linea1 . '<br>' . $linea2 . '</small>'
        . '</a>';
}

/** Grupo de botones con su rótulo inferior. Solo se pinta si tiene algún botón. */
function topbarGrupo($titulo, array $botones)
{
    $botones = array_filter($botones);
    if (!$botones) {
        return '';
    }
    return '<div class="d-flex flex-column border-end pe-3 me-3">'
        . '<div class="d-flex align-items-end gap-2">' . implode('', $botones) . '</div>'
        . '<div class="text-center border-top mt-2 pt-1"><small class="text-muted">' . $titulo . '</small></div>'
        . '</div>';
}

/**
 * Pestañas que no se muestran en el menú aunque el rol tenga el permiso. Sus módulos siguen
 * existiendo (otras partes de la aplicación los usan: usuarios y roles, datos de empresa,
 * IVA, formas de pago, motivos de cancelación, proveedores como taller). Para volver a
 * mostrar una, quitarla de esta lista.
 */
const TOPBAR_PESTANAS_OCULTAS = ['proveedores', 'entorno', 'personal'];

/** ¿Se pinta la pestaña (y su panel)? No está oculta y el rol tiene el permiso. */
function topbarPestanaVisible(string $id, string $permiso): bool
{
    return !in_array($id, TOPBAR_PESTANAS_OCULTAS, true) && comprobarPermiso($permiso);
}

/** Pestaña del menú superior. */
function topbarPestana($id, $icono, $texto, $extra = '')
{
    return '<li class="nav-item" role="presentation">'
        . '<button class="nav-link px-3 py-1 rounded-0 position-relative" id="tab-' . $id . '-link" data-bs-toggle="tab"'
        . ' data-bs-target="#tab-' . $id . '" type="button" role="tab" aria-controls="tab-' . $id . '" aria-selected="false">'
        . '<i class="' . $icono . '"></i>&nbsp;' . $texto . $extra
        . '</button></li>';
}

$badgeTareas = '<span class="topbar-tareas-badge position-absolute top-0 start-100 translate-middle bg-danger text-white '
    . ($tareas_sin_leer > 0 ? '' : 'd-none') . '" data-topbar-tareas-count>' . $tareas_sin_leer . '</span>';
// Vencimientos de la flota (ITV, seguro, mantenimientos) sin programar
$vencimientosFlota = 0;
if (comprobarPermiso('ver_submenu_flota_mantenimientos')) {
    require_once __DIR__ . '/mantenimientos.php';
    $vencimientosFlota = contarVencimientosPendientes($conexion);
}
// En lugar de un número, una línea roja fina en el lado derecho (en la pestaña Flota y en el botón Vencimientos).
$badgeVencimientos = $vencimientosFlota > 0
    ? '<span class="topbar-aviso-lateral" title="' . $vencimientosFlota . ' ' . ($vencimientosFlota === 1 ? 'vencimiento' : 'vencimientos') . ' sin programar"></span>'
    : '';
// Reservas con retraso: vehículo sin devolver o recogida pasada sin entregar
$reservasRetraso = 0;
if (comprobarPermiso('ver_reservas')) {
    $reservasRetraso = (int)$conexion->query("SELECT COUNT(*) FROM reservas WHERE (estado = 'entregada' AND fecha_devolucion < NOW()) OR (estado IN ('pendiente', 'confirmada') AND fecha_recogida < NOW())")->fetch_row()[0];
}
$badgeReservas = $reservasRetraso > 0
    ? '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" title="Reservas con retraso">' . $reservasRetraso . '</span>'
    : '';
// Pestaña Ajustes: las tablas auxiliares de la flota y de las reservas. Sale si el rol puede ver alguna.
$gruposAjustes = topbarGrupo('Flota', [
        comprobarPermiso('ver_submenu_flota_tipos-de-vehiculo') ? topbarBoton('inicio.php?page=tipos_vehiculo/listado', 'fa-solid fa-tags', 'Tipos de', 'vehículo') : '',
        comprobarPermiso('ver_submenu_flota_tipos-de-mantenimiento') ? topbarBoton('inicio.php?page=tipos_mantenimiento/listado', 'fa-solid fa-list-check', 'Tipos de', 'mantenimiento') : '',
    ]) . topbarGrupo('Reservas', [
        comprobarPermiso('ver_submenu_reservas_extras-de-alquiler') ? topbarBoton('inicio.php?page=extras_alquiler/listado', 'fa-solid fa-puzzle-piece', 'Extras de', 'alquiler') : '',
    ]);
$badgeSolicitudes = $solicitudes > 0
    ? '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">' . $solicitudes . '</span>'
    : '';
?>
<style>
    /* Aviso discreto: línea roja vertical pegada al lado derecho de la pestaña o del botón. */
    .topbar-aviso-lateral {
        position: absolute;
        top: 4px;
        bottom: 4px;
        right: 0;
        width: 3px;
        border-radius: 2px;
        background: #dc3545;
    }

    /* En las pestañas, algo separada del borde, más cerca del texto. */
    .nav-link .topbar-aviso-lateral {
        right: 6px;
    }

    .topbar-tareas-badge {
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border: 2px solid #fff;
        border-radius: 999px;
        font-size: 11px;
        line-height: 14px;
        font-weight: 700;
    }
</style>
<div class="header-text m-0 p-0">
    <div class="d-flex">
        <img src="img/nuevo_logo_software.png" alt="<?php echo htmlspecialchars(APP_NOMBRE); ?>" class="mx-2 my-1"
             style="width: 32px; height: 32px; object-fit: contain;">
        <h5><strong><?php echo htmlspecialchars(APP_NOMBRE); ?> </strong></h5>
        <h6 class="mt-1"> &nbsp;versión <?php echo htmlspecialchars(APP_VERSION); ?>, PHP :<?php echo phpversion(); ?></h6>
    </div>
    <?php if (APP_LICENCIA_TITULAR !== ''): ?>
        <div class="d-flex">
            <h5><strong>LICENCIA:</strong></h5>
            <h6 class="mt-1"><?php echo htmlspecialchars(APP_LICENCIA_TITULAR); ?>
                <?php if (APP_LICENCIA_CIF !== ''): ?> - <strong>CIF.</strong> <?php echo htmlspecialchars(APP_LICENCIA_CIF); ?><?php endif; ?>
            </h6>
        </div>
    <?php endif; ?>
</div>
<nav class="navbar navbar-expand-lg bg-light p-0 m-0 border-start border-end border-top">
    <div class="container-fluid p-0">
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto m-0 p-0 nav nav-tabs border-0" role="tablist">
                <?php
                if (comprobarPermiso('ver_inicio')) {
                    echo topbarPestana('inicio', 'fa-solid fa-home', 'Inicio', $badgeTareas);
                }
                if (comprobarPermiso('ver_clientes')) {
                    echo topbarPestana('clientes', 'fa-solid fa-user-group', 'Clientes');
                }
                if (comprobarPermiso('ver_flota')) {
                    echo topbarPestana('flota', 'fa-solid fa-van-shuttle', 'Flota', $badgeVencimientos);
                }
                if (comprobarPermiso('ver_reservas')) {
                    echo topbarPestana('reservas', 'fa-solid fa-calendar-days', 'Reservas', $badgeReservas);
                }
                if ($gruposAjustes !== '') {
                    echo topbarPestana('ajustes', 'fa-solid fa-sliders', 'Ajustes');
                }
                if (topbarPestanaVisible('proveedores', 'ver_proveedores')) {
                    echo topbarPestana('proveedores', 'fa-solid fa-truck', 'Proveedores');
                }
                if (topbarPestanaVisible('entorno', 'ver_entorno')) {
                    echo topbarPestana('entorno', 'fa-solid fa-gear', 'Entorno');
                }
                if (topbarPestanaVisible('personal', 'ver_personal')) {
                    echo topbarPestana('personal', 'fa-solid fa-users', 'Personal');
                }
                ?>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (APP_URL_SOPORTE !== '' && comprobarPermiso('ver_soporte')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo htmlspecialchars(APP_URL_SOPORTE); ?>" target="_blank" rel="noopener">
                            <i class="fa-solid fa-headset"></i>&nbsp;Soporte
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fa-solid fa-right-from-bracket"></i>&nbsp;<?php echo htmlspecialchars(ucfirst($_SESSION['username'])) ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<div class="tab-content border bg-light" id="topbarTabsContent">
    <?php if (comprobarPermiso('ver_inicio')): ?>
        <div class="tab-pane" id="tab-inicio" role="tabpanel" aria-labelledby="tab-inicio-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Tareas', [
                    comprobarPermiso('ver_submenu_inicio_tareas') ? topbarBoton('inicio.php?page=tareas/listado', 'fa-solid fa-tasks', 'Tareas', '&nbsp;', $badgeTareas) : '',
                    comprobarPermiso('ver_submenu_inicio_calendario-de-tareas') ? topbarBoton('inicio.php?page=calendario_tareas/listado', 'fa-solid fa-calendar-days', 'Calendario', 'de tareas') : '',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (comprobarPermiso('ver_clientes')): ?>
        <div class="tab-pane" id="tab-clientes" role="tabpanel" aria-labelledby="tab-clientes-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Clientes', [
                    comprobarPermiso('ver_submenu_clientes_listado-de-clientes') ? topbarBoton('inicio.php?page=clientes/listado', 'fa-solid fa-users', 'Listado de', 'Clientes') : '',
                    comprobarPermiso('ver_submenu_reservas_presupuestos') ? topbarBoton('inicio.php?page=presupuestos/listado', 'fa-solid fa-file-signature', 'Presupuestos') : '',
                    topbarBotonProximamente('fa-solid fa-truck-ramp-box', 'Albaranes'), // pendiente de desarrollar (documentos en ALBARANES del cliente)
                    topbarBotonProximamente('fa-solid fa-file-invoice-dollar', 'Facturas'), // pendiente de desarrollar (fase 5)
                ]);
                // Fase 5: grupo Facturación (cobros, deudas, facturas y rectificativas).
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (comprobarPermiso('ver_flota')): ?>
        <div class="tab-pane" id="tab-flota" role="tabpanel" aria-labelledby="tab-flota-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Vehículos', [
                    comprobarPermiso('ver_submenu_flota_vehiculos') ? topbarBoton('inicio.php?page=vehiculos/listado', 'fa-solid fa-van-shuttle', 'Vehículos', 'de la flota') : '',
                    comprobarPermiso('ver_submenu_flota_calendario-de-flota') ? topbarBoton('inicio.php?page=calendario_flota/listado', 'fa-solid fa-calendar-check', 'Calendario', 'de la flota') : '',
                ]);
                echo topbarGrupo('Mantenimiento', [
                    comprobarPermiso('ver_submenu_flota_mantenimientos') ? topbarBoton('inicio.php?page=mantenimientos/listado', 'fa-solid fa-screwdriver-wrench', 'Mantenimientos') : '',
                    comprobarPermiso('ver_submenu_flota_mantenimientos') ? topbarBoton('inicio.php?page=mantenimientos/listado&amp;vista=vencimientos', 'fa-solid fa-bell', 'Vencimientos', '&nbsp;', $badgeVencimientos) : '',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (comprobarPermiso('ver_reservas')): ?>
        <div class="tab-pane" id="tab-reservas" role="tabpanel" aria-labelledby="tab-reservas-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Reservas', [
                    comprobarPermiso('ver_submenu_reservas_cronograma') ? topbarBoton('inicio.php?page=reservas/cronograma', 'fa-solid fa-chart-gantt', 'Cronograma', 'de reservas') : '',
                    comprobarPermiso('ver_submenu_reservas_listado') ? topbarBoton('inicio.php?page=reservas/listado', 'fa-solid fa-list', 'Listado de', 'reservas', $badgeReservas) : '',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($gruposAjustes !== ''): ?>
        <div class="tab-pane" id="tab-ajustes" role="tabpanel" aria-labelledby="tab-ajustes-link" tabindex="0">
            <div class="d-flex align-items-end p-2"><?= $gruposAjustes ?></div>
        </div>
    <?php endif; ?>

    <?php if (topbarPestanaVisible('proveedores', 'ver_proveedores')): ?>
        <div class="tab-pane" id="tab-proveedores" role="tabpanel" aria-labelledby="tab-proveedores-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Proveedores y talleres', [
                    comprobarPermiso('ver_submenu_proveedores_proveedores') ? topbarBoton('inicio.php?page=proveedores/listado', 'fa-solid fa-users', 'Listado de', 'Proveedores') : '',
                ]);
                echo topbarGrupo('Facturación', [
                    comprobarPermiso('ver_submenu_proveedores_facturas') ? topbarBoton('inicio.php?page=facturas_proveedor/listado', 'fa-solid fa-file-invoice', 'Facturas de', 'Proveedores') : '',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (topbarPestanaVisible('entorno', 'ver_entorno')): ?>
        <div class="tab-pane" id="tab-entorno" role="tabpanel" aria-labelledby="tab-entorno-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                echo topbarGrupo('Empresa', [
                    comprobarPermiso('ver_submenu_entorno_datos-de-empresa') ? topbarBoton('inicio.php?page=datos_empresa/datos_empresa', 'fa-solid fa-building', 'Datos de', 'Empresa') : '',
                ]);
                echo topbarGrupo('Configuración', [
                    comprobarPermiso('ver_submenu_entorno_formas-de-pago') ? topbarBoton('inicio.php?page=formas_pago/listado', 'fa-solid fa-credit-card', 'Formas de', 'Pago') : '',
                    comprobarPermiso('ver_submenu_entorno_tipos-de-cliente') ? topbarBoton('inicio.php?page=tipo_cliente/listado', 'fa-solid fa-user-tag', 'Tipos de', 'Cliente') : '',
                    comprobarPermiso('ver_submenu_entorno_tipos-de-iva') ? topbarBoton('inicio.php?page=tipos_iva/listado', 'fa-solid fa-percent', 'Tipos de', 'IVA') : '',
                ]);
                echo topbarGrupo('Otros', [
                    comprobarPermiso('ver_submenu_entorno_motivos-de-cancelacion') ? topbarBoton('inicio.php?page=motivos_cancelacion/listado', 'fa-solid fa-ban', 'Motivos de', 'Cancelación') : '',
                    comprobarPermiso('ver_submenu_entorno_preferencias-de-contacto') ? topbarBoton('inicio.php?page=preferencias_contacto/listado', 'fa-solid fa-address-book', 'Preferencias', 'Contacto') : '',
                    comprobarPermiso('ver_submenu_entorno_fuentes-de-captacion') ? topbarBoton('inicio.php?page=fuentes_captacion/listado', 'fa-solid fa-bullhorn', 'Fuentes de', 'Captación') : '',
                    comprobarPermiso('ver_submenu_entorno_plantillas-whatsapp') ? topbarBoton('inicio.php?page=plantillas_whatsapp/listado', 'fa-brands fa-whatsapp', 'Plantillas', 'Whatsapp') : '',
                ]);
                ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (topbarPestanaVisible('personal', 'ver_personal')): ?>
        <div class="tab-pane" id="tab-personal" role="tabpanel" aria-labelledby="tab-personal-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <?php
                $puedeUsuarios = comprobarPermiso('ver_submenu_personal_usuarios');
                echo topbarGrupo('Usuarios', [
                    $puedeUsuarios ? topbarBoton('inicio.php?page=usuarios/listado', 'fa-solid fa-users-gear', 'Usuarios') : '',
                    $puedeUsuarios ? topbarBoton('inicio.php?page=roles/listado', 'fa-solid fa-user-shield', 'Roles') : '',
                ]);
                $puedeHorarios = comprobarPermiso('ver_submenu_personal_horarios');
                echo topbarGrupo('Horarios', [
                    $puedeHorarios ? topbarBoton('inicio.php?page=horarios/listado', 'fa-solid fa-clock', 'Horarios') : '',
                    $puedeHorarios ? topbarBoton('inicio.php?page=horarios_profesionales/listado', 'fa-solid fa-calendar-days', 'Horarios por', 'empleado') : '',
                ]);
                if (comprobarPermiso('ver_submenu_personal_vacaciones')) {
                    echo topbarGrupo('Vacaciones', [
                        comprobarPermiso('ver_subsubmenu_personal_vacaciones_listado-de-solicitudes') ? topbarBoton('inicio.php?page=vacaciones/listado', 'fa-solid fa-envelope', 'Listado de', 'solicitudes', $badgeSolicitudes) : '',
                        comprobarPermiso('ver_subsubmenu_personal_vacaciones_calendario') ? topbarBoton('inicio.php?page=vacaciones/calendario', 'fa-solid fa-calendar-days', 'Calendario') : '',
                        comprobarPermiso('ver_subsubmenu_personal_vacaciones_festivos') ? topbarBoton('inicio.php?page=festivos/listado', 'fa-solid fa-umbrella-beach', 'Festivos') : '',
                    ]);
                }
                ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<!-- script para mantener el menú abierto -->
<script>
    // Guardar y restaurar la pestaña activa usando localStorage
    document.addEventListener('DOMContentLoaded', function () {
        const lastTab = localStorage.getItem('topbarActiveTab');
        if (lastTab) {
            document.querySelectorAll('.tab-pane').forEach(function (pane) {
                pane.classList.remove('active', 'show');
            });
            document.querySelectorAll('.nav-link').forEach(function (btn) {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });
            const tabPane = document.querySelector(lastTab);
            if (tabPane) {
                tabPane.classList.add('active', 'show');
            }
            const tabBtn = document.querySelector(`[data-bs-target="${lastTab}"]`);
            if (tabBtn) {
                tabBtn.classList.add('active');
                tabBtn.setAttribute('aria-selected', 'true');
            } else {
                // Si no se encuentra la pestaña guardada, activar la primera por defecto
                const firstTab = document.querySelector('.tab-pane');
                if (firstTab) {
                    firstTab.classList.add('active', 'show');
                    const firstBtn = document.querySelector(`[data-bs-target="#${firstTab.id}"]`);
                    if (firstBtn) {
                        firstBtn.classList.add('active');
                        firstBtn.setAttribute('aria-selected', 'true');
                    }
                }
            }
        }

        document.querySelectorAll('.nav-link[data-bs-toggle="tab"]').forEach(function (btn) {
            btn.addEventListener('shown.bs.tab', function (e) {
                const target = btn.getAttribute('data-bs-target');
                localStorage.setItem('topbarActiveTab', target);
            });
        });
    });

    function actualizarPuntoTareasTopbar() {
        fetch('tareas/acciones/tareas_sin_leer.php', {
            method: 'GET',
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                const total = data && data.success ? parseInt(data.total, 10) || 0 : 0;
                const mostrar = total > 0;
                document.querySelectorAll('[data-topbar-tareas-count]').forEach(function (badge) {
                    badge.textContent = total;
                    badge.classList.toggle('d-none', !mostrar);
                });
            })
            .catch(function () {});
    }

    document.addEventListener('DOMContentLoaded', actualizarPuntoTareasTopbar);
    window.addEventListener('focus', actualizarPuntoTareasTopbar);
    window.actualizarPuntoTareasTopbar = actualizarPuntoTareasTopbar;
</script>
