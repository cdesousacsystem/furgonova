<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/funciones.php";

$puedeBorrarArchivo = comprobarPermiso('borrar_archivo-usuario');
$carpetaPrincipal = $_POST['id_usuario'];
$url = isset($_POST['url']) ? $_POST['url'] : '';
$carpetaUsuario = '../documentacion/' . $carpetaPrincipal . '/' . $url;

if (!is_dir($carpetaUsuario)) {
    mkdir($carpetaUsuario, 0777, true);
}

if (is_dir($carpetaUsuario)) {
    $carpetas = array_filter(glob($carpetaUsuario . '*'), 'is_dir');
    $archivos = array_filter(glob($carpetaUsuario . '*'), 'is_file');

    $breadcrumbs = explode('/', trim($url, '/'));
    $breadcrumbPath = '';
    echo '<nav aria-label="breadcrumb">';
    echo '<ol class="breadcrumb">';
    echo '<li class="breadcrumb-item"><a onclick="listarDirectoriosUsuario(\'\')" style="cursor:pointer;">Inicio</a></li>';
    foreach ($breadcrumbs as $breadcrumb) {
        if ($breadcrumb === '') {
            continue;
        }
        $breadcrumbPath .= $breadcrumb . '/';
        echo '<li class="breadcrumb-item"><a onclick="listarDirectoriosUsuario(\'' . $breadcrumbPath . '\')" style="cursor:pointer;">' . htmlspecialchars($breadcrumb) . '</a></li>';
    }
    echo '<input type="hidden" id="ruta_actual_usuarios" value="' . htmlspecialchars($url) . '">';
    echo '</ol>';
    echo '</nav>';

    if (count($carpetas) > 0) {
        echo '<ul class="list-group">';
        foreach ($carpetas as $carpeta) {
            $nombreCarpeta = basename($carpeta);
            $rutaCarpeta = $url . $nombreCarpeta . '/';
            echo '<li onclick="listarDirectoriosUsuario(\'' . $rutaCarpeta . '\')" class="list-group-item d-flex justify-content-between align-items-center " style="cursor:pointer;">';
            echo '<span><i class="fa fa-folder" aria-hidden="true"></i> ' . htmlspecialchars($nombreCarpeta) . '</span>';
            if ($puedeBorrarArchivo) {
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); borrarArchivoUsuario(\'' . $rutaCarpeta . '\')"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            }
            echo '</li>';
        }
        echo '</ul>';
    } else {
        mkdir($carpetaUsuario, 0777, true);
    }

    if (count($archivos) > 0) {
        echo '<ul class="list-group mt-3">';
        foreach ($archivos as $archivo) {
            $nombreArchivo = basename($archivo);
            $rutaArchivo = $url . $nombreArchivo;
            echo '<li class="list-group-item d-flex justify-content-between align-items-center ">';
            echo '<span><i class="fa fa-file" aria-hidden="true"></i> ' . htmlspecialchars($nombreArchivo) . '</span>';
            echo '<div>';
            echo '<button type="button" class="btn btn-primary btn-sm ml-2" onclick="event.stopPropagation(); descargarArchivoUsuario(\'' . $rutaArchivo . '\')"><i class="fa-solid fa-download"></i></button>';
            if ($puedeBorrarArchivo) {
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="borrarArchivoUsuario(\'' . $rutaArchivo . '\')"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            }
            echo '</div>';
            echo '</li>';
        }
        echo '</ul>';
    }
} else {
    echo '<div class="alert alert-warning" role="alert">La carpeta del usuario no existe.</div>';
}
?>
