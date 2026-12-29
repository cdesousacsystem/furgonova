<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$ejercicio = $_REQUEST['ejercicio'];
$nombre_comercial = $_REQUEST['nombre_comercial'];
$nombre_fiscal = $_REQUEST['nombre_fiscal'];
$cif = $_REQUEST['cif'];
$iban = $_REQUEST['iban'];
$direccion = $_REQUEST['direccion'];
$cp = $_REQUEST['cp'];
$provincia = $_REQUEST['provincia'];
$poblacion = $_REQUEST['poblacion'];
$telefono = $_REQUEST['telefono'];
$movil = $_REQUEST['movil'];
$fax = $_REQUEST['fax'];
$web = $_REQUEST['web'];
$email = $_REQUEST['email'];
$contrasenha_certificado = $_REQUEST['contrasenha_certificado'];
if (isset($_FILES['certificado']) && $_FILES['certificado']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['certificado']['tmp_name'];
    $fileName = $_FILES['certificado']['name'];
    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if ($fileExtension === 'p12') {
        $destPath = __DIR__ . '/../../certificado/certificado_digital.p12';
        if (!is_dir(dirname($destPath))) {
            mkdir(dirname($destPath), 0777, true);
        }
        move_uploaded_file($fileTmpPath, $destPath);
    }
}

$sql = "UPDATE generales SET ejercicio = '$ejercicio', nombre_comercial = '$nombre_comercial', nombre_fiscal = '$nombre_fiscal', cif = '$cif', iban = '$iban', direccion = '$direccion', cp = '$cp', provincia = '$provincia', poblacion = '$poblacion', telefono = '$telefono', movil = '$movil', fax = '$fax', web = '$web', email = '$email', contrasenha_certificado = '$contrasenha_certificado' WHERE id_general = '1'";
$result = mysqli_query($conexion, $sql);