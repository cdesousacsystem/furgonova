<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
// Load Composer's autoloader
require '../../vendor/autoload.php';
require_once '../../includes/mailer.php';

// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$mail = new PHPMailer(true);

$sqlEmpresa = "SELECT * FROM generales";
$result = $conexion->query($sqlEmpresa);
$filaEmpresa = mysqli_fetch_array($result);
$emailEmpresa = $filaEmpresa['email'];

$id = $_REQUEST['id'];
$motivo = $_REQUEST['motivo'];
$id_anulacion = $_SESSION['login_id'];


$sql = mysqli_query($conexion, "UPDATE vacaciones SET estado = 'pendiente_a', id_anulacion = '$id_anulacion', motivo_anulacion = '$motivo' where id='$id' limit 1");

if ($sql) {
    if ($emailEmpresa != '') {
        enviarNotificacionAnulacion($emailEmpresa, clone $mail);
    } else {
        echo json_encode(array('success' => true, 'message' => 'Solicitud de anulación enviada correctamente.', 'text' => 'Informe al administrador'));
    }
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

function enviarNotificacionAnulacion($email, $mail) {
    try {
        configurarSmtp($mail);
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "NOTIFICACION CONTROL HORARIO";
        $mail->Body = utf8_decode("<p>Hola administrador,<br>
                            Tiene una solicitud de anulación pendiente, por favor entre para consultarla.
                            <br>
                            Un saludo.</p>");
        if (!$mail->send()) {
            echo json_encode(array('success' => true, 'message' => 'Solicitud de anulación enviada correctamente.', 'text' => 'Informe al administrador'));
        } else {
            echo json_encode(array('success' => true, 'message' => '¡Solicitud de anulación enviada correctamente!'));
        }
        $mail->clearAddresses();
        $mail->clearAttachments();
    } catch (Exception $e) {
        echo json_encode(array('success' => true, 'message' => 'Solicitud de anulación enviada correctamente.', 'text' => 'Informe al administrador'));
    }
}