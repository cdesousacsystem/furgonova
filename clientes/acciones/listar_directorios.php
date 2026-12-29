<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
$puedeBorrarArchivo = comprobarPermiso('borrar_archivo-cliente');
$carpetaPrincipal = $_POST['id_cliente'];
$url = isset($_POST['url']) ? $_POST['url'] : '';
$carpetaCliente = '../documentacion/' . $carpetaPrincipal . '/'. $url;
if(!is_dir($carpetaCliente)) {
    // creamos la carpeta si no existe
    mkdir($carpetaCliente, 0777, true);
    // creamos una carpeta por especialidad de la aplicación
    $sql = "SELECT nombre, id FROM especialidades";
    $resultado = $conex->query($sql);
    if ($resultado->num_rows > 0) {
        while ($fila = $resultado->fetch_assoc()) {
            $nombreEspecialidad = $fila['nombre'];
            $idEspecialidad = $fila['id'];
            $carpetaEspecialidad = '../documentacion/' . $carpetaPrincipal . '/' . $nombreEspecialidad;
            if (!is_dir($carpetaEspecialidad)) {
                // creamos la carpeta si no existe
                mkdir($carpetaEspecialidad, 0777, true);
            }
            // buscamos sub_especialidades para esta especialidad
            $sqlSub = "SELECT nombre FROM sub_especialidades WHERE id_especialidad = " . intval($idEspecialidad);
            $resultadoSub = $conex->query($sqlSub);
            if ($resultadoSub && $resultadoSub->num_rows > 0) {
                while ($filaSub = $resultadoSub->fetch_assoc()) {
                    $nombreSub = $filaSub['nombre'];
                    $carpetaSub = $carpetaEspecialidad . '/' . $nombreSub;
                    if (!is_dir($carpetaSub)) {
                        mkdir($carpetaSub, 0777, true);
                    }
                }
            }
        }
    }
}
if (is_dir($carpetaCliente)) {
    //carpetas
    $carpetas = array_filter(glob($carpetaCliente . '*'), 'is_dir');
    //archivos
    $archivos = array_filter(glob($carpetaCliente . '*'), 'is_file');
    //breadcrumbs
    $breadcrumbs = explode('/', trim($url, '/'));
    $breadcrumbPath = '';
    echo '<nav aria-label="breadcrumb">';
    echo '<ol class="breadcrumb">';
    echo '<li class="breadcrumb-item"><a onclick="listarDirectorios(\'\')" style="cursor:pointer;">Inicio</a></li>';
    foreach ($breadcrumbs as $breadcrumb) {
        $breadcrumbPath .= $breadcrumb . '/';
        echo '<li class="breadcrumb-item"><a onclick="listarDirectorios(\'' . $breadcrumbPath . '\')" style="cursor:pointer;">' . htmlspecialchars($breadcrumb) . '</a></li>';
    }
    echo '<input type="hidden" id="ruta_actual" value="' . htmlspecialchars($url) . '">';
    echo '</ol>';
    echo '</nav>';
    if (count($carpetas) > 0) {
        echo '<ul class="list-group">';
        foreach ($carpetas as $carpeta) {
            $nombreCarpeta = basename($carpeta);
            $rutaCarpeta = $url . $nombreCarpeta . '/';
            echo '<li onclick="listarDirectorios(\'' . $rutaCarpeta . '\')" class="list-group-item d-flex justify-content-between align-items-center " style="cursor:pointer;">';
            echo '<span><i class="fa fa-folder" aria-hidden="true"></i> ' . htmlspecialchars($nombreCarpeta) . '</span>';
            if ($puedeBorrarArchivo) {
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); borrarArchivo(\'' . $rutaCarpeta . '\')"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            }
            echo '</li>';
        }
        echo '</ul>';
    } else {
        // creamos la carpeta si no existe
        mkdir($carpetaCliente, 0777, true);
    }
    if (count($archivos) > 0) {
        echo '<ul class="list-group mt-3">';
        foreach ($archivos as $archivo) {
            $nombreArchivo = basename($archivo);
            $rutaArchivo = $url . $nombreArchivo;
            echo '<li class="list-group-item d-flex justify-content-between align-items-center ">';
            echo '<span><i class="fa fa-file" aria-hidden="true"></i> ' . htmlspecialchars($nombreArchivo) . '</span>';
            echo '<div>';
            echo '<button type="button" class="btn btn-primary btn-sm ml-2" onclick="event.stopPropagation(); descargarArchivo(\'' . $rutaArchivo . '\')"><i class="fa-solid fa-download"></i></button>';
            if ($puedeBorrarArchivo) {
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="borrarArchivo(\'' . $rutaArchivo . '\')"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            }
            echo '</div>';
            echo '</li>';
        }
        echo '</ul>';
    }
} else {
    echo '<div class="alert alert-warning" role="alert">La carpeta del cliente no existe.</div>';
}
?>
