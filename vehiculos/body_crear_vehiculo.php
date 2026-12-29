<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
requerirPermiso('crear_vehiculo');

$tiposVehiculo = $conex->query("SELECT * FROM tipos_vehiculo ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);
$vehiculo = [
    'matricula' => '', 'bastidor' => '', 'marca' => '', 'modelo' => '', 'id_tipo_vehiculo' => 0, 'color' => '',
    'fecha_matriculacion' => '', 'plazas' => 3, 'carga_kg' => '', 'volumen_m3' => '', 'combustible' => 'Diésel',
    'cambio' => 'Manual', 'km_actuales' => 0, 'precio_dia' => '', 'fianza' => '', 'fecha_itv' => '',
    'fecha_vto_seguro' => '', 'aseguradora' => '', 'poliza' => '', 'estado' => 'disponible', 'obs' => '',
];
?>
<form id="form_crear_vehiculo" onsubmit="return false;" class="p-2">
    <?php include __DIR__ . '/tabs_editar/tab_datos.php'; ?>
</form>
