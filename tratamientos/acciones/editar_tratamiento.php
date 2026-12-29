<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$id_articulo = $_REQUEST["id_tratamiento"];
$descripcion = $_REQUEST["descripcion"];
$codigo = $_REQUEST["codigo"];
$duracion = $_REQUEST["duracion"];
$pvp = $_REQUEST["pvp"];
$especialidad = $_REQUEST["especialidad"];
$color = $_REQUEST["color"];
$web = isset($_REQUEST["web"]) ? '1' : '0';
$unicoWeb = isset($_REQUEST["unico_web"]) ? '1' : '0';

$sqlInsertar = "UPDATE articulos SET descripcion1='$descripcion', codigo_articulo='$codigo', duracion=$duracion, pvp1=$pvp, especialidad='$especialidad', color='$color', web='$web', unico_web='$unicoWeb' WHERE id_articulo='$id_articulo'";
$resultInsertar = mysqli_query($conex, $sqlInsertar);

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
    echo json_encode(['success' => true, 'message' => 'Tratamiento editado con éxito.']);
} else {
    // En caso de error, también puedes enviar un mensaje de error
    echo json_encode(['success' => false, 'message' => 'Error al editar tratamiento.']);
}
