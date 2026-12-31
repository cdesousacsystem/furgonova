<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/presupuestos_alquiler_pdf.php";
require_once __DIR__ . "/../../includes/mailer.php";
requerirAlgunPermiso(['crear_presupuesto', 'editar_presupuesto']);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

header('Content-Type: application/json; charset=utf-8');

// Envía el PDF del presupuesto por email.
//   POST id_presupuesto, solo_destinatario=1 → {email, nombre, numero, fecha_envio, email_envio}: a quién se enviaría.
//   POST id_presupuesto, email [, mensaje]   → lo envía y guarda el envío (fecha_envio, email_envio).
// Por defecto va al email del cliente o, si el presupuesto no tiene cliente (o el cliente no tiene email), al de contacto.
$p = presupuestoLeer($conex, (int)($_POST['id_presupuesto'] ?? 0));
if (!$p) {
    echo json_encode(['success' => false, 'message' => 'El presupuesto no existe.']);
    exit;
}
$emailPorDefecto = trim((string)$p['cliente_email']) !== '' ? trim((string)$p['cliente_email']) : trim((string)$p['contacto_email']);
if (!empty($_POST['solo_destinatario'])) {
    echo json_encode([
        'success' => true, 'email' => $emailPorDefecto, 'nombre' => $p['cliente'], 'numero' => $p['numero_completo'],
        'fecha_envio' => $p['fecha_envio'], 'email_envio' => $p['email_envio'],
    ]);
    exit;
}

$email = trim((string)($_POST['email'] ?? $emailPorDefecto));
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => $email === '' ? 'Indique el email al que enviar el presupuesto.' : "El email $email no es válido."]);
    exit;
}
$mensaje = mb_substr(trim((string)($_POST['mensaje'] ?? '')), 0, 2000, 'UTF-8');

try {
    $pdf = presupuestoGenerarPdf($conex, $p);
} catch (\Mpdf\MpdfException $e) {
    error_log('enviar_presupuesto (pdf): ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'No se pudo generar el PDF del presupuesto.']);
    exit;
}

$empresa = presupuestoEmpresa($conex);
$nombreEmpresa = ($empresa['nombre_comercial'] ?? '') !== '' ? $empresa['nombre_comercial'] : (($empresa['nombre_fiscal'] ?? '') !== '' ? $empresa['nombre_fiscal'] : APP_NOMBRE);
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$fechaHora = fn($v) => $v ? date('d/m/Y H:i', strtotime($v)) : '';
$vehiculo = $p['tipo_vehiculo'] ?: $p['vehiculo'];
$contactoEmpresa = implode(' · ', array_filter([trim((string)($empresa['telefono'] ?? '')), trim((string)($empresa['email'] ?? ''))]));

$parrafos = [
    'Hola' . ($p['cliente'] ? ' ' . $p['cliente'] : '') . ',',
    "Le enviamos adjunto el presupuesto {$p['numero_completo']} para el alquiler"
        . ($vehiculo ? " de $vehiculo" : '')
        . ' del ' . $fechaHora($p['fecha_recogida']) . ' al ' . $fechaHora($p['fecha_devolucion']) . ' (' . (int)$p['dias'] . ' día' . ((int)$p['dias'] === 1 ? '' : 's') . ').',
    'Total: ' . number_format((float)$p['total'], 2, ',', '.') . ' € (IVA incluido)'
        . ((float)$p['fianza'] > 0 ? '. Fianza: ' . number_format((float)$p['fianza'], 2, ',', '.') . ' €, que se devuelve al devolver el vehículo' : '') . '.',
];
if ($p['fecha_validez']) {
    $parrafos[] = 'El presupuesto es válido hasta el ' . date('d/m/Y', strtotime($p['fecha_validez'])) . '.';
}
if ($mensaje !== '') {
    $parrafos[] = $mensaje;
}
$parrafos[] = 'Para confirmarlo o si tiene cualquier duda, responda a este correo' . ($contactoEmpresa !== '' ? " o contacte con nosotros: $contactoEmpresa" : '') . '.';
$parrafos[] = "Un saludo,\n$nombreEmpresa";

$mail = new PHPMailer(true);
try {
    configurarSmtp($mail);
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    if (($empresa['email'] ?? '') !== '' && filter_var($empresa['email'], FILTER_VALIDATE_EMAIL)) {
        $mail->addReplyTo($empresa['email'], $nombreEmpresa);
    }
    $mail->addAddress($email, (string)$p['cliente']);
    $mail->Subject = "Presupuesto {$p['numero_completo']} · $nombreEmpresa";
    $mail->isHTML(true);
    $mail->Body = '<div style="font-family: Arial, sans-serif; font-size: 14px; color: #222;">'
        . implode('', array_map(fn($parrafo) => '<p>' . nl2br($h($parrafo)) . '</p>', $parrafos)) . '</div>';
    $mail->AltBody = implode("\n\n", $parrafos);
    $mail->addStringAttachment($pdf, presupuestoNombrePdf($p), PHPMailer::ENCODING_BASE64, 'application/pdf');
    $mail->send();
} catch (PHPMailerException $e) {
    error_log('enviar_presupuesto: ' . $e->getMessage() . ' ' . $mail->ErrorInfo);
    echo json_encode(['success' => false, 'message' => SMTP_HOST === '' || SMTP_FROM === ''
        ? 'El correo saliente no está configurado: rellene SMTP_HOST, SMTP_FROM y el resto de datos SMTP en includes/config.php.'
        : 'No se pudo enviar el email: ' . $mail->ErrorInfo]);
    exit;
}

$stmt = $conex->prepare("UPDATE presupuestos_alquiler SET fecha_envio = NOW(), email_envio = ? WHERE id_presupuesto = ?");
$idPresupuesto = (int)$p['id_presupuesto'];
$stmt->bind_param('si', $email, $idPresupuesto);
$stmt->execute();

echo json_encode(['success' => true, 'message' => "Presupuesto {$p['numero_completo']} enviado a $email."]);
