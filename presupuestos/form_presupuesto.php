<?php require_once __DIR__ . '/../includes/auth_ajax.php';
// Formulario de presupuesto, común a body_crear_presupuesto.php y body_editar_presupuesto.php. Usa:
//   $p             fila de `presupuestos_alquiler` (o los valores iniciales del alta)
//   $lineas        sus líneas (en el alta, la del alquiler)
//   $esAlta        true en el alta
//   $idFormulario  form_crear_presupuesto | form_editar_presupuesto
//   $editable      false si ya no se puede cambiar (aceptado, rechazado o sin permiso)
if (!isset($p, $lineas, $esAlta, $idFormulario, $editable)) {
    http_response_code(404);
    exit;
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$local = fn($fecha) => $fecha ? str_replace(' ', 'T', substr($fecha, 0, 16)) : '';
$decimal = fn($v, int $decimales = 2) => $v === null || $v === '' ? '' : number_format((float)$v, $decimales, ',', '');
$bloqueo = $editable ? '' : 'disabled';

$cliente = null;
if ($p['codigo_cliente']) {
    $stmt = $conex->prepare("SELECT codigo_cliente, TRIM(CONCAT(nombre, ' ', apellidos)) AS nombre, avisos, bloquear_ventas FROM clientes WHERE codigo_cliente = ?");
    $stmt->bind_param('i', $p['codigo_cliente']);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
}
$tipo = null;
if ($p['id_tipo_vehiculo']) {
    $stmt = $conex->prepare("SELECT id_tipo_vehiculo, nombre FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
    $stmt->bind_param('i', $p['id_tipo_vehiculo']);
    $stmt->execute();
    $tipo = $stmt->get_result()->fetch_assoc();
}
$vehiculo = $p['id_vehiculo'] ? vehiculoParaReserva($conex, (int)$p['id_vehiculo']) : null;
$extrasCatalogo = extrasAlquilerActivos($conex);
// Los extras que ya tiene el presupuesto se pueden conservar aunque ya no se ofrezcan.
$idsExtrasLineas = array_values(array_filter(array_map(fn($l) => $l['tipo'] === 'extra' ? (int)$l['id_extra'] : null, $lineas)));
$lugares = array_column($conex->query(
    "SELECT lugar FROM (SELECT lugar_recogida AS lugar FROM reservas UNION SELECT lugar_devolucion FROM reservas) l
      WHERE lugar <> '' ORDER BY lugar LIMIT 30")->fetch_all(MYSQLI_NUM), 0);
$lineasJs = array_map(fn($l) => [
    'tipo' => $l['tipo'], 'id_extra' => $l['id_extra'] !== null ? (int)$l['id_extra'] : null, 'descripcion' => $l['descripcion'],
    'comentario' => $l['comentario'], 'por_dia' => (int)$l['por_dia'], 'unidades' => (float)$l['unidades'], 'precio' => (float)$l['precio'],
    'descuento' => (float)$l['descuento'], 'tipo_iva' => (float)$l['tipo_iva'],
], $lineas);
?>
<form id="<?= $idFormulario ?>" onsubmit="return false;" data-id="<?= (int)$p['id_presupuesto'] ?>" data-estado="<?= $h($p['estado']) ?>"
      data-estado-visible="<?= $h($p['estado_visible'] ?? $p['estado']) ?>" data-editable="<?= $editable ? 1 : 0 ?>" data-alta="<?= $esAlta ? 1 : 0 ?>"
      data-id-vehiculo="<?= $h($p['id_vehiculo']) ?>" data-id-reserva="<?= $h($p['id_reserva'] ?? '') ?>"
      data-numero="<?= $h($p['numero_completo'] ?? '') ?>"
      data-lineas="<?= $h(json_encode($lineasJs, JSON_UNESCAPED_UNICODE)) ?>"
      data-catalogo-extras="<?= $h(json_encode($extrasCatalogo, JSON_UNESCAPED_UNICODE)) ?>"
      data-extras-permitidos="<?= $h(json_encode($idsExtrasLineas)) ?>"
      data-ivas="<?= $h(json_encode(tiposIvaPresupuesto($conex))) ?>">
    <input type="hidden" name="id_presupuesto" value="<?= (int)$p['id_presupuesto'] ?>">
    <fieldset <?= $bloqueo ?>>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="pre_cliente" class="form-label">Cliente <small class="text-muted">(opcional: se puede vincular después)</small>:</label>
            <div class="d-flex gap-2">
                <div class="flex-grow-1">
                    <select class="form-select" id="pre_cliente" name="codigo_cliente">
                        <?php if ($cliente): ?>
                            <option value="<?= (int)$cliente['codigo_cliente'] ?>" selected><?= $h($cliente['nombre']) ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <?php if ($editable && comprobarPermiso('crear_cliente')): ?>
                    <button type="button" class="btn btn-outline-success text-nowrap" onclick="nuevoClientePresupuesto()"
                            title="Crea el cliente en otra ventana y lo vincula a este presupuesto">
                        <i class="fa-solid fa-user-plus"></i> Nuevo cliente
                    </button>
                <?php endif; ?>
            </div>
            <div class="border rounded p-2 mt-2 bg-light<?= $cliente ? ' d-none' : '' ?>" id="pre_contacto">
                <div class="small text-muted mb-1"><i class="fa-solid fa-circle-info"></i> Sin cliente: indique a quién se hace el presupuesto. Para aceptarlo habrá que vincularlo a un cliente.</div>
                <div class="row g-2">
                    <div class="col-md-12">
                        <input type="text" class="form-control form-control-sm" id="pre_contacto_nombre" name="contacto_nombre" maxlength="150"
                               placeholder="Nombre *" value="<?= $h($p['contacto_nombre'] ?? '') ?>">
                    </div>
                    <div class="col-md-5">
                        <input type="text" class="form-control form-control-sm" id="pre_contacto_telefono" name="contacto_telefono" maxlength="30"
                               placeholder="Teléfono" value="<?= $h($p['contacto_telefono'] ?? '') ?>">
                    </div>
                    <div class="col-md-7">
                        <input type="email" class="form-control form-control-sm" id="pre_contacto_email" name="contacto_email" maxlength="150"
                               placeholder="Email *" value="<?= $h($p['contacto_email'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div class="small text-danger mt-1" id="pre_avisos_cliente"><?php
                $avisos = [];
                if ($cliente && $cliente['bloquear_ventas'] === 's') {
                    $avisos[] = '<b>Este cliente tiene las reservas bloqueadas: no se podrá aceptar el presupuesto.</b>';
                }
                if ($cliente && $cliente['avisos'] !== '') {
                    $avisos[] = $h($cliente['avisos']);
                }
                echo $avisos ? '<i class="fa-solid fa-triangle-exclamation"></i> ' . implode(' · ', $avisos) : '';
            ?></div>
        </div>
        <div class="col-md-3 mb-3">
            <label for="pre_fecha" class="form-label">Fecha<span class="required">*</span>:</label>
            <input type="date" class="form-control" id="pre_fecha" name="fecha" value="<?= $h($p['fecha']) ?>">
        </div>
        <div class="col-md-3 mb-3">
            <label for="pre_validez" class="form-label">Válido hasta:</label>
            <input type="date" class="form-control" id="pre_validez" name="fecha_validez" value="<?= $h($p['fecha_validez']) ?>">
        </div>

        <div class="col-md-6 mb-3">
            <label for="pre_tipo" class="form-label">Tipo de vehículo<span class="required">*</span>:</label>
            <select class="form-select" id="pre_tipo" name="id_tipo_vehiculo">
                <?php if ($tipo): ?>
                    <option value="<?= (int)$tipo['id_tipo_vehiculo'] ?>" selected><?= $h($tipo['nombre']) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="pre_vehiculo" class="form-label">Vehículo concreto <small class="text-muted">(opcional: si no, se elige al aceptar)</small>:</label>
            <select class="form-select" id="pre_vehiculo" name="id_vehiculo">
                <?php if ($vehiculo): ?>
                    <option value="<?= (int)$vehiculo['id_vehiculo'] ?>" selected><?= $h("{$vehiculo['matricula']} · {$vehiculo['marca']} {$vehiculo['modelo']}") ?></option>
                <?php endif; ?>
            </select>
        </div>

        <div class="col-md-3 mb-3">
            <label for="pre_recogida" class="form-label">Recogida<span class="required">*</span>:</label>
            <input type="datetime-local" class="form-control" id="pre_recogida" name="fecha_recogida" value="<?= $h($local($p['fecha_recogida'])) ?>">
        </div>
        <div class="col-md-3 mb-3">
            <label for="pre_devolucion" class="form-label">Devolución<span class="required">*</span>:</label>
            <input type="datetime-local" class="form-control" id="pre_devolucion" name="fecha_devolucion" value="<?= $h($local($p['fecha_devolucion'])) ?>">
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label">Días:</label>
            <input type="text" class="form-control bg-light text-end" id="pre_dias" value="<?= (int)$p['dias'] ?>" readonly tabindex="-1">
        </div>
        <div class="col-md-4 mb-3">
            <label for="pre_fianza" class="form-label">Fianza (€) <small class="text-muted">(no se suma al total)</small>:</label>
            <input type="text" inputmode="decimal" class="form-control" id="pre_fianza" name="fianza" value="<?= $h($decimal($p['fianza'])) ?>">
        </div>
        <div class="col-12 mb-3" id="pre_disponibilidad"></div>

        <div class="col-md-6 mb-3">
            <label for="pre_lugar_recogida" class="form-label">Lugar de recogida:</label>
            <input type="text" class="form-control" id="pre_lugar_recogida" name="lugar_recogida" maxlength="150" list="pre_lugares" value="<?= $h($p['lugar_recogida']) ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label for="pre_lugar_devolucion" class="form-label">Lugar de devolución:</label>
            <input type="text" class="form-control" id="pre_lugar_devolucion" name="lugar_devolucion" maxlength="150" list="pre_lugares" value="<?= $h($p['lugar_devolucion']) ?>" placeholder="El mismo que el de recogida">
        </div>
        <datalist id="pre_lugares">
            <?php foreach ($lugares as $lugar): ?><option value="<?= $h($lugar) ?>"></option><?php endforeach; ?>
        </datalist>

        <div class="col-12 mb-3">
            <div class="border rounded p-2 bg-white">
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fw-semibold"><i class="fa-solid fa-gauge-high"></i> Km y combustible</span>
                    <small class="text-muted">Del tipo de vehículo. Pasan a la reserva al aceptar.</small>
                </div>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label for="pre_km_dia" class="form-label small mb-0">Km incluidos por día:</label>
                        <input type="text" inputmode="numeric" class="form-control form-control-sm" id="pre_km_dia" name="km_dia_incluidos" placeholder="Sin límite" value="<?= $h($p['km_dia_incluidos']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="pre_precio_km" class="form-label small mb-0">€ por km de más:</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="pre_precio_km" name="precio_km_extra" value="<?= $h($decimal($p['precio_km_extra'])) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="pre_deposito" class="form-label small mb-0">Depósito (litros):</label>
                        <input type="text" inputmode="numeric" class="form-control form-control-sm" id="pre_deposito" name="deposito_litros" value="<?= $h($p['deposito_litros']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="pre_precio_litro" class="form-label small mb-0">€ por litro que falte:</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="pre_precio_litro" name="precio_litro_combustible" value="<?= $h($decimal($p['precio_litro_combustible'], 3)) ?>">
                    </div>
                    <div class="col-12 small text-muted" id="pre_info_km"></div>
                </div>
            </div>
        </div>

        <div class="col-12 mb-3">
            <div class="border rounded p-2 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-semibold"><i class="fa-solid fa-list"></i> Líneas</span>
                    <?php if ($editable): ?>
                        <div class="d-flex gap-2">
                            <div class="input-group input-group-sm w-auto">
                                <select class="form-select form-select-sm" id="pre_nuevo_extra" aria-label="Extra que se añade">
                                    <option value="">— Añadir un extra —</option>
                                </select>
                                <button class="btn btn-outline-success" type="button" onclick="anadirExtraPresupuesto()" title="Añadir el extra"><i class="fa-solid fa-plus"></i></button>
                            </div>
                            <button class="btn btn-outline-success btn-sm" type="button" onclick="anadirLineaLibrePresupuesto()"><i class="fa-solid fa-plus"></i> Otro concepto</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                        <tr class="small text-muted">
                            <th style="width: 2rem"></th>
                            <th style="min-width: 14rem">Concepto</th>
                            <th style="min-width: 10rem">Comentario</th>
                            <th class="text-end" style="width: 6rem">Uds.</th>
                            <th class="text-center" style="width: 5rem">Días</th>
                            <th class="text-end" style="width: 7rem">Precio</th>
                            <th class="text-end" style="width: 5.5rem">Dto. %</th>
                            <th style="width: 6.5rem">IVA</th>
                            <th class="text-end" style="width: 7rem">Importe</th>
                            <th style="width: 2.5rem"></th>
                        </tr>
                        </thead>
                        <tbody id="pre_lineas"></tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-end mt-2">
                    <table class="table table-sm w-auto mb-0 text-end" id="pre_totales">
                        <thead>
                        <tr class="small text-muted"><th>IVA</th><th>Base imponible</th><th>Cuota</th><th>Total</th></tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                        <tr class="fw-bold border-top"><td>Total</td><td id="pre_total_base"></td><td id="pre_total_cuota"></td><td id="pre_total"></td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="small text-muted">Precios sin IVA. Las líneas «por día» se multiplican por los días del alquiler.</div>
            </div>
        </div>

        <div class="col-md-6 mb-2">
            <label for="pre_observaciones" class="form-label">Observaciones <small class="text-muted">(salen en el PDF)</small>:</label>
            <textarea class="form-control" id="pre_observaciones" name="observaciones" rows="3"><?= $h($p['observaciones']) ?></textarea>
        </div>
        <div class="col-md-6 mb-2">
            <label for="pre_observaciones_internas" class="form-label">Observaciones internas <small class="text-muted">(no salen en el PDF)</small>:</label>
            <textarea class="form-control" id="pre_observaciones_internas" name="observaciones_internas" rows="3"><?= $h($p['observaciones_internas']) ?></textarea>
        </div>
    </div>
    </fieldset>
</form>
