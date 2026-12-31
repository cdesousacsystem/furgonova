<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/presupuestos_alquiler_pdf.php";
requerirPermiso('ver_submenu_reservas_presupuestos');

// PDF del presupuesto para el cliente: ?id_presupuesto=N (&descargar=1 para descargarlo en vez de verlo).
$p = presupuestoLeer($conex, (int)($_GET['id_presupuesto'] ?? 0));
if (!$p) {
    http_response_code(404);
    exit('El presupuesto no existe.');
}
try {
    $pdf = presupuestoGenerarPdf($conex, $p);
} catch (\Mpdf\MpdfException $e) {
    error_log('presupuesto_pdf: ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo generar el PDF.');
}
$nombre = presupuestoNombrePdf($p);
header('Content-Type: application/pdf');
header('Content-Length: ' . strlen($pdf));
header('Content-Disposition: ' . (!empty($_GET['descargar']) ? 'attachment' : 'inline') . '; filename="' . $nombre . '"');
header('Cache-Control: private, no-store');
echo $pdf;
