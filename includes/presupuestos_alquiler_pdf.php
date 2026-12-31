<?php
/**
 * PDF del presupuesto de alquiler (plantilla en presupuestos/plantilla_pdf.php).
 * Lo usan presupuestos/presupuesto_pdf.php (verlo o descargarlo) y
 * presupuestos/acciones/enviar_presupuesto.php (adjuntarlo al email).
 */
require_once __DIR__ . '/presupuestos_alquiler.php';
require_once __DIR__ . '/../vendor/autoload.php';

/** Nombre del archivo: Presupuesto_P2027-0001.pdf */
function presupuestoNombrePdf(array $p): string
{
    return 'Presupuesto_' . $p['numero_completo'] . '.pdf';
}

/**
 * Genera el PDF de $p (fila de presupuestoLeer()) y devuelve su contenido.
 * Lanza \Mpdf\MpdfException si no se puede generar.
 */
function presupuestoGenerarPdf(mysqli $conex, array $p): string
{
    $html = '';
    $nombreEmpresa = APP_NOMBRE;
    include __DIR__ . '/../presupuestos/plantilla_pdf.php';

    $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir() . '/mpdf', 'format' => 'A4', 'margin_top' => 12, 'margin_bottom' => 14,
                            'margin_left' => 12, 'margin_right' => 12, 'default_font' => 'dejavusans']);
    $mpdf->SetTitle('Presupuesto ' . $p['numero_completo']);
    $mpdf->SetAuthor($nombreEmpresa);
    $mpdf->SetHTMLFooter('<div style="text-align: right; font-size: 7pt; color: #888;">'
        . htmlspecialchars($p['numero_completo'], ENT_QUOTES, 'UTF-8') . ' · Página {PAGENO} de {nbpg}</div>');
    $mpdf->WriteHTML($html);
    return $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
}

/** Datos de la empresa (generales): la de la sesión o, si no, la primera. */
function presupuestoEmpresa(mysqli $conex): array
{
    $idGeneral = (int)($_SESSION['id_general'] ?? 1);
    $stmt = $conex->prepare("SELECT * FROM generales WHERE id_general = ? UNION ALL (SELECT * FROM generales LIMIT 1) LIMIT 1");
    $stmt->bind_param('i', $idGeneral);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: [];
}
