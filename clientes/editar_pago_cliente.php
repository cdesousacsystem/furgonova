<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/conex.php';
require_once __DIR__ . '/../includes/funciones.php';

if (empty($_SESSION['login_id']) || !comprobarPermiso('ver_submenu_clientes_listado-de-clientes') || !comprobarPermiso('editar_cobro')) {
    echo '<div class="alert alert-danger m-3">No tienes permiso para editar pagos.</div>';
    return;
}

$idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$idPago = filter_input(INPUT_POST, 'id_pago', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
try {
    $stmt = $conex->prepare(
    "SELECT p.*, CONCAT_WS(' ', paciente.nombre, paciente.apellidos) AS paciente,
            CONCAT_WS(' ', facturacion.nombre, facturacion.apellidos) AS facturacion,
            colaborador.nombre AS colaborador, auxiliar.nombre AS auxiliar, fp.nombre AS nombre_forma_pago
     FROM pagos_clientes p
     JOIN clientes paciente ON paciente.codigo_cliente = p.codigo_cliente
     LEFT JOIN clientes facturacion ON facturacion.codigo_cliente = COALESCE(p.codigo_facturacion, p.codigo_cliente)
     LEFT JOIN usuarios colaborador ON colaborador.id_usuario = p.id_colaborador
     LEFT JOIN usuarios auxiliar ON auxiliar.id_usuario = p.id_auxiliar
     LEFT JOIN formas_pago fp ON fp.forma_pago = p.forma_pago
     WHERE p.id = ? AND p.codigo_cliente = ?"
    );
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    $stmt = false;
}
if (!$stmt) {
    echo '<div class="alert alert-danger m-3">No se pudo cargar el editor de pagos. Comprueba que se haya aplicado la actualización de la base de datos.</div>';
    return;
}
$stmt->bind_param('ii', $idPago, $idCliente);
$stmt->execute();
$pago = $stmt->get_result()->fetch_assoc();
if (!$pago) {
    echo '<div class="alert alert-warning m-3">No se ha encontrado ese pago del cliente.</div>';
    return;
}

$_SESSION['csrf_pagos_cliente'] = $_SESSION['csrf_pagos_cliente'] ?? bin2hex(random_bytes(32));
$esc = static function ($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$formatoImporte = static function ($valor): string {
    return number_format((float)$valor, 2, '.', '');
};
$formatoFecha = static function ($valor): string {
    return $valor === '0000-00-00' ? '' : (string)$valor;
};
$codigoFacturacion = $pago['codigo_facturacion'] ?: $idCliente;
?>

    <form id="form_editar_pago_cliente" data-numero-pago="<?= (int)$pago['numero_pago'] ?>"
          data-paciente="<?= $esc($pago['paciente']) ?>">
        <input type="hidden" name="accion" value="editar">
        <input type="hidden" name="id_cliente" value="<?= (int)$idCliente ?>">
        <input type="hidden" name="id_pago" value="<?= (int)$idPago ?>">
        <input type="hidden" name="paga_original" value="<?= $formatoImporte($pago['paga']) ?>">
        <input type="hidden" name="csrf" value="<?= $esc($_SESSION['csrf_pagos_cliente']) ?>">

        <div class="row g-3">
            <section class="col-12 col-xl-6" aria-labelledby="titulo_clinicos_pago">
                <div class="card h-100">
                    <div class="card-header"><h2 class="h6 mb-0" id="titulo_clinicos_pago">Datos clínicos</h2></div>
                    <div class="card-body row g-2 align-content-start">
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="fecha_pago_clinica">Fecha</label>
                            <input class="form-control" id="fecha_pago_clinica" name="fecha" type="date" required value="<?= $esc($formatoFecha($pago['fecha'])) ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="pago_estado">Estado</label>
                            <select class="form-select" id="pago_estado" name="estado">
                                <?php if (!in_array($pago['estado'], ['p', 'e', 'r'], true)): ?>
                                    <option value="" selected>Conservar estado actual</option>
                                <?php endif; ?>
                                <option value="<?= $pago['estado'] === 'e' ? 'e' : 'p' ?>" <?= in_array($pago['estado'], ['p', 'e'], true) ? 'selected' : '' ?>>Previsto</option>
                                <option value="r" <?= $pago['estado'] === 'r' ? 'selected' : '' ?>>Realizado</option>
                            </select>
                        </div>
                        <?php foreach (['colaborador' => 'Colaborador', 'auxiliar' => 'Auxiliar'] as $rol => $nombre): ?>
                            <?php $idUsuario = (int)$pago['id_' . $rol]; ?>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="pago_<?= $rol ?>"><?= $nombre ?></label>
                                <select class="form-select pago-usuario" id="pago_<?= $rol ?>" name="id_<?= $rol ?>">
                                    <option value=""></option>
                                    <?php if ($idUsuario): ?>
                                        <option value="<?= $idUsuario ?>" selected><?= $esc($pago[$rol] ?: 'Usuario nº ' . $idUsuario) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <label class="form-label" for="pago_tratamiento">Cambiar tratamiento</label>
                            <select class="form-select" id="pago_tratamiento"><option></option></select>
                        </div>
                        <div class="col-8">
                            <label class="form-label" for="pago_codigo_articulo">Código</label>
                            <input class="form-control" id="pago_codigo_articulo" name="codigo_articulo" maxlength="255" value="<?= $esc($pago['codigo_articulo']) ?>">
                        </div>
                        <div class="col-4">
                            <label class="form-label" for="pago_actos">Actos</label>
                            <input class="form-control" id="pago_actos" name="actos" type="number" min="0" step="1" required value="<?= (int)$pago['actos'] ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pago_descripcion">Descripción</label>
                            <textarea class="form-control" id="pago_descripcion" name="descripcion" rows="2" maxlength="255"><?= $esc($pago['descripcion']) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="pago_piezas">Piezas</label>
                            <select class="form-select" id="pago_piezas" multiple>
                                <?php foreach ([10, 20, 30, 40] as $cuadrante): ?>
                                    <?php for ($pieza = $cuadrante + 1; $pieza <= $cuadrante + 8; $pieza++): ?>
                                        <option value="<?= $pieza ?>" <?= (int)$pago[$pieza] !== 0 ? 'selected' : '' ?>><?= $pieza ?></option>
                                    <?php endfor; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </section>

            <section class="col-12 col-xl-6" aria-labelledby="titulo_administrativos_pago">
                <div class="card h-100">
                    <div class="card-header"><h2 class="h6 mb-0" id="titulo_administrativos_pago">Datos administrativos</h2></div>
                    <div class="card-body">
                        <div class="row g-2">
                            <div class="col-sm-4">
                                <label class="form-label" for="pago_fecha_plazo">Fecha de plazo</label>
                                <input class="form-control" id="pago_fecha_plazo" name="fecha_plazo" type="date" value="<?= $esc($formatoFecha($pago['fecha_plazo'])) ?>">
                            </div>
                            <?php foreach (['importe_tratamiento' => 'Importe', 'descuento' => 'Descuento (%)', 'debe' => 'Debe', 'paga' => 'Paga'] as $campo => $etiqueta): ?>
                                <div class="col-6 col-sm-2">
                                    <label class="form-label" for="pago_<?= $campo ?>"><?= $etiqueta ?></label>
                                    <input class="form-control" id="pago_<?= $campo ?>" name="<?= $campo ?>" type="number" step="0.01" required
                                           <?= $campo === 'descuento' ? 'min="0" max="100"' : '' ?> value="<?= $formatoImporte($pago[$campo] ?? $pago['debe']) ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="row g-2 mt-2">
                            <div class="col-sm-4">
                                <label class="form-label" for="pago_fecha_pago">Fecha del pago</label>
                                <input class="form-control" id="pago_fecha_pago" name="fecha_pago" type="date" value="<?= $esc($formatoFecha($pago['fecha_pago'])) ?>">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="pago_facturacion">Datos de facturación</label>
                                <select class="form-select" id="pago_facturacion" name="codigo_facturacion" required>
                                    <option value="<?= (int)$codigoFacturacion ?>" selected><?= $esc($pago['facturacion'] ?: 'Cliente nº ' . $codigoFacturacion) ?></option>
                                </select>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" for="pago_forma_pago">Forma de pago</label>
                                <select class="form-select" id="pago_forma_pago" name="forma_pago">
                                    <option value=""></option>
                                    <?php if ($pago['forma_pago']): ?>
                                        <option value="<?= (int)$pago['forma_pago'] ?>" selected><?= $esc($pago['nombre_forma_pago'] ?: 'Forma de pago nº ' . $pago['forma_pago']) ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <p id="resultado_editar_pago" class="mt-3 mb-0" aria-live="polite" hidden></p>
    </form>
