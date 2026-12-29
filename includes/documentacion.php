<?php
/**
 * Utilidades para la documentación de una ficha (clientes, y más adelante vehículos).
 *
 * Los archivos viven en <modulo>/documentacion/<id>/... . Esa carpeta tiene un
 * .htaccess que bloquea el acceso directo: las descargas pasan por un endpoint
 * con sesión que usa documentacionEnviarArchivo().
 *
 * Todas las rutas que llegan del navegador son relativas a la carpeta de la
 * ficha y se normalizan aquí: no se admite "..", rutas absolutas ni unidades.
 */

/** Extensiones que se pueden subir (en minúsculas). */
const DOCUMENTACION_EXTENSIONES = [
    'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'bmp', 'tif', 'tiff',
    'doc', 'docx', 'odt', 'rtf', 'txt', 'xls', 'xlsx', 'ods', 'csv',
    'zip', 'rar', '7z', 'eml', 'msg', 'mp4', 'mov',
];

/**
 * Carpeta absoluta de la documentación de una ficha, con barra final.
 * Devuelve null si el id no es válido.
 */
function documentacionCarpetaFicha(string $modulo, $id): ?string
{
    $id = (int)$id;
    if ($id <= 0 || !preg_match('/^[a-z_]+$/', $modulo)) {
        return null;
    }
    return dirname(__DIR__) . '/' . $modulo . '/documentacion/' . $id . '/';
}

/**
 * Normaliza una ruta relativa recibida del navegador.
 * Carpeta: devuelve '' (raíz) o 'A/B/' (con barra final). Archivo: 'A/b.pdf'.
 * Devuelve null si la ruta intenta salir de la carpeta de la ficha.
 */
function documentacionNormalizarRuta($ruta, bool $esArchivo = false): ?string
{
    $ruta = str_replace('\\', '/', (string)$ruta);
    if (strpos($ruta, "\0") !== false) {
        return null;
    }
    $partes = [];
    foreach (explode('/', $ruta) as $parte) {
        $parte = trim($parte);
        if ($parte === '' || $parte === '.') {
            continue;
        }
        if ($parte === '..' || strpbrk($parte, ':*?"<>|') !== false) {
            return null;
        }
        $partes[] = $parte;
    }
    if (!$partes) {
        return $esArchivo ? null : '';
    }
    return implode('/', $partes) . ($esArchivo ? '' : '/');
}

/** Nombre de carpeta o archivo nuevo: sin separadores ni caracteres reservados. */
function documentacionNombreValido($nombre): ?string
{
    $nombre = trim(basename(str_replace('\\', '/', (string)$nombre)));
    if ($nombre === '' || $nombre === '.' || $nombre === '..' || strpbrk($nombre, ':*?"<>|') !== false) {
        return null;
    }
    if (strpos($nombre, '.') === 0) {
        return null; // nada de .htaccess, .user.ini, etc.
    }
    return $nombre;
}

function documentacionExtensionPermitida(string $nombre): bool
{
    $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    return $extension !== '' && in_array($extension, DOCUMENTACION_EXTENSIONES, true);
}

/** Carpetas que se crean en la ficha la primera vez que se abre la documentación. */
function documentacionCrearCarpetasIniciales(string $carpetaFicha, array $subcarpetas): void
{
    if (!is_dir($carpetaFicha)) {
        mkdir($carpetaFicha, 0775, true);
        foreach ($subcarpetas as $subcarpeta) {
            if (!is_dir($carpetaFicha . $subcarpeta)) {
                mkdir($carpetaFicha . $subcarpeta, 0775, true);
            }
        }
    }
}

/** Envía un archivo al navegador como descarga (o en línea si es PDF/imagen) y termina. */
function documentacionEnviarArchivo(string $rutaAbsoluta): void
{
    $nombre = basename($rutaAbsoluta);
    $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
    $tiposEnLinea = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
    ];
    $tipo = $tiposEnLinea[$extension] ?? 'application/octet-stream';
    $disposicion = isset($tiposEnLinea[$extension]) ? 'inline' : 'attachment';
    $nombreSeguro = str_replace(['"', "\r", "\n"], '', $nombre);

    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: ' . $tipo);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($rutaAbsoluta));
    header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreSeguro . '"; filename*=UTF-8\'\'' . rawurlencode($nombre));
    header('Cache-Control: private, no-store');
    readfile($rutaAbsoluta);
    exit;
}
