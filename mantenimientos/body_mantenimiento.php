<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/mantenimientos.php";
requerirAlgunPermiso(['ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

// Formulario de alta / edición de un mantenimiento.
//   id_mantenimiento=N            editar
//   id_vehiculo, id_tipo_mantenimiento   valores iniciales del alta
//   fijar_vehiculo=1              desde la ficha del vehículo: no se puede cambiar
$id = (int)($_POST['id_mantenimiento'] ?? 0);
$m = [
    'id_mantenimiento' => 0, 'id_vehiculo' => (int)($_POST['id_vehiculo'] ?? 0),
    'id_tipo_mantenimiento' => (int)($_POST['id_tipo_mantenimiento'] ?? 0) ?: null,
    'estado' => 'programado', 'fecha_inicio' => date('Y-m-d'), 'fecha_fin' => null, 'km' => null,
    'descripcion' => '', 'coste' => null, 'id_proveedor' => null, 'proxima_fecha' => null, 'proximo_km' => null, 'obs' => '',
];
if ($id > 0) {
    $stmt = $conex->prepare("SELECT * FROM mantenimientos WHERE id_mantenimiento = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $m = $stmt->get_result()->fetch_assoc();
    if (!$m) {
        echo '<div class="alert alert-danger">El mantenimiento no existe.</div>';
        exit;
    }
}
$fijarVehiculo = !empty($_POST['fijar_vehiculo']);

$vehiculo = null;
if ($m['id_vehiculo']) {
    $stmt = $conex->prepare("SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.km_actuales, v.estado, t.nombre AS tipo
                               FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
                              WHERE v.id_vehiculo = ?");
    $stmt->bind_param('i', $m['id_vehiculo']);
    $stmt->execute();
    $vehiculo = $stmt->get_result()->fetch_assoc();
}
$taller = null;
if ($m['id_proveedor']) {
    $stmt = $conex->prepare("SELECT IF(nombre_comercial <> '', nombre_comercial, nombre_fiscal) FROM proveedores WHERE id = ?");
    $stmt->bind_param('i', $m['id_proveedor']);
    $stmt->execute();
    $taller = $stmt->get_result()->fetch_row()[0] ?? null;
}
$tipos = $conex->query("SELECT * FROM tipos_mantenimiento ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$textoVehiculo = $vehiculo ? trim($vehiculo['matricula'] . ' · ' . $vehiculo['marca'] . ' ' . $vehiculo['modelo'] . ($vehiculo['tipo'] ? " ({$vehiculo['tipo']})" : '')) : '';
$decimal = fn($v) => $v === null || $v === '' ? '' : number_format((float)$v, 2, ',', '');
?>
<form id="form_mantenimiento" onsubmit="return false;">
    <input type="hidden" name="id_mantenimiento" value="<?= (int)$m['id_mantenimiento'] ?>">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="mant_vehiculo" class="form-label">Vehículo<span class="required">*</span>:</label>
            <?php if ($fijarVehiculo && $vehiculo): ?>
                <input type="hidden" id="mant_vehiculo" name="id_vehiculo" value="<?= (int)$vehiculo['id_vehiculo'] ?>" data-km="<?= (int)$vehiculo['km_actuales'] ?>">
                <input type="text" class="form-control bg-light" value="<?= $h($textoVehiculo) ?>" readonly tabindex="-1">
            <?php else: ?>
                <select class="form-select" id="mant_vehiculo" name="id_vehiculo">
                    <?php if ($vehiculo): ?>
                        <option value="<?= (int)$vehiculo['id_vehiculo'] ?>" data-km="<?= (int)$vehiculo['km_actuales'] ?>" selected><?= $h($textoVehiculo) ?></option>
                    <?php endif; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label for="mant_tipo" class="form-label">Tipo:</label>
            <select class="form-select" id="mant_tipo" name="id_tipo_mantenimiento" onchange="sugerirProximoMantenimiento()">
                <option value="">— Sin tipo (indique la descripción) —</option>
                <?php foreach ($tipos as $t): ?>
                    <option value="<?= (int)$t['id_tipo_mantenimiento'] ?>" data-km="<?= $h($t['intervalo_km']) ?>" data-meses="<?= $h($t['intervalo_meses']) ?>" data-itv="<?= (int)$t['es_itv'] ?>"
                        <?= (int)$t['id_tipo_mantenimiento'] === (int)$m['id_tipo_mantenimiento'] ? 'selected' : '' ?>><?= $h($t['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-3">
            <label for="mant_estado" class="form-label">Estado:</label>
            <select class="form-select" id="mant_estado" name="estado" onchange="cambiarEstadoMantenimiento()">
                <?php foreach (ESTADOS_MANTENIMIENTO as $clave => [$texto]): ?>
                    <option value="<?= $clave ?>" <?= $clave === $m['estado'] ? 'selected' : '' ?>><?= $texto ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-12 mb-3">
            <label for="mant_descripcion" class="form-label">Descripción:</label>
            <input type="text" class="form-control" id="mant_descripcion" name="descripcion" maxlength="255" value="<?= $h($m['descripcion']) ?>" placeholder="Qué se hace o qué se ha hecho">
        </div>

        <div class="col-md-3 mb-3">
            <label for="mant_fecha_inicio" class="form-label" id="etiqueta_fecha_inicio">Fecha<span class="required">*</span>:</label>
            <input type="date" class="form-control" id="mant_fecha_inicio" name="fecha_inicio" value="<?= $h($m['fecha_inicio']) ?>" onchange="sugerirProximoMantenimiento()">
        </div>
        <div class="col-md-3 mb-3">
            <label for="mant_fecha_fin" class="form-label" id="etiqueta_fecha_fin">Fecha de fin:</label>
            <input type="date" class="form-control" id="mant_fecha_fin" name="fecha_fin" value="<?= $h($m['fecha_fin']) ?>" onchange="sugerirProximoMantenimiento()">
        </div>
        <div class="col-md-3 mb-3">
            <label for="mant_km" class="form-label">Km del vehículo:</label>
            <input type="text" inputmode="numeric" class="form-control" id="mant_km" name="km" value="<?= $h($m['km']) ?>" oninput="sugerirProximoMantenimiento()">
        </div>
        <div class="col-md-3 mb-3">
            <label for="mant_coste" class="form-label">Coste (€):</label>
            <input type="text" inputmode="decimal" class="form-control" id="mant_coste" name="coste" value="<?= $h($decimal($m['coste'])) ?>">
        </div>

        <div class="col-md-6 mb-3">
            <label for="mant_taller" class="form-label">Taller (proveedor):</label>
            <select class="form-select" id="mant_taller" name="id_proveedor">
                <?php if ($taller !== null): ?>
                    <option value="<?= (int)$m['id_proveedor'] ?>" selected><?= $h($taller) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-3 mb-3">
            <label for="mant_proxima_fecha" class="form-label">Próximo: fecha</label>
            <input type="date" class="form-control" id="mant_proxima_fecha" name="proxima_fecha" value="<?= $h($m['proxima_fecha']) ?>" onchange="sugerirProximoMantenimiento()">
        </div>
        <div class="col-md-3 mb-3">
            <label for="mant_proximo_km" class="form-label">Próximo: km</label>
            <input type="text" inputmode="numeric" class="form-control" id="mant_proximo_km" name="proximo_km" value="<?= $h($m['proximo_km']) ?>" oninput="sugerirProximoMantenimiento()">
        </div>
        <div class="col-12 mb-3 small text-muted" id="mant_sugerencia"></div>

        <div class="col-md-12 mb-2">
            <label for="mant_obs" class="form-label">Observaciones:</label>
            <textarea class="form-control" id="mant_obs" name="obs" rows="2"><?= $h($m['obs']) ?></textarea>
        </div>
    </div>
</form>
