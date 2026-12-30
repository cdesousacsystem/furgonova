<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
requerirAlgunPermiso(['ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Avisos de ITV, seguro y mantenimientos periódicos. ?id_vehiculo=N: solo los de ese vehículo.
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
$avisos = vencimientosFlota($conex, $idVehiculo ?: null);
echo json_encode([
    'data' => $avisos,
    'pendientes' => count(array_filter($avisos, fn($a) => !$a['programado'])),
    'dias_aviso' => DIAS_AVISO_VENCIMIENTO,
    'km_aviso' => KM_AVISO_MANTENIMIENTO,
]);
