<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Formulario de datos del vehículo. Lo incluyen body_crear_vehiculo.php (alta) y
// body_editar_vehiculo.php (ficha). Usa $vehiculo (fila de `vehiculos` o valores por
// defecto) y $tiposVehiculo (filas de `tipos_vehiculo`).
require_once __DIR__ . '/../../includes/vehiculos.php';
$hv = fn($campo) => htmlspecialchars((string)($vehiculo[$campo] ?? ''), ENT_QUOTES, 'UTF-8');
$numero = fn($campo) => $vehiculo[$campo] === null || $vehiculo[$campo] === '' ? '' : rtrim(rtrim(number_format((float)$vehiculo[$campo], 2, ',', ''), '0'), ',');
$tipoActual = null;
foreach ($tiposVehiculo as $tipo) {
    if ((int)$tipo['id_tipo_vehiculo'] === (int)$vehiculo['id_tipo_vehiculo']) {
        $tipoActual = $tipo;
    }
}
$placeholderPrecio = $tipoActual ? 'Del tipo: ' . number_format((float)$tipoActual['precio_dia_base'], 2, ',', '.') . ' €' : 'Sin tipo';
$placeholderFianza = $tipoActual ? 'Del tipo: ' . number_format((float)$tipoActual['fianza_base'], 2, ',', '.') . ' €' : 'Sin tipo';
?>
<div class="row">
    <div class="col-12"><h6 class="text-primary border-bottom pb-1 mb-2">Identificación</h6></div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_matricula" class="form-label">Matrícula<span class="required">*</span>:</label>
        <input type="text" class="form-control form-control-sm text-uppercase fw-bold" id="vehiculo_matricula" name="matricula"
               maxlength="15" placeholder="1234ABC" value="<?= $hv('matricula') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_marca" class="form-label">Marca<span class="required">*</span>:</label>
        <input type="text" class="form-control form-control-sm" id="vehiculo_marca" name="marca" maxlength="60"
               list="lista_marcas_vehiculo" value="<?= $hv('marca') ?>">
        <datalist id="lista_marcas_vehiculo">
            <?php foreach (['Citroën', 'Fiat', 'Ford', 'Iveco', 'Mercedes-Benz', 'Nissan', 'Opel', 'Peugeot', 'Renault', 'Toyota', 'Volkswagen'] as $marca): ?>
                <option value="<?= $marca ?>">
            <?php endforeach; ?>
        </datalist>
    </div>
    <div class="col-md-3 mb-2">
        <label for="vehiculo_modelo" class="form-label">Modelo<span class="required">*</span>:</label>
        <input type="text" class="form-control form-control-sm" id="vehiculo_modelo" name="modelo" maxlength="80"
               placeholder="Trafic L2H1" value="<?= $hv('modelo') ?>">
    </div>
    <div class="col-md-3 mb-2">
        <label for="vehiculo_tipo" class="form-label">Tipo:</label>
        <select class="form-select form-select-sm" id="vehiculo_tipo" name="id_tipo_vehiculo" onchange="actualizarTarifaTipo()">
            <option value="" data-precio="" data-fianza="">Sin tipo</option>
            <?php foreach ($tiposVehiculo as $tipo): ?>
                <option value="<?= (int)$tipo['id_tipo_vehiculo'] ?>"
                        data-precio="<?= htmlspecialchars($tipo['precio_dia_base']) ?>"
                        data-fianza="<?= htmlspecialchars($tipo['fianza_base']) ?>"
                    <?= (int)$tipo['id_tipo_vehiculo'] === (int)$vehiculo['id_tipo_vehiculo'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tipo['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_estado" class="form-label">Estado:</label>
        <select class="form-select form-select-sm" id="vehiculo_estado" name="estado">
            <?php foreach (ESTADOS_VEHICULO as $clave => [$texto]): ?>
                <option value="<?= $clave ?>" <?= $vehiculo['estado'] === $clave ? 'selected' : '' ?>><?= $texto ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3 mb-2">
        <label for="vehiculo_bastidor" class="form-label">Nº de bastidor (VIN):</label>
        <input type="text" class="form-control form-control-sm text-uppercase" id="vehiculo_bastidor" name="bastidor"
               maxlength="17" value="<?= $hv('bastidor') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_color" class="form-label">Color:</label>
        <input type="text" class="form-control form-control-sm" id="vehiculo_color" name="color" maxlength="40" value="<?= $hv('color') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_fecha_matriculacion" class="form-label">Matriculación:</label>
        <input type="date" class="form-control form-control-sm" id="vehiculo_fecha_matriculacion" name="fecha_matriculacion"
               value="<?= $hv('fecha_matriculacion') ?>">
    </div>

    <div class="col-12 mt-2"><h6 class="text-primary border-bottom pb-1 mb-2">Características</h6></div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_km" class="form-label">Km actuales:</label>
        <input type="number" class="form-control form-control-sm" id="vehiculo_km" name="km_actuales" min="0" step="1"
               value="<?= (int)$vehiculo['km_actuales'] ?>">
    </div>
    <div class="col-md-1 mb-2">
        <label for="vehiculo_plazas" class="form-label">Plazas:</label>
        <input type="number" class="form-control form-control-sm" id="vehiculo_plazas" name="plazas" min="1" max="9"
               value="<?= (int)$vehiculo['plazas'] ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_volumen" class="form-label">Volumen de carga (m³):</label>
        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="vehiculo_volumen" name="volumen_m3"
               value="<?= $numero('volumen_m3') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_carga" class="form-label">Carga útil (kg):</label>
        <input type="number" class="form-control form-control-sm" id="vehiculo_carga" name="carga_kg" min="0" step="1"
               value="<?= $hv('carga_kg') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_combustible" class="form-label">Combustible:</label>
        <select class="form-select form-select-sm" id="vehiculo_combustible" name="combustible">
            <?php foreach (COMBUSTIBLES_VEHICULO as $combustible): ?>
                <option <?= $vehiculo['combustible'] === $combustible ? 'selected' : '' ?>><?= $combustible ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_cambio" class="form-label">Cambio:</label>
        <select class="form-select form-select-sm" id="vehiculo_cambio" name="cambio">
            <?php foreach (CAMBIOS_VEHICULO as $cambio): ?>
                <option <?= $vehiculo['cambio'] === $cambio ? 'selected' : '' ?>><?= $cambio ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-12 mt-2"><h6 class="text-primary border-bottom pb-1 mb-2">Tarifa</h6></div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_precio" class="form-label">Precio por día (€):</label>
        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="vehiculo_precio" name="precio_dia"
               placeholder="<?= htmlspecialchars($placeholderPrecio) ?>" value="<?= $numero('precio_dia') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_fianza" class="form-label">Fianza (€):</label>
        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="vehiculo_fianza" name="fianza"
               placeholder="<?= htmlspecialchars($placeholderFianza) ?>" value="<?= $numero('fianza') ?>">
    </div>
    <div class="col-md-8 mb-2 small text-muted d-flex align-items-end">
        Déjelos vacíos para aplicar la tarifa y la fianza de su tipo de vehículo.
    </div>

    <div class="col-12 mt-2"><h6 class="text-primary border-bottom pb-1 mb-2">ITV y seguro</h6></div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_fecha_itv" class="form-label">Próxima ITV:</label>
        <input type="date" class="form-control form-control-sm" id="vehiculo_fecha_itv" name="fecha_itv" value="<?= $hv('fecha_itv') ?>">
    </div>
    <div class="col-md-2 mb-2">
        <label for="vehiculo_fecha_seguro" class="form-label">Vencimiento del seguro:</label>
        <input type="date" class="form-control form-control-sm" id="vehiculo_fecha_seguro" name="fecha_vto_seguro" value="<?= $hv('fecha_vto_seguro') ?>">
    </div>
    <div class="col-md-4 mb-2">
        <label for="vehiculo_aseguradora" class="form-label">Aseguradora:</label>
        <input type="text" class="form-control form-control-sm" id="vehiculo_aseguradora" name="aseguradora" maxlength="100" value="<?= $hv('aseguradora') ?>">
    </div>
    <div class="col-md-4 mb-2">
        <label for="vehiculo_poliza" class="form-label">Nº de póliza:</label>
        <input type="text" class="form-control form-control-sm" id="vehiculo_poliza" name="poliza" maxlength="50" value="<?= $hv('poliza') ?>">
    </div>

    <div class="col-12 mt-2 mb-2">
        <label for="vehiculo_obs" class="form-label">Observaciones:</label>
        <textarea class="form-control form-control-sm" id="vehiculo_obs" name="obs" rows="3"><?= $hv('obs') ?></textarea>
    </div>
</div>
