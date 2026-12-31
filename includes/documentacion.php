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

/* ------------------------------------------------------------------------
 * Operaciones completas de los endpoints de documentación de una ficha.
 * Cada módulo (clientes, vehiculos...) tiene endpoints de pocas líneas que
 * comprueban su permiso y llaman a estas funciones. El JS común está en
 * assets/js/documentacion.js.
 * --------------------------------------------------------------------- */

function documentacionResponderJson(array $datos): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos);
    exit;
}

/** Atributo onclick con la ruta como literal JS bien escapado. */
function documentacionOnclick(string $funcion, string $ruta): string
{
    return htmlspecialchars($funcion . '(' . json_encode($ruta, JSON_UNESCAPED_UNICODE) . ')', ENT_QUOTES, 'UTF-8');
}

/** HTML con la miga de pan, las carpetas y los archivos de una carpeta de la ficha. */
function documentacionResponderListado(string $modulo, $id, $url, bool $puedeBorrar, array $carpetasIniciales): void
{
    $carpetaFicha = documentacionCarpetaFicha($modulo, $id);
    $url = documentacionNormalizarRuta($url);
    if ($carpetaFicha === null || $url === null) {
        echo '<div class="alert alert-warning" role="alert">Ruta de documentación no válida.</div>';
        exit;
    }
    documentacionCrearCarpetasIniciales($carpetaFicha, $carpetasIniciales);
    $carpetaActual = $carpetaFicha . $url;
    if (!is_dir($carpetaActual)) {
        echo '<div class="alert alert-warning" role="alert">La carpeta no existe.</div>';
        exit;
    }

    $entradas = glob($carpetaActual . '*') ?: [];
    $carpetas = array_filter($entradas, 'is_dir');
    $archivos = array_filter($entradas, 'is_file');

    echo '<nav aria-label="breadcrumb"><ol class="breadcrumb">';
    echo '<li class="breadcrumb-item"><a onclick="listarDirectorios(\'\')" style="cursor:pointer;">Inicio</a></li>';
    $rutaMiga = '';
    foreach (array_filter(explode('/', $url), 'strlen') as $miga) {
        $rutaMiga .= $miga . '/';
        echo '<li class="breadcrumb-item"><a onclick="' . documentacionOnclick('listarDirectorios', $rutaMiga) . '" style="cursor:pointer;">' . htmlspecialchars($miga) . '</a></li>';
    }
    echo '</ol></nav>';
    echo '<input type="hidden" id="ruta_actual" value="' . htmlspecialchars($url) . '">';

    if ($carpetas) {
        echo '<ul class="list-group">';
        foreach ($carpetas as $carpeta) {
            $nombre = basename($carpeta);
            $ruta = $url . $nombre . '/';
            echo '<li onclick="' . documentacionOnclick('listarDirectorios', $ruta) . '" class="list-group-item d-flex justify-content-between align-items-center" style="cursor:pointer;">';
            echo '<span><i class="fa fa-folder" aria-hidden="true"></i> ' . htmlspecialchars($nombre) . '</span>';
            if ($puedeBorrar) {
                echo '<button type="button" class="btn btn-danger btn-sm" onclick="event.stopPropagation(); ' . documentacionOnclick('borrarArchivo', $ruta) . '"><i class="fa fa-trash" aria-hidden="true"></i></button>';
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
            echo '<button type="button" class="btn btn-primary btn-sm ms-2" onclick="event.stopPropagation(); ' . documentacionOnclick('descargarArchivo', $ruta) . '"><i class="fa-solid fa-download"></i></button>';
            if ($puedeBorrar) {
                echo ' <button type="button" class="btn btn-danger btn-sm" onclick="' . documentacionOnclick('borrarArchivo', $ruta) . '"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            }
            echo '</div></li>';
        }
        echo '</ul>';
    }
    if (!$carpetas && !$archivos) {
        echo '<div class="text-muted small p-2">Carpeta vacía.</div>';
    }
    exit;
}

function documentacionResponderCrearCarpeta(string $modulo, $id, $url, $nombre): void
{
    $carpetaFicha = documentacionCarpetaFicha($modulo, $id);
    $url = documentacionNormalizarRuta($url);
    $nombre = documentacionNombreValido($nombre);
    if ($carpetaFicha === null || $url === null) {
        documentacionResponderJson(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    }
    if ($nombre === null) {
        documentacionResponderJson(['success' => false, 'message' => 'Indique un nombre de carpeta válido.', 'url' => $url]);
    }
    $rutaNueva = $carpetaFicha . $url . $nombre;
    if (file_exists($rutaNueva)) {
        documentacionResponderJson(['success' => false, 'message' => 'Ya existe una carpeta o archivo con ese nombre.', 'url' => $url]);
    }
    $ok = mkdir($rutaNueva, 0775, true);
    documentacionResponderJson(['success' => $ok, 'message' => $ok ? 'Carpeta creada correctamente.' : 'No se pudo crear la carpeta.', 'url' => $url]);
}

function documentacionResponderSubirArchivo(string $modulo, $id, $url, ?array $archivo): void
{
    $carpetaFicha = documentacionCarpetaFicha($modulo, $id);
    $url = documentacionNormalizarRuta($url);
    if ($carpetaFicha === null || $url === null) {
        documentacionResponderJson(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    }
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        documentacionResponderJson(['success' => false, 'message' => 'No se recibió ningún archivo o hubo un error en la subida.', 'url' => $url]);
    }
    $nombre = documentacionNombreValido($archivo['name']);
    if ($nombre === null || !documentacionExtensionPermitida($nombre)) {
        documentacionResponderJson([
            'success' => false,
            'message' => 'Tipo de archivo no permitido. Formatos admitidos: ' . implode(', ', DOCUMENTACION_EXTENSIONES) . '.',
            'url' => $url,
        ]);
    }
    $carpetaDestino = $carpetaFicha . $url;
    if (!is_dir($carpetaDestino)) {
        mkdir($carpetaDestino, 0775, true);
    }
    if (file_exists($carpetaDestino . $nombre)) {
        documentacionResponderJson(['success' => false, 'message' => 'Ya existe un archivo con el mismo nombre.', 'url' => $url]);
    }
    $ok = move_uploaded_file($archivo['tmp_name'], $carpetaDestino . $nombre);
    documentacionResponderJson(['success' => $ok, 'message' => $ok ? 'Archivo subido correctamente.' : 'Error al guardar el archivo.', 'url' => $url]);
}

/** Borra un archivo o una carpeta vacía (ruta "DNI/" o "DNI/dni.pdf"). */
function documentacionResponderBorrar(string $modulo, $id, $ruta): void
{
    $carpetaFicha = documentacionCarpetaFicha($modulo, $id);
    $ruta = documentacionNormalizarRuta($ruta, true);
    if ($carpetaFicha === null || $ruta === null) {
        documentacionResponderJson(['success' => false, 'message' => 'Ruta de documentación no válida.']);
    }
    $rutaCompleta = $carpetaFicha . $ruta;
    $rutaPadre = documentacionNormalizarRuta(dirname($ruta) === '.' ? '' : dirname($ruta));

    if (!file_exists($rutaCompleta)) {
        documentacionResponderJson(['success' => false, 'message' => 'El archivo o la carpeta no existe.', 'url' => $rutaPadre]);
    }
    if (is_dir($rutaCompleta)) {
        if (count(array_diff(scandir($rutaCompleta), ['.', '..'])) > 0) {
            documentacionResponderJson(['success' => false, 'message' => 'No se puede eliminar la carpeta porque no está vacía.', 'url' => $rutaPadre]);
        }
        $ok = rmdir($rutaCompleta);
        documentacionResponderJson(['success' => $ok, 'message' => $ok ? 'Carpeta eliminada correctamente.' : 'Error al eliminar la carpeta.', 'url' => $rutaPadre]);
    }
    $ok = unlink($rutaCompleta);
    documentacionResponderJson(['success' => $ok, 'message' => $ok ? 'Archivo eliminado correctamente.' : 'Error al eliminar el archivo.', 'url' => $rutaPadre]);
}

function documentacionResponderDescarga(string $modulo, $id, $ruta): void
{
    $carpetaFicha = documentacionCarpetaFicha($modulo, $id);
    $ruta = documentacionNormalizarRuta($ruta, true);
    if ($carpetaFicha === null || $ruta === null || !is_file($carpetaFicha . $ruta)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Documento no encontrado.';
        exit;
    }
    documentacionEnviarArchivo($carpetaFicha . $ruta);
}

/** Elimina toda la documentación de una ficha (al borrar el cliente o el vehículo). */
function documentacionBorrarCarpetaFicha(string $modulo, $id): void
{
    $carpeta = documentacionCarpetaFicha($modulo, $id);
    if ($carpeta === null || !is_dir($carpeta)) {
        return;
    }
    $entradas = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($entradas as $entrada) {
        $entrada->isDir() ? rmdir($entrada->getPathname()) : unlink($entrada->getPathname());
    }
    rmdir($carpeta);
}

/* ------------------------------------------------------------------------
 * Documentación de los clientes
 * --------------------------------------------------------------------- */

/** Carpetas que tiene cada cliente al abrir su documentación por primera vez. */
const CARPETAS_DOCUMENTACION_CLIENTE = ['DNI', 'CARNET', 'CONTRATOS', 'ALBARANES'];
/** Carpetas que el cliente tiene siempre: si faltan (clientes anteriores) se crean al abrir la documentación. */
const CARPETAS_FIJAS_DOCUMENTACION_CLIENTE = ['ALBARANES'];

/** Crea la documentación del cliente (si no la tenía) y sus carpetas fijas. Devuelve la carpeta o null. */
function clienteDocumentacionPreparar($idCliente): ?string
{
    $carpeta = documentacionCarpetaFicha('clientes', $idCliente);
    if ($carpeta === null) {
        return null;
    }
    documentacionCrearCarpetasIniciales($carpeta, CARPETAS_DOCUMENTACION_CLIENTE);
    foreach (CARPETAS_FIJAS_DOCUMENTACION_CLIENTE as $subcarpeta) {
        if (!is_dir($carpeta . $subcarpeta)) {
            mkdir($carpeta . $subcarpeta, 0775, true);
        }
    }
    return $carpeta;
}

/**
 * Carpeta ALBARANES del cliente (absoluta, con barra final), creada si no existe.
 * Todo lo de los albaranes ligados a un cliente (PDF, copia firmada...) se guarda aquí.
 */
function clienteCarpetaAlbaranes($idCliente): ?string
{
    $carpeta = clienteDocumentacionPreparar($idCliente);
    return $carpeta === null ? null : $carpeta . 'ALBARANES/';
}
