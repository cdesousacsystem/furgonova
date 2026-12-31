<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/presupuestos_alquiler.php";
requerirPermiso('ver_submenu_reservas_presupuestos');

// Formulario de un presupuesto: id_presupuesto=N. Solo se cambia mientras está pendiente.
$p = presupuestoLeer($conex, (int)($_POST['id_presupuesto'] ?? 0));
if (!$p) {
    echo '<div class="alert alert-danger">El presupuesto no existe.</div>';
    exit;
}
$lineas = presupuestoLineas($conex, (int)$p['id_presupuesto']);
$esAlta = false;
$idFormulario = 'form_editar_presupuesto';
$editable = $p['estado'] === 'pendiente' && comprobarPermiso('editar_presupuesto');
if ($p['estado'] === 'aceptado') {
    echo '<div class="alert alert-success py-2"><i class="fa-solid fa-circle-check"></i> Aceptado el '
        . date('d/m/Y H:i', strtotime($p['fecha_aceptacion']))
        . ($p['id_reserva'] ? ': creó la reserva nº ' . (int)$p['id_reserva'] . '.' : '. Su reserva se ha borrado.') . ' Ya no se puede cambiar.</div>';
} elseif ($p['estado'] === 'rechazado') {
    echo '<div class="alert alert-secondary py-2">Presupuesto rechazado. Para cambiarlo, vuelva a abrirlo (pendiente).</div>';
} elseif ($p['estado_visible'] === 'caducado') {
    echo '<div class="alert alert-warning py-2"><i class="fa-solid fa-clock"></i> La validez terminó el '
        . date('d/m/Y', strtotime($p['fecha_validez'])) . '. Aún se puede aceptar o ampliar la validez.</div>';
}
if ($p['fecha_envio']) {
    echo '<div class="alert alert-info py-2" id="pre_aviso_envio"><i class="fa-solid fa-envelope-circle-check"></i> Enviado por email a <b>'
        . htmlspecialchars($p['email_envio'], ENT_QUOTES, 'UTF-8') . '</b> el ' . date('d/m/Y H:i', strtotime($p['fecha_envio'])) . '.</div>';
}
include __DIR__ . '/form_presupuesto.php';
