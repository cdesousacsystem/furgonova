<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

/** Carpetas que tiene cada cliente la primera vez que se abre su documentación. */
const CARPETAS_INICIALES_CLIENTE = ['DNI', 'CARNET', 'CONTRATOS'];

$puedeBorrarArchivo = comprobarPermiso('borrar_archivo-cliente');
$carpetaFicha = documentacionCarpetaFicha('clientes', $_POST['id_cliente'] ?? 0);
$url = documentacionNormalizarRuta($_POST['url'] ?? '');

if ($carpetaFicha === null || $url === null) {
    echo '<div class="alert alert-warning" role="alert">Ruta de documentación no válida.</div>';
    exit;
}

documentacionCrearCarpetasIniciales($carpetaFicha, CARPETAS_INICIALES_CLIENTE);
$carpetaActual = $carpetaFicha . $url;
if (!is_dir($carpetaActual)) {
    echo '<div class="alert alert-warning" role="alert">La carpeta no existe.</div>';
    exit;
}

/** Atributo onclick con la ruta como literal JS bien escapado. */
function jsRuta(string $funcion, string $ruta): string
{
    return htmlspecialchars($funcion . '(' . json_encode($ruta, JSON_UNESCAPED_UNICODE) . ')', ENT_QUOTES, 'UTF-8');
}

$entradas = glob($carpetaActual . '*') ?: [];
$carpetas = array_filter($entradas, 'is_dir');
$archivos = array_filter($entradas, 'is_file');

echo '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
echo '<li class="breadcrumb-item"><a onclick="listarDirectorios(\'\')" style="cursor:pointer;">Inicio</a></li>';
$rutaMiga = '';
foreach (array_filter(explode('/', $url), 'strlen') as $miga) {
    $rutaMiga .= $miga . '/';
    echo '<li class="breadcrumb-item"><a onclick="' . jsRuta('listarDirectorios', $rutaMiga) . '" style="cursor:pointer;">' . htmlspecialchars($miga) . '</a></li>';
}
echo '</ol></nav>';
echo '<input type="hidden" id="ruta_actual" value="' . htmlspecialchars($url) . '">';

if ($carpetas) {
    echo '<ul class="list-group">';
    foreach ($carpetas as $carpeta) {
        $nombre = basename($carpeta);
        $ruta = $url . $nombre . '/';
        echo '<li onclick="' . jsRuta('listarDirectorios', $ruta) . '" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">';
        echo '<span><i class="fa fa-folder" aria-hidden="true"></i> ' . htmlspecialchars($nombre) . '</span>';
        if ($puedeBorrarArchivo) {
            echo '<button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); ' . jsRuta('borrarArchivo', $ruta) . '"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        }
        echo '</li>';
    }
    echo '</ul>';
}

if ($archivos) {
    echo '<ul class="list-group mt-3">';
    foreach ($archivos as $archivo) {
        $nombre = basename($archivo);
        $ruta = $url . $nombre;
        echo '<li class="list-group-item d-flex justify-content-between align-items-center">';
        echo '<span><i class="fa fa-file" aria-hidden="true"></i> ' . htmlspecialchars($nombre) . '</span>';
        echo '<div>';
        echo '<button type="button" class="btn btn-primary btn-sm ms-2" onclick="event.stopPropagation(); ' . jsRuta('descargarArchivo', $ruta) . '"><i class="fa-solid fa-download"></i></button>';
        if ($puedeBorrarArchivo) {
            echo ' <button type="button" class="btn btn-danger btn-sm" onclick="' . jsRuta('borrarArchivo', $ruta) . '"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        }
        echo '</div></li>';
    }
    echo '</ul>';
}

if (!$carpetas && !$archivos) {
    echo '<div class="text-muted small p-2">Carpeta vacía.</div>';
}
