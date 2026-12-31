<?php require_once __DIR__ . '/../includes/auth_ajax.php';
// Formulario de reserva, común a body_crear_reserva.php y body_editar_reserva.php. Usa:
//   $r               fila de `reservas` (o los valores iniciales del alta)
//   $esAlta          true en el alta (muestra el estado inicial)
//   $idFormulario    form_crear_reserva | form_editar_reserva
//   $fijarCliente, $fijarVehiculo   el cliente o el vehículo no se pueden cambiar
if (!isset($r, $esAlta, $idFormulario, $fijarCliente, $fijarVehiculo)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/presupuestos_alquiler.php';
$estado = $r['estado'];
$bloqueaVehiculoCliente = $estado !== 'pendiente' && $estado !== 'confirmada';
$bloqueaDevolucion = in_array($estado, ['devuelta', 'cancelada'], true);
// Una reserva ya entregada, devuelta o cancelada no cambia de cliente ni de vehículo.
$fijarCliente = $bloqueaVehiculoCliente || $fijarCliente;
$fijarVehiculo = $bloqueaVehiculoCliente || $fijarVehiculo;

$cliente = null;
if ($r['codigo_cliente']) {
    $stmt = $conex->prepare("SELECT codigo_cliente, TRIM(CONCAT(nombre, ' ', apellidos)) AS nombre, avisos FROM clientes WHERE codigo_cliente = ?");
    $stmt->bind_param('i', $r['codigo_cliente']);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
}
$vehiculo = $r['id_vehiculo'] ? vehiculoParaReserva($conex, (int)$r['id_vehiculo']) : null;
// Extras y condiciones de km y combustible: en una devuelta o cancelada ya no se cambian.
$cerrada = in_array($estado, ESTADOS_RESERVA_CERRADOS, true);
$extrasReserva = $r['id_reserva'] ? array_values(reservaExtrasGuardados($conex, (int)$r['id_reserva'])) : [];
$catalogoExtras = $cerrada ? [] : extrasAlquilerActivos($conex);
// Otros cargos (líneas libres del presupuesto aceptado; en la Fase 5b, los de la devolución). Aquí solo se muestran.
$cargosReserva = $r['id_reserva'] ? reservaCargos($conex, (int)$r['id_reserva']) : [];
$totalCargos = array_sum(array_map(fn($c) => (float)$c['importe'], $cargosReserva));
$presupuestoOrigen = null;
if ($r['id_reserva']) {
    $stmt = $conex->prepare("SELECT id_presupuesto, ejercicio, numero FROM presupuestos_alquiler WHERE id_reserva = ? LIMIT 1");
    $stmt->bind_param('i', $r['id_reserva']);
    $stmt->execute();
    $presupuestoOrigen = $stmt->get_result()->fetch_assoc();
}
$lugares = array_column($conex->query(
    "SELECT lugar FROM (SELECT lugar_recogida AS lugar FROM reservas UNION SELECT lugar_devolucion FROM reservas) l
      WHERE lugar <> '' ORDER BY lugar LIMIT 30")->fetch_all(MYSQLI_NUM), 0);

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$local = fn($fecha) => $fecha ? str_replace(' ', 'T', substr($fecha, 0, 16)) : '';
$decimal = fn($v, int $decimales = 2) => $v === null || $v === '' ? '' : number_format((float)$v, $decimales, ',', '');
$textoVehiculo = $vehiculo ? "{$vehiculo['matricula']} · {$vehiculo['marca']} {$vehiculo['modelo']}" : '';
// Tarifa y condiciones del vehículo, para rellenar el formulario al elegirlo (reservas.js).
$datosVehiculo = fn(array $v) => 'data-precio="' . $h($v['precio_dia']) . '" data-fianza="' . $h($v['fianza']) . '"'
    . ' data-km-dia="' . $h($v['km_dia_incluidos']) . '" data-precio-km="' . $h($v['precio_km_extra']) . '"'
    . ' data-precio-litro="' . $h($v['precio_litro_combustible']) . '" data-deposito="' . $h($v['deposito_litros']) . '"';
$soloLectura = $cerrada ? 'readonly' : '';
?>
<form id="<?= $idFormulario ?>" onsubmit="return false;" data-id="<?= (int)$r['id_reserva'] ?>" data-estado="<?= $h($estado) ?>"
      data-transiciones="<?= $h(json_encode(TRANSICIONES_RESERVA[$estado])) ?>" data-km-vehiculo="<?= $vehiculo ? (int)$vehiculo['km_actuales'] : '' ?>"
      data-km-salida="<?= $h($r['km_salida']) ?>" data-alta="<?= $esAlta ? 1 : 0 ?>" data-cerrada="<?= $cerrada ? 1 : 0 ?>"
      data-extras="<?= $h(json_encode($extrasReserva, JSON_UNESCAPED_UNICODE)) ?>"
      data-catalogo-extras="<?= $h(json_encode($catalogoExtras, JSON_UNESCAPED_UNICODE)) ?>"
      data-total-cargos="<?= $h(round($totalCargos, 2)) ?>">
    <input type="hidden" id="id_reserva" name="id_reserva" value="<?= (int)$r['id_reserva'] ?>">
    <?php if ($presupuestoOrigen): ?>
        <div class="alert alert-info py-1 px-2 small mb-2">
            <i class="fa-solid fa-file-signature"></i> Creada al aceptar el presupuesto
            <b><?= $h(numeroPresupuestoAlquiler((int)$presupuestoOrigen['ejercicio'], (int)$presupuestoOrigen['numero'])) ?></b>.
        </div>
    <?php endif; ?>
    <?php if ($esAlta): ?>
        <div class="d-flex justify-content-end mb-2">
            <div class="d-flex align-items-center gap-2">
                <label for="res_estado" class="form-label m-0">Estado inicial:</label>
                <select class="form-select form-select-sm w-auto" id="res_estado" name="estado">
                    <option value="pendiente">Pendiente</option>
                    <option value="confirmada">Confirmada</option>
                </select>
            </div>
        </div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="res_cliente" class="form-label">Cliente<span class="required">*</span>:</label>
            <?php if ($fijarCliente && $cliente): ?>
                <input type="hidden" id="res_cliente" name="codigo_cliente" value="<?= (int)$cliente['codigo_cliente'] ?>">
                <input type="text" class="form-control bg-light" value="<?= $h($cliente['nombre']) ?>" readonly tabindex="-1">
            <?php else: ?>
                <select class="form-select" id="res_cliente" name="codigo_cliente">
                    <?php if ($cliente): ?>
                        <option value="<?= (int)$cliente['codigo_cliente'] ?>" selected><?= $h($cliente['nombre']) ?></option>
                    <?php endif; ?>
                </select>
            <?php endif; ?>
            <div class="small text-danger mt-1" id="res_avisos_cliente"><?= $cliente && $cliente['avisos'] !== '' ? '<i class="fa-solid fa-triangle-exclamation"></i> ' . $h($cliente['avisos']) : '' ?></div>
        </div>
        <div class="col-md-6 mb-3">
            <label for="res_conductor" class="form-label">Conductor:</label>
            <select class="form-select" id="res_conductor" name="id_conductor" data-seleccionado="<?= $h($r['id_conductor']) ?>">
                <option value="">— Sin asignar (obligatorio para entregar) —</option>
            </select>
            <div class="small mt-1" id="res_info_conductor"></div>
        </div>

        <div class="col-md-6 mb-3">
            <label for="res_vehiculo" class="form-label">Vehículo<span class="required">*</span>:</label>
            <?php if ($fijarVehiculo && $vehiculo): ?>
                <input type="hidden" id="res_vehiculo" name="id_vehiculo" value="<?= (int)$vehiculo['id_vehiculo'] ?>" <?= $datosVehiculo($vehiculo) ?>>
                <input type="text" class="form-control bg-light" value="<?= $h($textoVehiculo) ?>" readonly tabindex="-1">
            <?php else: ?>
                <select class="form-select" id="res_vehiculo" name="id_vehiculo">
                    <?php if ($vehiculo): ?>
                        <option value="<?= (int)$vehiculo['id_vehiculo'] ?>" <?= $datosVehiculo($vehiculo) ?> selected><?= $h($textoVehiculo) ?></option>
                    <?php endif; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="col-md-3 mb-3">
            <label for="res_recogida" class="form-label">Recogida<span class="required">*</span>:</label>
            <input type="datetime-local" class="form-control" id="res_recogida" name="fecha_recogida" value="<?= $h($local($r['fecha_recogida'])) ?>" <?= $bloqueaVehiculoCliente ? 'readonly' : '' ?>>
        </div>
        <div class="col-md-3 mb-3">
            <label for="res_devolucion" class="form-label">Devolución<span class="required">*</span>:</label>
            <input type="datetime-local" class="form-control" id="res_devolucion" name="fecha_devolucion" value="<?= $h($local($r['fecha_devolucion'])) ?>" <?= $bloqueaDevolucion ? 'readonly' : '' ?>>
        </div>
        <div class="col-12 mb-3" id="res_disponibilidad"></div>

        <div class="col-md-6 mb-3">
            <label for="res_lugar_recogida" class="form-label">Lugar de recogida:</label>
            <input type="text" class="form-control" id="res_lugar_recogida" name="lugar_recogida" maxlength="150" list="res_lugares" value="<?= $h($r['lugar_recogida']) ?>">
        </div>
        <div class="col-md-6 mb-3">
            <label for="res_lugar_devolucion" class="form-label">Lugar de devolución:</label>
            <input type="text" class="form-control" id="res_lugar_devolucion" name="lugar_devolucion" maxlength="150" list="res_lugares" value="<?= $h($r['lugar_devolucion']) ?>" placeholder="El mismo que el de recogida">
        </div>
        <datalist id="res_lugares">
            <?php foreach ($lugares as $lugar): ?><option value="<?= $h($lugar) ?>"></option><?php endforeach; ?>
        </datalist>

        <div class="col-md-3 mb-3">
            <label for="res_precio" class="form-label">Precio por día (€):</label>
            <input type="text" inputmode="decimal" class="form-control" id="res_precio" name="precio_dia" value="<?= $h($decimal($r['precio_dia'])) ?>">
        </div>
        <div class="col-md-2 mb-3">
            <label class="form-label">Días:</label>
            <input type="text" class="form-control bg-light text-end" id="res_dias" value="<?= (int)$r['dias'] ?>" readonly tabindex="-1">
        </div>
        <div class="col-md-4 mb-3">
            <label for="res_total" class="form-label">Alquiler (€):</label>
            <div class="input-group">
                <input type="text" inputmode="decimal" class="form-control" id="res_total" name="total" value="<?= $h($decimal($r['total'])) ?>"
                       data-manual="<?= $r['total'] !== null && abs((float)$r['total'] - round((float)$r['precio_dia'] * (int)$r['dias'], 2)) >= 0.005 ? 1 : 0 ?>">
                <button class="btn btn-outline-secondary" type="button" onclick="recalcularTotalReserva(true)" title="Volver a precio × días"><i class="fa-solid fa-calculator"></i></button>
            </div>
            <div class="small text-muted" id="res_info_total"></div>
        </div>
        <div class="col-md-3 mb-3">
            <label for="res_fianza" class="form-label">Fianza (€):</label>
            <input type="text" inputmode="decimal" class="form-control" id="res_fianza" name="fianza" value="<?= $h($decimal($r['fianza'])) ?>">
        </div>

        <div class="col-12 mb-3">
            <div class="border rounded p-2 bg-white">
                <div class="d-flex justify-content-between align-items-baseline mb-1">
                    <span class="fw-semibold"><i class="fa-solid fa-gauge-high"></i> Km y combustible</span>
                    <small class="text-muted">Del tipo de vehículo al reservar. Se cobran al registrar la devolución.</small>
                </div>
                <div class="row g-2">
                    <div class="col-md-3">
                        <label for="res_km_dia" class="form-label small mb-0">Km incluidos por día:</label>
                        <input type="text" inputmode="numeric" class="form-control form-control-sm" id="res_km_dia" name="km_dia_incluidos" placeholder="Sin límite"
                               value="<?= $h($r['km_dia_incluidos']) ?>" <?= $soloLectura ?>>
                    </div>
                    <div class="col-md-3">
                        <label for="res_precio_km" class="form-label small mb-0">€ por km de más:</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="res_precio_km" name="precio_km_extra"
                               value="<?= $h($decimal($r['precio_km_extra'])) ?>" <?= $soloLectura ?>>
                    </div>
                    <div class="col-md-3">
                        <label for="res_deposito" class="form-label small mb-0">Depósito (litros):</label>
                        <input type="text" inputmode="numeric" class="form-control form-control-sm" id="res_deposito" name="deposito_litros"
                               value="<?= $h($r['deposito_litros']) ?>" <?= $soloLectura ?>>
                    </div>
                    <div class="col-md-3">
                        <label for="res_precio_litro" class="form-label small mb-0">€ por litro que falte:</label>
                        <input type="text" inputmode="decimal" class="form-control form-control-sm" id="res_precio_litro" name="precio_litro_combustible"
                               value="<?= $h($decimal($r['precio_litro_combustible'], 3)) ?>" <?= $soloLectura ?>>
                    </div>
                    <div class="col-12 small text-muted" id="res_info_km"></div>
                </div>
            </div>
        </div>

        <div class="col-12 mb-3">
            <div class="border rounded p-2 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold"><i class="fa-solid fa-puzzle-piece"></i> Extras</span>
                    <?php if (!$cerrada): ?>
                        <input type="hidden" name="extras_enviados" value="1">
                        <div class="input-group input-group-sm w-auto">
                            <select class="form-select form-select-sm" id="res_nuevo_extra" aria-label="Extra que se añade">
                                <option value="">— Añadir un extra —</option>
                            </select>
                            <button class="btn btn-outline-success" type="button" onclick="anadirExtraReserva()" title="Añadir el extra"><i class="fa-solid fa-plus"></i></button>
                        </div>
                    <?php endif; ?>
                </div>
                <table class="table table-sm align-middle mb-0">
                    <thead>
                    <tr class="small text-muted">
                        <th>Extra</th>
                        <th>Cobro</th>
                        <th class="text-end">Precio</th>
                        <th class="text-center" style="width: 7rem">Cantidad</th>
                        <th class="text-end">Importe</th>
                        <th style="width: 2.5rem"></th>
                    </tr>
                    </thead>
                    <tbody id="res_extras"></tbody>
                    <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total extras:</th>
                        <th class="text-end" id="res_total_extras"></th>
                        <th></th>
                    </tr>
                    <?php if ($cargosReserva): ?>
                        <?php foreach ($cargosReserva as $cargo): ?>
                            <tr class="small">
                                <td colspan="4" class="text-end">
                                    <?= $h($cargo['concepto']) ?>
                                    <span class="text-muted">(<?= $h(ORIGENES_CARGO_RESERVA[$cargo['origen']] ?? $cargo['origen']) ?>)</span>
                                </td>
                                <td class="text-end"><?= number_format((float)$cargo['importe'], 2, ',', '.') ?> €</td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <th colspan="4" class="text-end">Otros cargos:</th>
                            <th class="text-end"><?= number_format($totalCargos, 2, ',', '.') ?> €</th>
                            <th></th>
                        </tr>
                    <?php endif; ?>
                    <tr>
                        <th colspan="4" class="text-end">Total de la reserva (alquiler + extras<?= $cargosReserva ? ' + otros cargos' : '' ?>):</th>
                        <th class="text-end" id="res_total_reserva"></th>
                        <th></th>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if ($r['km_salida'] !== null || $r['km_entrada'] !== null): ?>
            <div class="col-12 mb-3">
                <div class="border rounded p-2 bg-white small">
                    <?php if ($r['fecha_entrega_real']): ?>
                        <div><b>Entregado</b> el <?= date('d/m/Y H:i', strtotime($r['fecha_entrega_real'])) ?> ·
                            <?= number_format((int)$r['km_salida'], 0, ',', '.') ?> km · combustible <?= NIVELES_COMBUSTIBLE[(int)$r['combustible_salida']] ?? '—' ?></div>
                    <?php endif; ?>
                    <?php if ($r['fecha_devolucion_real']): ?>
                        <div><b>Devuelto</b> el <?= date('d/m/Y H:i', strtotime($r['fecha_devolucion_real'])) ?> ·
                            <?= number_format((int)$r['km_entrada'], 0, ',', '.') ?> km (<?= number_format((int)$r['km_entrada'] - (int)$r['km_salida'], 0, ',', '.') ?> recorridos) ·
                            combustible <?= NIVELES_COMBUSTIBLE[(int)$r['combustible_entrada']] ?? '—' ?>
                            <?php if ((int)$r['combustible_entrada'] < (int)$r['combustible_salida']): ?><span class="text-danger">(menos que a la salida)</span><?php endif; ?>
                            <?php if ($r['fecha_devolucion_real'] > date('Y-m-d H:i:s', strtotime($r['fecha_devolucion']) + MINUTOS_CORTESIA_RESERVA * 60)): ?>
                                <span class="text-danger">· devuelto con retraso (<?= diasAlquiler($r['fecha_recogida'], $r['fecha_devolucion_real']) ?> días reales)</span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="col-md-12 mb-2">
            <label for="res_obs" class="form-label">Observaciones:</label>
            <textarea class="form-control" id="res_obs" name="obs" rows="2"><?= $h($r['obs']) ?></textarea>
        </div>
    </div>
</form>
