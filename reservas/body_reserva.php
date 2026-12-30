<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/reservas.php";
requerirAlgunPermiso(['ver_submenu_reservas_listado', 'ver_submenu_reservas_cronograma', 'ver_submenu_clientes_listado-de-clientes', 'ver_submenu_flota_vehiculos']);

// Formulario de alta / edición de una reserva.
//   id_reserva=N                                     editar
//   codigo_cliente, id_vehiculo, fecha_recogida, fecha_devolucion   valores iniciales del alta
//   fijar_cliente=1 / fijar_vehiculo=1               desde la ficha del cliente o del vehículo
$id = (int)($_POST['id_reserva'] ?? 0);
if ($id > 0) {
    $r = reservaLeer($conex, $id);
    if (!$r) {
        echo '<div class="alert alert-danger">La reserva no existe.</div>';
        exit;
    }
} else {
    $recogida = fechaHoraONull($_POST['fecha_recogida'] ?? '') ?? date('Y-m-d 09:00:00', strtotime('+1 day'));
    $devolucion = fechaHoraONull($_POST['fecha_devolucion'] ?? '');
    if ($devolucion === null || $devolucion <= $recogida) {
        $devolucion = date('Y-m-d H:i:00', strtotime("$recogida +1 day"));
    }
    $r = [
        'id_reserva' => 0, 'estado' => 'pendiente', 'codigo_cliente' => (int)($_POST['codigo_cliente'] ?? 0), 'id_conductor' => null,
        'id_vehiculo' => (int)($_POST['id_vehiculo'] ?? 0), 'fecha_recogida' => $recogida, 'fecha_devolucion' => $devolucion,
        'lugar_recogida' => '', 'lugar_devolucion' => '', 'precio_dia' => null, 'dias' => diasAlquiler($recogida, $devolucion),
        'total' => null, 'fianza' => null, 'obs' => '', 'km_salida' => null, 'km_entrada' => null,
        'combustible_salida' => null, 'combustible_entrada' => null, 'fecha_entrega_real' => null, 'fecha_devolucion_real' => null,
    ];
}
$estado = $r['estado'];
$bloqueaVehiculoCliente = $estado !== 'pendiente' && $estado !== 'confirmada';
$bloqueaDevolucion = in_array($estado, ['devuelta', 'cancelada'], true);
$fijarCliente = $bloqueaVehiculoCliente || (!empty($_POST['fijar_cliente']) && $r['codigo_cliente']);
$fijarVehiculo = $bloqueaVehiculoCliente || (!empty($_POST['fijar_vehiculo']) && $r['id_vehiculo']);

$cliente = null;
if ($r['codigo_cliente']) {
    $stmt = $conex->prepare("SELECT codigo_cliente, TRIM(CONCAT(nombre, ' ', apellidos)) AS nombre, avisos FROM clientes WHERE codigo_cliente = ?");
    $stmt->bind_param('i', $r['codigo_cliente']);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
}
$vehiculo = $r['id_vehiculo'] ? vehiculoParaReserva($conex, (int)$r['id_vehiculo']) : null;
$lugares = array_column($conex->query(
    "SELECT lugar FROM (SELECT lugar_recogida AS lugar FROM reservas UNION SELECT lugar_devolucion FROM reservas) l
      WHERE lugar <> '' ORDER BY lugar LIMIT 30")->fetch_all(MYSQLI_NUM), 0);

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$local = fn($fecha) => $fecha ? str_replace(' ', 'T', substr($fecha, 0, 16)) : '';
$decimal = fn($v) => $v === null || $v === '' ? '' : number_format((float)$v, 2, ',', '');
$textoVehiculo = $vehiculo ? "{$vehiculo['matricula']} · {$vehiculo['marca']} {$vehiculo['modelo']}" : '';
?>
<form id="form_reserva" onsubmit="return false;" data-id="<?= (int)$r['id_reserva'] ?>" data-estado="<?= $h($estado) ?>"
      data-transiciones="<?= $h(json_encode(TRANSICIONES_RESERVA[$estado])) ?>" data-km-vehiculo="<?= $vehiculo ? (int)$vehiculo['km_actuales'] : '' ?>"
      data-km-salida="<?= $h($r['km_salida']) ?>">
    <input type="hidden" name="id_reserva" value="<?= (int)$r['id_reserva'] ?>">
    <?php if (!$id): ?>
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
                <input type="hidden" id="res_vehiculo" name="id_vehiculo" value="<?= (int)$vehiculo['id_vehiculo'] ?>"
                       data-precio="<?= $h($vehiculo['precio_dia']) ?>" data-fianza="<?= $h($vehiculo['fianza']) ?>">
                <input type="text" class="form-control bg-light" value="<?= $h($textoVehiculo) ?>" readonly tabindex="-1">
            <?php else: ?>
                <select class="form-select" id="res_vehiculo" name="id_vehiculo">
                    <?php if ($vehiculo): ?>
                        <option value="<?= (int)$vehiculo['id_vehiculo'] ?>" data-precio="<?= $h($vehiculo['precio_dia']) ?>" data-fianza="<?= $h($vehiculo['fianza']) ?>" selected><?= $h($textoVehiculo) ?></option>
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
            <label for="res_total" class="form-label">Total (€):</label>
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
