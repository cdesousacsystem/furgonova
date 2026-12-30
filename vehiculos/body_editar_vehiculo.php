<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/vehiculos.php";
requerirPermiso('ver_submenu_flota_vehiculos');

header('Content-Type: application/json; charset=utf-8');

$idVehiculo = (int)($_REQUEST['id_vehiculo'] ?? 0);
$stmt = $conex->prepare("SELECT * FROM vehiculos WHERE id_vehiculo = ?");
$stmt->bind_param('i', $idVehiculo);
$stmt->execute();
$vehiculo = $stmt->get_result()->fetch_assoc();
if (!$vehiculo) {
    echo json_encode(['success' => false, 'mensaje' => 'El vehículo no existe.']);
    exit;
}
$tiposVehiculo = $conex->query("SELECT * FROM tipos_vehiculo ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Pestañas.
$pestanas = [
    'datos-vehiculo' => ['DATOS', __DIR__ . '/tabs_editar/tab_datos_generales.php'],
    'mantenimientos' => ['MANTENIMIENTOS', __DIR__ . '/tabs_editar/tab_mantenimientos.php'],
    'reservas' => ['RESERVAS', __DIR__ . '/tabs_editar/tab_reservas.php'],
    'documentacion' => ['DOCUMENTACIÓN', __DIR__ . '/tabs_editar/tab_documentacion.php'],
];
$navegacion = '';
$paneles = '';
$primera = true;
foreach ($pestanas as $idPanel => $pestana) {
    [$textoPestana, $archivoPestana] = $pestana;
    ob_start();
    include $archivoPestana; // Los tabs usan variables propias: no reutilizar estos nombres.
    $contenido = ob_get_clean();
    $navegacion .= '<li class="nav-item" role="presentation"><button class="nav-link' . ($primera ? ' active' : '') . '" id="' . $idPanel . '-tab"'
        . ' data-bs-toggle="tab" data-bs-target="#' . $idPanel . '" type="button" role="tab" aria-controls="' . $idPanel . '"'
        . ' aria-selected="' . ($primera ? 'true' : 'false') . '">' . $textoPestana . '</button></li>';
    $paneles .= '<div class="tab-pane fade' . ($primera ? ' show active' : '') . ' p-3" id="' . $idPanel . '" role="tabpanel"'
        . ' aria-labelledby="' . $idPanel . '-tab">' . $contenido . '</div>';
    $primera = false;
}

// Avisos al abrir la ficha: ITV o seguro vencidos o a punto de vencer.
$avisos = [];
foreach (['fecha_itv' => 'La ITV', 'fecha_vto_seguro' => 'El seguro'] as $campo => $nombre) {
    $vto = estadoVencimiento($vehiculo[$campo]);
    if ($vto['estado'] === 'vencido') {
        $avisos[] = "$nombre venció el " . formatearFechaDmy($vehiculo[$campo]) . '.';
    } elseif ($vto['estado'] === 'proximo') {
        $avisos[] = "$nombre vence el " . formatearFechaDmy($vehiculo[$campo]) . " (dentro de {$vto['dias']} días).";
    }
}

$htmlContent = '
<form id="form_editar_vehiculo" onsubmit="return false;">
    <input type="hidden" id="id_vehiculo" name="id_vehiculo" value="' . $idVehiculo . '">
    <ul class="nav nav-tabs" id="tabs_ficha_vehiculo" role="tablist">' . $navegacion . '</ul>
    <div class="tab-content">' . $paneles . '</div>
</form>';

echo json_encode([
    'success' => true,
    'htmlContent' => $htmlContent,
    'titulo' => trim($vehiculo['matricula'] . ' · ' . $vehiculo['marca'] . ' ' . $vehiculo['modelo']),
    'avisos' => $avisos,
]);
