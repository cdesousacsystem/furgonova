<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// Controlar parámetros, si no vienen se ponen ''
$nombre = $_REQUEST["nombre"] ?? '';
$username = $_REQUEST["user"] ?? '';
$clave = $_POST["clave"] ?? '';
$clave = hash_password($clave);
$nif = $_REQUEST["nif"] ?? '';
$pin = $_REQUEST["pin"] ?? '';
$fechaNacimiento = !empty($_REQUEST["fecha_nac"]) ? $_REQUEST["fecha_nac"] : '';
$sexo = $_REQUEST["sexo"] ?? '';
$direccion = $_REQUEST["direccion"] ?? '';
$cp = $_REQUEST["cp"] ?? '';
$poblacion = $_REQUEST["poblacion"] ?? '';
$provincia = $_REQUEST["provincia"] ?? '';
$telefono = $_REQUEST["tlfn"] ?? '';
$movil = $_REQUEST["movil"] ?? '';
$email = $_REQUEST["email"] ?? '';
$admin = $_REQUEST["admin"] ?? '';
$terminal = $_REQUEST["terminal"] ?? '';
$activo = isset($_REQUEST["activo"]) ? $_REQUEST["activo"] : '';
$geolocalizar = isset($_REQUEST["geolocalizar"]) ? $_REQUEST["geolocalizar"] : '';
$web = !empty($_REQUEST["web"]) ? 1 : 0;
$tarea_web = !empty($_REQUEST["tarea_web"]) ? 1 : 0;
$secSoc = $_REQUEST["sec_soc"] ?? '';
$banco = $_REQUEST["banco"] ?? '';
$obs = $_REQUEST["obs"] ?? '';
$id_horario = !empty($_REQUEST["horario"]) ? $_REQUEST["horario"] : '';
$dias_vacaciones = !empty($_REQUEST["dias_vacaciones"]) ? $_REQUEST["dias_vacaciones"] : '';
$tipo_vacaciones = !empty($_REQUEST["tipo_vacaciones"]) ? $_REQUEST["tipo_vacaciones"] : '';
$id_rol = $_REQUEST["rol"] ?? '';
$id_especialidad = $_REQUEST["especialidad"] ?? '';
$color = $_REQUEST["color"] ?? '';
$consulta = mb_substr(trim($_REQUEST["consulta"] ?? ''), 0, 10, 'UTF-8');
$consultaSql = mysqli_real_escape_string($conexion, $consulta);
$baja = !empty($_REQUEST["baja"]) ? $_REQUEST["baja"] : null;
$motivo_baja = !empty($_REQUEST["motivo_baja"]) ? $_REQUEST["motivo_baja"] : null;

$sqlComprobarPin = "SELECT * FROM usuarios WHERE pin = '" . $pin . "'";
$resultadoComprobarPin = mysqli_query($conexion, $sqlComprobarPin);
if (mysqli_num_rows($resultadoComprobarPin) > 0 && !empty($pin)) {
    $fila = mysqli_fetch_array($resultadoComprobarPin);
    $nombre_usuario = $fila['nombre'];
    $message = "El PIN '$pin' ya existe y pertenece a $nombre_usuario";
    echo json_encode(['success' => false, 'message' => $message]);
} else {
    //si tarea_web es 1 ponemos todos los demas usuarios con tarea_web a 0
    if ($tarea_web == 1) {
        $sqlActualizarTareaWeb = "UPDATE usuarios SET tarea_web = 0";
        mysqli_query($conexion, $sqlActualizarTareaWeb);
    }
    $sqlInsertar = "INSERT INTO usuarios
    (
        nombre,
        user,
        clave,
        admin,
        terminal,
        activo,
        geolocalizar,
        web,
        tarea_web,
        nif,
        banco,
        sexo,
        direccion,
        cp,
        poblacion,
        provincia,
        telefonos,
        movil,
        email,
        fecha_nac,
        obs,
        sec_soc,
        id_horario,
        pin,
        dias_vacaciones,
        tipo_vacaciones,
        id_rol,
        id_especialidad,
        color,
        consulta,
        baja,
        motivo_baja
    )
    VALUES (
        '$nombre',
        '$username',
        '$clave',
        '$admin',
        '$terminal',
        '$activo',
        '$geolocalizar',
        '$web',
        '$tarea_web',
        '$nif',
        '$banco',
        '$sexo',
        '$direccion',
        '$cp',
        '$poblacion',
        '$provincia',
        '$telefono',
        '$movil',
        '$email',
        " . ($fechaNacimiento ? "'$fechaNacimiento'" : "0000-00-00") . ",
        '$obs',
        '$secSoc',
        '$id_horario',
        '$pin',
        '$dias_vacaciones',
        '$tipo_vacaciones',
        '$id_rol',
        '$id_especialidad',
        '$color',
        '$consultaSql',
        '$baja',
        '$motivo_baja'
    )";
// echo $sqlInsertar;
    $resultInsertar = mysqli_query($conexion, $sqlInsertar);

    if ($resultInsertar) {
        // Obtener el ID del último registro insertado
        $ultimoId = mysqli_insert_id($conexion);
    }

    if ($_FILES['img_usuario']) {
        $uploaddir = "../img_usu/";
        $uploadfile = $uploaddir . $ultimoId . ".jpg";

        // Verifica si la carpeta existe, si no, créala
        if (!is_dir($uploaddir)) {
            mkdir($uploaddir, 0777, true);
        }

        if (is_uploaded_file($_FILES['img_usuario']['tmp_name'])) {
            //revisamos que sea jpg, gif, o png
            if ($_FILES['img_usuario']['type'] == "image/jpeg" ||
                $_FILES['img_usuario']['type'] == "image/pjpeg" ||
                $_FILES['img_usuario']['type'] == "image/gif" ||
                $_FILES['img_usuario']['type'] == "image/png") {

                // Para subir la imagen redimensionada
                $max = 448; // Anchura o altura que no quieres que se pase
                $pic = $_FILES['img_usuario']['tmp_name']; // o lo que te llega por HTTP

                // Cargar la imagen basada en su tipo
                if ($_FILES['img_usuario']['type'] == "image/gif") {
                    $im = imagecreatefromgif($pic);
                } else if ($_FILES['img_usuario']['type'] == "image/png") {
                    $im = imagecreatefrompng($pic);
                } else {
                    $im = imagecreatefromjpeg($pic);
                }

                $x = imagesx($im);
                $y = imagesy($im);
                if ($x >= $y) {
                    $nx = $max;
                    $ny = $max * $y / $x;
                } else {
                    $ny = $max;
                    $nx = $max * $x / $y;
                }

                // Redimensionar y guardar la imagen basada en su tipo
                if ($_FILES['img_usuario']['type'] == "image/gif") {
                    $img = imagecreate($nx, $ny);
                    $blanco = imagecolorallocate($img, 255, 255, 255);
                    imagecolortransparent($img, $blanco);
                    imagecopyresampled($img, $im, 0, 0, 0, 0, $nx, $ny, $x, $y);
                    imagegif($img, $uploadfile);
                } else if ($_FILES['img_usuario']['type'] == "image/png") {
                    $img = imagecreatetruecolor($nx, $ny);
                    imagealphablending($img, false);
                    imagecopyresampled($img, $im, 0, 0, 0, 0, $nx, $ny, $x, $y);
                    imagesavealpha($img, true);
                    imagepng($img, $uploadfile);
                } else {
                    $img = imagecreatetruecolor($nx, $ny);
                    imagecopyresampled($img, $im, 0, 0, 0, 0, $nx, $ny, $x, $y);
                    imagejpeg($img, $uploadfile, 80);
                }

                imagedestroy($img);
            }
        }
    }
    if($resultInsertar) {
    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al insertar usuario.']);
    }
}
