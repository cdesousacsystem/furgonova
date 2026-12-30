<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/mantenimientos.php";
requerirAlgunPermiso(['ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

// Formulario de edición de un mantenimiento: id_mantenimiento=N
$id = (int)($_POST['id_mantenimiento'] ?? 0);
$stmt = $conex->prepare("SELECT * FROM mantenimientos WHERE id_mantenimiento = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$m = $stmt->get_result()->fetch_assoc();
if (!$m) {
    echo '<div class="alert alert-danger">El mantenimiento no existe.</div>';
    exit;
}
$fijarVehiculo = false;
$idFormulario = 'form_editar_mantenimiento';
include __DIR__ . '/form_mantenimiento.php';
