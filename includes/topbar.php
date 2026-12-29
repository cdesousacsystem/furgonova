<?php
require_once 'includes/conex.php';

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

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
?>
<style>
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
        <img src="img/nuevo_logo_software.png" alt="CSYSTEM PRO" class="mx-2 my-1"
             style="width: 32px; height: 32px; object-fit: contain;">
        <h5><strong>CSYSTEM PRO </strong></h5>
        <h6 class="mt-1"> &nbsp;versión 2.0, PHP :<?php echo phpversion(); ?></h6>
    </div>
    <div class="d-flex">
        <h5><strong>LICENCIA:</strong></h5>
        <h6 class="mt-1">ALESERCUMA S.L - <strong>CIF.</strong> B16825085</h6>
    </div>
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
                <?php if (comprobarPermiso('ver_inicio')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0 border-top-0 position-relative" id="tab-inicio-link"
                                data-bs-toggle="tab" data-bs-target="#tab-inicio" type="button" role="tab"
                                aria-controls="tab-inicio" aria-selected="false">
                            <i class="fa-solid fa-home"></i>&nbsp;Inicio
	                            <span class="topbar-tareas-badge position-absolute top-0 start-100 translate-middle bg-danger text-white <?php echo $tareas_sin_leer > 0 ? '' : 'd-none'; ?>"
	                                  data-topbar-tareas-count><?php echo $tareas_sin_leer; ?></span>
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_pacientes')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-pacientes-link" data-bs-toggle="tab"
                                data-bs-target="#tab-pacientes" type="button" role="tab" aria-controls="tab-pacientes"
                                aria-selected="false">
                            <i class="fa-solid fa-user-group"></i>&nbsp;Pacientes
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_aseguradoras')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-aseguradoras-link" data-bs-toggle="tab"
                                data-bs-target="#tab-aseguradoras" type="button" role="tab"
                                aria-controls="tab-aseguradoras" aria-selected="false">
                            <i class="fa-solid fa-shield-halved"></i>&nbsp;Aseguradoras
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_proveedores')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-proveedores-link" data-bs-toggle="tab"
                                data-bs-target="#tab-proveedores" type="button" role="tab"
                                aria-controls="tab-proveedores" aria-selected="false">
                            <i class="fa-solid fa-truck"></i>&nbsp;Proveedores
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_tratamientos')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-tratamientos-link" data-bs-toggle="tab"
                                data-bs-target="#tab-tratamientos" type="button" role="tab"
                                aria-controls="tab-tratamientos" aria-selected="false">
                            <i class="fa-solid fa-stethoscope"></i>&nbsp;Tratamientos
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_entorno')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-entorno-link" data-bs-toggle="tab"
                                data-bs-target="#tab-entorno" type="button" role="tab" aria-controls="tab-entorno"
                                aria-selected="false">
                            <i class="fa-solid fa-gear"></i>&nbsp;Entorno
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (comprobarPermiso('ver_personal')): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-3 py-1 rounded-0" id="tab-personal-link" data-bs-toggle="tab"
                                data-bs-target="#tab-personal" type="button" role="tab" aria-controls="tab-personal"
                                aria-selected="false">
                            <i class="fa-solid fa-users"></i>&nbsp;Personal
                        </button>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if (comprobarPermiso('ver_soporte')): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="https://csystem.es/soporte/" target="_blank" rel="noopener">
                            <i class="fa-solid fa-headset"></i>&nbsp;Soporte
                        </a>
                    </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fa-solid fa-right-from-bracket"></i>&nbsp;<?php echo ucfirst($_SESSION['username']) ?>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<div class="tab-content border bg-light" id="topbarTabsContent">
    <!-- Tab Inicio -->
    <?php if (comprobarPermiso('ver_inicio')): ?>
        <div class="tab-pane" id="tab-inicio" role="tabpanel" aria-labelledby="tab-inicio-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Tareas -->
                <?php if (comprobarPermiso('ver_submenu_inicio_tareas')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <a href="inicio.php?page=tareas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1 position-relative">
                                <i class="fa-solid fa-tasks fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Tareas<br>&nbsp;</small>
	                                <span class="topbar-tareas-badge position-absolute top-0 start-100 translate-middle bg-danger text-white <?php echo $tareas_sin_leer > 0 ? '' : 'd-none'; ?>"
	                                      data-topbar-tareas-count><?php echo $tareas_sin_leer; ?></span>
                            </a>
                        </div>
                        <div class="text-center border-top mt-2 pt-1 position-relative">
                            <small class="text-muted">Tareas</small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Tab Pacientes -->
    <?php if (comprobarPermiso('ver_pacientes')): ?>
        <div class="tab-pane" id="tab-pacientes" role="tabpanel" aria-labelledby="tab-pacientes-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Pacientes -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_pacientes_listado-de-pacientes')): ?>
                            <a href="inicio.php?page=clientes/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-users fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Listado de<br>Pacientes</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_citas')): ?>
                            <a href="inicio.php?page=citas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-calendar-check fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Citas<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_calendario')): ?>
                            <a href="inicio.php?page=calendario/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-calendar fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Calendario<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Pacientes</small>
                    </div>
                </div>
                <!-- Grupo Propuestas y Planes -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_pacientes_propuestas-de-tratamiento')): ?>
                            <a href="inicio.php?page=propuestas_tratamiento/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-medical fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Propuestas de<br>Tratamiento</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_presupuesto')): ?>
                            <a href="inicio.php?page=presupuesto/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-invoice-dollar fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Presupuestos<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_planes-de-tratamiento')): ?>
                            <a href="inicio.php?page=planes_tratamiento/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-clipboard-list fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Planes de<br>Tratamiento</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Gestión Clínica</small>
                    </div>
                </div>
                <!-- Grupo Facturación -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_pacientes_cobros')): ?>
                            <a href="inicio.php?page=cobros/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-invoice fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Cobros<br>&nbsp;</small>
                            </a>
                            <a href="inicio.php?page=deudas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-hand-holding-dollar fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Deudas<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_facturas')): ?>
                            <a href="inicio.php?page=facturas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-invoice fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Facturas<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_pacientes_facturas-rectificativas')): ?>
                            <a href="inicio.php?page=facturas_rectificativas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-circle-exclamation fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Facturas<br>Rectificativas</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Facturación</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

        <!-- Tab Tratamientos -->
    <?php if (comprobarPermiso('ver_aseguradoras')): ?>
        <div class="tab-pane" id="tab-aseguradoras" role="tabpanel" aria-labelledby="tab-aseguradoras-link"
            tabindex="0">
            <div class="d-flex align-items-end p-2">
                 <!-- Grupo Compañías -->
                <?php if (comprobarPermiso('ver_submenu_aseguradoras_compañias')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <a href="inicio.php?page=companias/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-building fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Compañías<br>&nbsp;</small>
                            </a>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Compañías</small>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Grupo Bonos y Volantes -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_aseguradoras_volantes')): ?>
                            <a href="inicio.php?page=volantes/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-alt fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Volantes<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_aseguradoras_volantes-enviados')): ?>
                            <a href="inicio.php?page=volantes_enviados/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-alt fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Volantes<br>Enviados</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Volantes</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- tab proveedores -->
    <?php if (comprobarPermiso('ver_proveedores')): ?>
        <div class="tab-pane" id="tab-proveedores" role="tabpanel" aria-labelledby="tab-proveedores-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Proveedores -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_proveedores_proveedores')): ?>
                            <a href="inicio.php?page=proveedores/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-users fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Listado de<br>Proveedores</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_proveedores_trabajos-de-laboratorio')): ?>
                            <a href="inicio.php?page=trabajos_laboratorio/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-flask fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Trabajos de<br>Laboratorio</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Proveedores</small>
                    </div>
                </div>
                <!-- GRUPO FACTURACION -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_proveedores_facturas')): ?>
                            <a href="inicio.php?page=facturas_proveedor/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-invoice fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Facturas de<br>Proveedores</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Facturación</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tab Tratamientos -->
    <?php if (comprobarPermiso('ver_tratamientos')): ?>
        <div class="tab-pane" id="tab-tratamientos" role="tabpanel" aria-labelledby="tab-tratamientos-link"
             tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Tratamientos -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_tratamientos_listado-de-tratamientos')): ?>
                            <a href="inicio.php?page=tratamientos/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-list-ul fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Listado de<br>Tratamientos</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_tratamientos_bonos')): ?>
                            <a href="inicio.php?page=bonos/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-ticket fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Bonos<br>&nbsp;</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Tratamientos</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Tab Entorno -->
    <?php if (comprobarPermiso('ver_entorno')): ?>
        <div class="tab-pane" id="tab-entorno" role="tabpanel" aria-labelledby="tab-entorno-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Empresa -->
                <?php if (comprobarPermiso('ver_submenu_entorno_datos-de-empresa')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <a href="inicio.php?page=datos_empresa/datos_empresa"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-building fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Datos de<br>Empresa</small>
                            </a>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Empresa</small>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Grupo Configuración -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_entorno_formas-de-pago')): ?>
                            <a href="inicio.php?page=formas_pago/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-credit-card fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Formas de<br>Pago</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_tipos-de-cliente')): ?>
                            <a href="inicio.php?page=tipo_cliente/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-user-tag fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Tipos de<br>Cliente</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_tipos-de-iva')): ?>
                            <a href="inicio.php?page=tipos_iva/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-percent fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Tipos de<br>IVA</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Configuración</small>
                    </div>
                </div>
                <!-- Grupo Especialidades -->
                <?php if (comprobarPermiso('ver_submenu_entorno_especialidades')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <a href="inicio.php?page=especialidades/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-user-doctor fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Especialidades<br>&nbsp;</small>
                            </a>
                            <a href="inicio.php?page=sub_especialidades/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-sitemap fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Sub<br>Especialidades</small>
                            </a>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Especialidades</small>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Grupo Otros -->
                <div class="d-flex flex-column border-end pe-3 me-3">
                    <div class="d-flex align-items-end gap-2">
                        <?php if (comprobarPermiso('ver_submenu_entorno_motivos-de-cancelacion')): ?>
                            <a href="inicio.php?page=motivos_cancelacion/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-ban fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Motivos de<br>Cancelación</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_preferencias-de-contacto')): ?>
                            <a href="inicio.php?page=preferencias_contacto/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-address-book fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Preferencias<br>Contacto</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_fuentes-de-captacion')): ?>
                            <a href="inicio.php?page=fuentes_captacion/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-bullhorn fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Fuentes de<br>Captación</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_plantillas-whatsapp')): ?>
                            <a href="inicio.php?page=plantillas_whatsapp/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-brands fa-whatsapp fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Plantillas<br>Whatsapp</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_plantillas-consentimientos')): ?>
                            <a href="inicio.php?page=plantillas_consentimientos/listado"
                                class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-file-contract fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Plantillas<br>Consentimientos</small>
                            </a>
                        <?php endif; ?>
                        <?php if (comprobarPermiso('ver_submenu_entorno_pantallas')): ?>
                            <a href="inicio.php?page=pantallas/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-tv fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Pantallas<br>de Turnos</small>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div class="text-center border-top mt-2 pt-1">
                        <small class="text-muted">Otros</small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tab Personal -->
    <?php if (comprobarPermiso('ver_personal')): ?>
        <div class="tab-pane" id="tab-personal" role="tabpanel" aria-labelledby="tab-personal-link" tabindex="0">
            <div class="d-flex align-items-end p-2">
                <!-- Grupo Usuarios -->
                <?php if (comprobarPermiso('ver_submenu_personal_usuarios')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <a href="inicio.php?page=usuarios/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-users-gear fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Usuarios<br>&nbsp;</small>
                            </a>
                            <a href="inicio.php?page=roles/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-users-gear fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Roles<br>&nbsp;</small>
                            </a>
                            <a href="inicio.php?page=disponibilidad_web/listado"
                               class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                <i class="fa-solid fa-calendar-check fa-2x text-warning mb-1"></i>
                                <small class="text-dark">Disponibilidad<br>web</small>
                            </a>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Usuarios</small>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Grupo Fichajes -->
                <?php if (comprobarPermiso('ver_submenu_personal_fichajes')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_fichajes_horarios')): ?>
                                <a href="inicio.php?page=horarios/listado"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-clock fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Horarios<br>&nbsp;</small>
                                </a>
                                <a href="inicio.php?page=horarios_profesionales/listado"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-calendar-days fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Horarios por<br>profesional</small>
                                </a>
                            <?php endif; ?>
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_fichajes_razones-de-incidencias')): ?>
                                <a href="inicio.php?page=motivos/listado"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-triangle-exclamation fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Razones de<br>incidencias</small>
                                </a>
                            <?php endif; ?>
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_fichajes_listado-de-fichajes')): ?>
                                <a href="inicio.php?page=fichajes/listado_fichajes"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-fingerprint fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Listado de<br>fichajes</small>
                                </a>
                            <?php endif; ?>
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_fichajes_listado-de-incidencias')): ?>
                                <a href="inicio.php?page=fichajes/listado_incidencias"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-list-check fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Listado de<br>incidencias</small>
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Fichajes</small>
                        </div>
                    </div>
                <?php endif; ?>
                <!-- Grupo Vacaciones -->
                <?php if (comprobarPermiso('ver_submenu_personal_vacaciones')): ?>
                    <div class="d-flex flex-column border-end pe-3 me-3">
                        <div class="d-flex align-items-end gap-2">
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_vacaciones_listado-de-solicitudes')): ?>
                                <a href="inicio.php?page=vacaciones/listado"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1 position-relative">
                                    <i class="fa-solid fa-envelope fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Listado de<br>solicitudes</small>
                                    <?php if ($solicitudes > 0) { ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?= $solicitudes ?>
                            </span>
                                    <?php } ?>
                                </a>
                            <?php endif; ?>
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_vacaciones_calendario')): ?>
                                <a href="inicio.php?page=vacaciones/calendario"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-calendar-days fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Calendario<br>&nbsp;</small>
                                </a>
                            <?php endif; ?>
                            <?php if (comprobarPermiso('ver_subsubmenu_personal_vacaciones_festivos')): ?>
                                <a href="inicio.php?page=festivos/listado"
                                   class="btn btn-light text-center d-flex flex-column align-items-center px-2 py-1">
                                    <i class="fa-solid fa-umbrella-beach fa-2x text-warning mb-1"></i>
                                    <small class="text-dark">Festivos<br>&nbsp;</small>
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="text-center border-top mt-2 pt-1">
                            <small class="text-muted">Vacaciones</small>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<!-- script para mantener el menú abierto -->
<script>
    // Guardar y restaurar la pestaña activa usando localStorage
    document.addEventListener('DOMContentLoaded', function () {
        // Restaurar pestaña activa
        const lastTab = localStorage.getItem('topbarActiveTab');
        if (lastTab) {
            // Remover la clase 'active show' de todas las pestañas y botones
            document.querySelectorAll('.tab-pane').forEach(function (pane) {
                pane.classList.remove('active', 'show');
            });
            document.querySelectorAll('.nav-link').forEach(function (btn) {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });
            // Activar la pestaña guardada
            const tabPane = document.querySelector(lastTab);
            if (tabPane) {
                tabPane.classList.add('active', 'show');
            }
            // Activar el botón correspondiente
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

        // Escuchar cambios de pestaña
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
