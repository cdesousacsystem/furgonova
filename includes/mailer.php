<?php
// Configura un PHPMailer con el SMTP definido en includes/config.php.
require_once __DIR__ . '/conex.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Aplica la configuración SMTP y el remitente al objeto PHPMailer.
 * Lanza PHPMailer\PHPMailer\Exception si el SMTP no está configurado,
 * para que el llamador caiga en su rama de "no se pudo notificar".
 */
function configurarSmtp(PHPMailer $mail)
{
    if (SMTP_HOST === '' || SMTP_FROM === '') {
        throw new PHPMailerException('El correo saliente (SMTP) no está configurado.');
    }

    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = SMTP_USER !== '';
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = SMTP_SECURE;
    $mail->Port = SMTP_PORT;
    // Se mantiene el charset por defecto (ISO-8859-1): los cuerpos se generan con utf8_decode().
    $mail->setFrom(SMTP_FROM, SMTP_FROM_NOMBRE);
}
