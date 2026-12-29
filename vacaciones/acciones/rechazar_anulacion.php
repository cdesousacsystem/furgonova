<?php
require_once "../../includes/conex.php";
// Load Composer's autoloader
require '../../vendor/autoload.php';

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

$id = $_REQUEST['id'];
$sql = "SELECT usuarios.email, usuarios.nombre FROM vacaciones
        JOIN usuarios ON vacaciones.id_usuario = usuarios.id_usuario WHERE id = '$id'";
$result = $conexion->query($sql);
$fila = $result->fetch_assoc();
$email = $fila['email'];
$nombre = $fila['nombre'];

$sql = mysqli_query($conexion, "UPDATE vacaciones SET estado = 'confirmada' where id='$id' limit 1");

if ($sql) {
    if ($email != '') {
        enviarNotificacionAnulacionRechazada($email, clone $mail, $nombre);
    } else {
        echo json_encode(array('success' => true, 'message' => 'Anulación rechazada correctamente.', 'text' => 'Informe al empleado'));
    }
} else {
    echo json_encode(array('success' => false, 'message' => '¡Ha ocurrido un error!'));
}

function enviarNotificacionAnulacionRechazada($email, $mail, $nombre) {
    try {
        $mail->isSMTP();

        $mail->Host = 'clinicagimenezcapataz.com';
        $mail->SMTPAuth = true;
        $mail->Username = "direccion@clinicagimenezcapataz.com";
        $mail->Password = "^2q6B94kz";

        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

        $mail->setFrom( "direccion@clinicagimenezcapataz.com");
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "NOTIFICACION CONTROL HORARIO";
        $mail->Body = utf8_decode("<p>Hola $nombre,<br>
                            Su solicitud de anulación ha sido rechazada.
                            <br>
                            Un saludo.</p>");
        if (!$mail->send()) {
            echo json_encode(array('success' => true, 'message' => 'Anulación rechazada correctamente.', 'text' => 'Informe al empleado'));
        } else {
            echo json_encode(array('success' => true, 'message' => '¡Anulación rechazada correctamente!'));
        }
        $mail->clearAddresses();
        $mail->clearAttachments();
    } catch (Exception $e) {
        echo json_encode(array('success' => true, 'message' => 'Anulación rechazada correctamente.', 'text' => 'Informe al empleado'));
    }
}