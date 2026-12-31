<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/presupuestos_alquiler.php";
require_once __DIR__ . "/../vendor/autoload.php";
requerirPermiso('ver_submenu_reservas_presupuestos');

// PDF del presupuesto para el cliente: ?id_presupuesto=N (&descargar=1 para descargarlo en vez de verlo).
$p = presupuestoLeer($conex, (int)($_GET['id_presupuesto'] ?? 0));
if (!$p) {
    http_response_code(404);
    exit('El presupuesto no existe.');
}
$lineas = presupuestoLineas($conex, (int)$p['id_presupuesto']);
$totalesIva = presupuestoTotalesPorIva($lineas);

$idGeneral = (int)($_SESSION['id_general'] ?? 1);
$stmt = $conex->prepare("SELECT * FROM generales WHERE id_general = ? UNION ALL (SELECT * FROM generales LIMIT 1) LIMIT 1");
$stmt->bind_param('i', $idGeneral);
$stmt->execute();
$empresa = $stmt->get_result()->fetch_assoc() ?: [];

$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$euros = fn($v) => number_format((float)$v, 2, ',', '.') . ' €';
$fecha = fn($v) => $v ? date('d/m/Y', strtotime($v)) : '';
$fechaHora = fn($v) => $v ? date('d/m/Y H:i', strtotime($v)) : '';
$unir = fn(array $partes, string $separador = ' · ') => implode($separador, array_filter(array_map('trim', array_map('strval', $partes)), 'strlen'));

$nombreEmpresa = ($empresa['nombre_comercial'] ?? '') !== '' ? $empresa['nombre_comercial'] : ($empresa['nombre_fiscal'] ?? APP_NOMBRE);
$logo = is_file(__DIR__ . '/../img/logo_empresa.svg') ? realpath(__DIR__ . '/../img/logo_empresa.svg') : null;
$vehiculo = $p['matricula'] ? $p['matricula'] . ' · ' . $p['vehiculo'] . ($p['tipo_vehiculo'] ? ' (' . $p['tipo_vehiculo'] . ')' : '')
    : ($p['tipo_vehiculo'] ? $p['tipo_vehiculo'] . ' (o similar)' : '');
$kmIncluidos = $p['km_dia_incluidos'] === null ? 'Sin límite de km'
    : number_format((int)$p['km_dia_incluidos'] * (int)$p['dias'], 0, ',', '.') . ' km incluidos (' . number_format((int)$p['km_dia_incluidos'], 0, ',', '.') . ' km/día)'
      . ((float)$p['precio_km_extra'] > 0 ? '. Km de más: ' . number_format((float)$p['precio_km_extra'], 2, ',', '.') . ' €/km' : '');
$combustible = (float)$p['precio_litro_combustible'] > 0
    ? 'Se entrega con el depósito a un nivel y debe devolverse igual; el combustible que falte se cobra a '
      . number_format((float)$p['precio_litro_combustible'], 3, ',', '.') . ' €/litro.'
    : 'Se entrega con el depósito a un nivel y debe devolverse igual.';

ob_start();
?>
<style>
    body { font-family: dejavusans, sans-serif; font-size: 9pt; color: #222; }
    h1 { font-size: 16pt; margin: 0; color: #0b3d91; }
    .tabla { width: 100%; border-collapse: collapse; }
    .tabla th { background: #0b3d91; color: #fff; font-weight: bold; padding: 4px 5px; font-size: 8.5pt; }
    .tabla td { padding: 4px 5px; border-bottom: 0.2mm solid #d5dbe3; vertical-align: top; }
    .der { text-align: right; }
    .cen { text-align: center; }
    .caja { border: 0.3mm solid #c9d2de; padding: 6px 8px; }
    .gris { color: #666; }
    .peq { font-size: 7.5pt; }
    .titulo-caja { font-weight: bold; color: #0b3d91; font-size: 8.5pt; text-transform: uppercase; margin-bottom: 3px; }
    .totales td { padding: 3px 6px; }
    .total-final td { font-weight: bold; font-size: 11pt; border-top: 0.5mm solid #0b3d91; }
</style>

<table class="tabla" style="margin-bottom: 10px;">
    <tr>
        <td style="width: 55%; border: none;">
            <?php if ($logo): ?><img src="<?= $h($logo) ?>" style="height: 18mm;"><br><?php endif; ?>
            <?php if (!$logo): ?><b style="font-size: 11pt;"><?= $h($nombreEmpresa) ?></b><br><?php endif; ?>
            <?php if (($empresa['nombre_fiscal'] ?? '') !== '' && ($logo || $empresa['nombre_fiscal'] !== $nombreEmpresa)): ?><?= $h($empresa['nombre_fiscal']) ?><br><?php endif; ?>
            <?php if (($empresa['cif'] ?? '') !== ''): ?>CIF <?= $h($empresa['cif']) ?><br><?php endif; ?>
            <?= $h($unir([$empresa['direccion'] ?? '', $unir([$empresa['cp'] ?? '', $empresa['poblacion'] ?? ''], ' '), $empresa['provincia'] ?? ''], ', ')) ?><br>
            <span class="gris"><?= $h($unir([$empresa['telefono'] ?? '', $empresa['movil'] ?? '', $empresa['email'] ?? '', $empresa['web'] ?? ''])) ?></span>
        </td>
        <td style="width: 45%; border: none;" class="der">
            <h1>PRESUPUESTO</h1>
            <b style="font-size: 12pt;"><?= $h($p['numero_completo']) ?></b><br>
            Fecha: <?= $fecha($p['fecha']) ?><br>
            <?php if ($p['fecha_validez']): ?>Válido hasta: <b><?= $fecha($p['fecha_validez']) ?></b><br><?php endif; ?>
        </td>
    </tr>
</table>

<table style="width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 10px;">
    <tr>
        <td style="width: 49%; vertical-align: top;" class="caja">
            <div class="titulo-caja">Cliente</div>
            <b><?= $h($p['cliente']) ?></b><br>
            <?php if ($p['cliente_cif']): ?><?= $h($p['cliente_cif']) ?><br><?php endif; ?>
            <?php $direccionCliente = $unir([$p['cliente_direccion'], $unir([$p['cliente_cp'], $p['cliente_poblacion']], ' '), $p['cliente_provincia']], ', '); ?>
            <?php if ($direccionCliente !== ''): ?><?= $h($direccionCliente) ?><br><?php endif; ?>
            <span class="gris"><?= $h($unir([$p['cliente_telefono'], $p['cliente_email']])) ?></span>
        </td>
        <td style="width: 2%;"></td>
        <td style="width: 49%; vertical-align: top;" class="caja">
            <div class="titulo-caja">Alquiler</div>
            <b><?= $h($vehiculo) ?></b><br>
            Recogida: <b><?= $fechaHora($p['fecha_recogida']) ?></b><?= $p['lugar_recogida'] !== '' ? ' · ' . $h($p['lugar_recogida']) : '' ?><br>
            Devolución: <b><?= $fechaHora($p['fecha_devolucion']) ?></b><?= ($p['lugar_devolucion'] !== '' ? $p['lugar_devolucion'] : $p['lugar_recogida']) !== '' ? ' · ' . $h($p['lugar_devolucion'] !== '' ? $p['lugar_devolucion'] : $p['lugar_recogida']) : '' ?><br>
            <?= (int)$p['dias'] ?> día(s) de alquiler · <?= $h($kmIncluidos) ?>
        </td>
    </tr>
</table>

<table class="tabla">
    <thead>
    <tr>
        <th style="text-align: left;">Concepto</th>
        <th class="der" style="width: 9%;">Uds.</th>
        <th class="cen" style="width: 8%;">Días</th>
        <th class="der" style="width: 12%;">Precio</th>
        <th class="der" style="width: 9%; white-space: nowrap;">Dto.</th>
        <th class="der" style="width: 8%;">IVA</th>
        <th class="der" style="width: 13%;">Importe</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($lineas as $l): ?>
        <tr>
            <td><?= $h($l['descripcion']) ?><?= $l['comentario'] !== '' ? '<br><span class="gris peq">' . $h($l['comentario']) . '</span>' : '' ?></td>
            <td class="der"><?= rtrim(rtrim(number_format((float)$l['unidades'], 2, ',', '.'), '0'), ',') ?></td>
            <td class="cen"><?= (int)$l['por_dia'] ? (int)$p['dias'] : '—' ?></td>
            <td class="der"><?= $euros($l['precio']) ?><?= (int)$l['por_dia'] ? '<br><span class="gris peq">por día</span>' : '' ?></td>
            <td class="der"><?= (float)$l['descuento'] > 0 ? str_replace(' ', '&nbsp;', rtrim(rtrim(number_format((float)$l['descuento'], 2, ',', '.'), '0'), ',') . ' %') : '' ?></td>
            <td class="der"><?= number_format((float)$l['tipo_iva'], 0, ',', '.') ?> %</td>
            <td class="der"><?= $euros($l['base']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<table style="width: 100%; margin-top: 8px;">
    <tr>
        <td style="width: 50%;"></td>
        <td style="width: 50%;">
            <table class="tabla totales">
                <tr class="gris peq"><td></td><td class="der">Base imponible</td><td class="der">Cuota IVA</td><td class="der">Total</td></tr>
                <?php foreach ($totalesIva as $g): ?>
                    <tr>
                        <td>IVA <?= number_format($g['tipo_iva'], 0, ',', '.') ?> %</td>
                        <td class="der"><?= $euros($g['base']) ?></td>
                        <td class="der"><?= $euros($g['cuota']) ?></td>
                        <td class="der"><?= $euros($g['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-final">
                    <td>TOTAL</td>
                    <td class="der"><?= $euros($p['base']) ?></td>
                    <td class="der"><?= $euros($p['cuota_iva']) ?></td>
                    <td class="der"><?= $euros($p['total']) ?></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="caja" style="margin-top: 10px;">
    <div class="titulo-caja">Condiciones</div>
    <?php if ((float)$p['fianza'] > 0): ?>
        <div>Fianza: <b><?= $euros($p['fianza']) ?></b>, que se entrega al recoger el vehículo y se devuelve al devolverlo en las mismas condiciones. No está incluida en el total.</div>
    <?php endif; ?>
    <div>Kilometraje: <?= $h($kmIncluidos) ?>.</div>
    <div>Combustible: <?= $h($combustible) ?></div>
    <div>Cada día de alquiler son 24 horas desde la hora de recogida; una devolución más tarde de lo previsto puede suponer días adicionales.</div>
</div>

<?php if (trim((string)$p['observaciones']) !== ''): ?>
    <div class="caja" style="margin-top: 8px;">
        <div class="titulo-caja">Observaciones</div>
        <?= nl2br($h($p['observaciones'])) ?>
    </div>
<?php endif; ?>

<?php if (($empresa['texto_legal'] ?? '') !== ''): ?>
    <div class="gris peq" style="margin-top: 10px;"><?= nl2br($h($empresa['texto_legal'])) ?></div>
<?php endif; ?>
<?php
$html = ob_get_clean();

try {
    $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir() . '/mpdf', 'format' => 'A4', 'margin_top' => 12, 'margin_bottom' => 14,
                            'margin_left' => 12, 'margin_right' => 12, 'default_font' => 'dejavusans']);
    $mpdf->SetTitle('Presupuesto ' . $p['numero_completo']);
    $mpdf->SetAuthor($nombreEmpresa);
    $mpdf->SetHTMLFooter('<div style="text-align: right; font-size: 7pt; color: #888;">' . $h($p['numero_completo']) . ' · Página {PAGENO} de {nbpg}</div>');
    $mpdf->WriteHTML($html);
    $mpdf->Output('Presupuesto_' . $p['numero_completo'] . '.pdf', !empty($_GET['descargar']) ? 'D' : 'I');
} catch (\Mpdf\MpdfException $e) {
    error_log('presupuesto_pdf: ' . $e->getMessage());
    http_response_code(500);
    echo 'No se pudo generar el PDF.';
}
