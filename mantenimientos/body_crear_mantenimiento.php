<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/mantenimientos.php";
requerirPermiso('crear_mantenimiento');

// Formulario de alta de un mantenimiento. Valores iniciales opcionales:
//   id_vehiculo, id_tipo_mantenimiento
//   fijar_vehiculo=1   desde la ficha del vehículo: no se puede cambiar
$m = [
    'id_mantenimiento' => 0, 'id_vehiculo' => (int)($_POST['id_vehiculo'] ?? 0),
    'id_tipo_mantenimiento' => (int)($_POST['id_tipo_mantenimiento'] ?? 0) ?: null,
    'estado' => 'programado', 'fecha_inicio' => date('Y-m-d'), 'fecha_fin' => null, 'km' => null,
    'descripcion' => '', 'coste' => null, 'id_proveedor' => null, 'proxima_fecha' => null, 'proximo_km' => null, 'obs' => '',
];
$fijarVehiculo = !empty($_POST['fijar_vehiculo']);
$idFormulario = 'form_crear_mantenimiento';
include __DIR__ . '/form_mantenimiento.php';
