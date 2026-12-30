<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/reservas.php";
requerirAlgunPermiso(['ver_submenu_reservas_listado', 'ver_submenu_reservas_cronograma', 'ver_submenu_clientes_listado-de-clientes', 'ver_submenu_flota_vehiculos']);

// Formulario de edición de una reserva: id_reserva=N
$r = reservaLeer($conex, (int)($_POST['id_reserva'] ?? 0));
if (!$r) {
    echo '<div class="alert alert-danger">La reserva no existe.</div>';
    exit;
}
$esAlta = false;
$idFormulario = 'form_editar_reserva';
$fijarCliente = false;
$fijarVehiculo = false;
include __DIR__ . '/form_reserva.php';
