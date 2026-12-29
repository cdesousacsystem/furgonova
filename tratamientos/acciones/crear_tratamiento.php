<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

$descripcion = $_REQUEST["descripcion"];
$codigo = $_REQUEST["codigo"];
$duracion = $_REQUEST["duracion"];
$pvp = $_REQUEST["pvp"];
$especialidad = $_REQUEST["especialidad"];
$color = $_REQUEST["color"] ?? '#ff0000';
$web = isset($_REQUEST["web"]) ? 1 : 0;
$unicoWeb = isset($_REQUEST["unico_web"]) ? 1 : 0;

$sqlInsertar = "INSERT INTO articulos (descripcion1, codigo_articulo, duracion, pvp1, especialidad, color, web, unico_web) VALUES ('$descripcion', '$codigo', $duracion, $pvp, '$especialidad', '$color', $web, $unicoWeb)";

$resultInsertar = mysqli_query($conex, $sqlInsertar);

//capturamos el id del tratamiento que acabamos de crear para guardar la imagen con ese nombre
$id_articulo = mysqli_insert_id($conex);

 if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $uploaddir = "../img_tratamientos/";
        $uploadfile = $uploaddir . $id_articulo . ".jpg";

        // Verifica si la carpeta existe, si no, créala
        if (!is_dir($uploaddir)) {
            mkdir($uploaddir, 0777, true);
        }

        if (is_uploaded_file($_FILES['imagen']['tmp_name'])) {
            // Revisamos que sea jpg, gif, o png
            if ($_FILES['imagen']['type'] == "image/jpeg" ||
                $_FILES['imagen']['type'] == "image/pjpeg" ||
                $_FILES['imagen']['type'] == "image/gif" ||
                $_FILES['imagen']['type'] == "image/png") {

                // Comprobar si ya existe una imagen con el mismo nombre
                if (file_exists($uploadfile)) {
                    // Eliminar el archivo existente
                    unlink($uploadfile);
                }

                // Para subir la imagen redimensionada
                $max = 448; // Anchura o altura que no quieres que se pase
                $pic = $_FILES['imagen']['tmp_name']; // o lo que te llega por HTTP

                // Cargar la imagen basada en su tipo
                if ($_FILES['imagen']['type'] == "image/gif") {
                    $im = imagecreatefromgif($pic);
                } else if ($_FILES['imagen']['type'] == "image/png") {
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
                if ($_FILES['imagen']['type'] == "image/gif") {
                    $img = imagecreate($nx, $ny);
                    $blanco = imagecolorallocate($img, 255, 255, 255);
                    imagecolortransparent($img, $blanco);
                    imagecopyresampled($img, $im, 0, 0, 0, 0, $nx, $ny, $x, $y);
                    imagegif($img, $uploadfile);
                } else if ($_FILES['imagen']['type'] == "image/png") {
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

if ($resultInsertar) {
    // Obtener el ID del último registro insertado
    $ultimoId = strval(mysqli_insert_id($conex));
    // Enviar la respuesta como JSON
    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al insertar tratamiento.']);
}
