<?php
/**
 * Fotos del DNI y del carné de conducir (frontal y trasera) de un cliente y de
 * sus conductores.
 *
 * Se guardan con la documentación del cliente (clientes/documentacion/<id>/, sin
 * acceso directo), con nombre fijo para poder encontrarlas y sustituirlas:
 *   - cliente:   DNI/dni_frontal.jpg, DNI/dni_trasera.jpg, CARNET/carnet_frontal.jpg, CARNET/carnet_trasera.jpg
 *   - conductor: CONDUCTORES/<id_conductor>/dni_frontal.jpg ... (mismos nombres)
 * La extensión es la del archivo subido. Se ven también en la pestaña DOCUMENTACIÓN.
 */
require_once __DIR__ . '/documentacion.php';

/** clave => [carpeta del cliente, texto] */
const FOTOS_IDENTIDAD = [
    'dni_frontal' => ['DNI', 'DNI (frontal)'],
    'dni_trasera' => ['DNI', 'DNI (trasera)'],
    'carnet_frontal' => ['CARNET', 'Carné de conducir (frontal)'],
    'carnet_trasera' => ['CARNET', 'Carné de conducir (trasera)'],
];
const FOTOS_IDENTIDAD_EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif', 'pdf'];
const FOTOS_IDENTIDAD_TAMANO_MAXIMO = 15 * 1024 * 1024;

/**
 * Fotos que hay que pedir según el tipo de documento: un CIF (empresa) no tiene;
 * el pasaporte no tiene trasera.
 */
function fotosIdentidadRequeridas(string $tipoDocumento): array
{
    $tipoDocumento = strtoupper($tipoDocumento);
    if ($tipoDocumento === 'CIF') {
        return [];
    }
    $claves = array_keys(FOTOS_IDENTIDAD);
    if (!in_array($tipoDocumento, ['DNI', 'NIE'], true)) {
        $claves = array_values(array_diff($claves, ['dni_trasera']));
    }
    return $claves;
}

/** Ruta relativa (sin extensión) de una foto dentro de la documentación del cliente. */
function fotoIdentidadRutaBase(string $clave, int $idConductor = 0): string
{
    return ($idConductor > 0 ? 'CONDUCTORES/' . $idConductor : FOTOS_IDENTIDAD[$clave][0]) . '/' . $clave;
}

/** [clave => ruta relativa del archivo, o null si no está] */
function fotosIdentidadExistentes(int $idCliente, int $idConductor = 0): array
{
    $carpeta = documentacionCarpetaFicha('clientes', $idCliente);
    $fotos = [];
    foreach (array_keys(FOTOS_IDENTIDAD) as $clave) {
        $fotos[$clave] = null;
        if ($carpeta === null) {
            continue;
        }
        $base = fotoIdentidadRutaBase($clave, $idConductor);
        foreach (FOTOS_IDENTIDAD_EXTENSIONES as $extension) {
            if (is_file($carpeta . $base . '.' . $extension)) {
                $fotos[$clave] = $base . '.' . $extension;
                break;
            }
        }
    }
    return $fotos;
}

/**
 * Lee y valida las fotos subidas en $_FILES[<prefijo><clave>]. Comprueba también
 * que estén todas las $requeridas (salvo las que ya existen).
 *
 * @return array{0: array<string, array>, 1: ?string} [clave => archivo de $_FILES, error]
 */
function fotosIdentidadLeerSubidas(array $files, string $prefijo, array $requeridas, array $existentes = []): array
{
    $subidas = [];
    foreach (FOTOS_IDENTIDAD as $clave => [, $texto]) {
        $archivo = $files[$prefijo . $clave] ?? null;
        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($archivo['size'] ?? 0) > FOTOS_IDENTIDAD_TAMANO_MAXIMO) {
            return [[], "$texto: el archivo es demasiado grande (máximo " . (FOTOS_IDENTIDAD_TAMANO_MAXIMO / 1024 / 1024) . ' MB).'];
        }
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
            return [[], "$texto: no se pudo subir el archivo."];
        }
        $extension = strtolower(pathinfo((string)$archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, FOTOS_IDENTIDAD_EXTENSIONES, true)) {
            return [[], "$texto: suba una foto (JPG, PNG, WEBP, HEIC) o un PDF."];
        }
        // El contenido tiene que ser de verdad una imagen o un PDF (no basta la extensión).
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']) ?: '';
        if (strpos($tipo, 'image/') !== 0 && $tipo !== 'application/pdf' && !in_array($extension, ['heic', 'heif'], true)) {
            return [[], "$texto: el archivo no es una imagen ni un PDF."];
        }
        $archivo['extension'] = $extension === 'jpeg' ? 'jpg' : $extension;
        $subidas[$clave] = $archivo;
    }
    $faltan = [];
    foreach ($requeridas as $clave) {
        if (!isset($subidas[$clave]) && empty($existentes[$clave])) {
            $faltan[] = FOTOS_IDENTIDAD[$clave][1];
        }
    }
    if ($faltan) {
        return [[], 'Falta la foto de: ' . implode(', ', $faltan) . '.'];
    }
    return [$subidas, null];
}

/**
 * Guarda las fotos validadas por fotosIdentidadLeerSubidas(), sustituyendo las
 * anteriores (de cualquier extensión). Devuelve false si alguna no se pudo mover.
 */
function fotosIdentidadGuardar(int $idCliente, int $idConductor, array $subidas): bool
{
    $carpeta = documentacionCarpetaFicha('clientes', $idCliente);
    if ($carpeta === null) {
        return false;
    }
    documentacionCrearCarpetasIniciales($carpeta, ['DNI', 'CARNET', 'CONTRATOS']);
    $ok = true;
    foreach ($subidas as $clave => $archivo) {
        $base = $carpeta . fotoIdentidadRutaBase($clave, $idConductor);
        if (!is_dir(dirname($base))) {
            mkdir(dirname($base), 0775, true);
        }
        $nueva = $base . '.' . $archivo['extension'];
        $temporal = $nueva . '.subiendo';
        if (!move_uploaded_file($archivo['tmp_name'], $temporal)) {
            $ok = false;
            continue;
        }
        foreach (FOTOS_IDENTIDAD_EXTENSIONES as $extension) {
            if (is_file($base . '.' . $extension)) {
                unlink($base . '.' . $extension);
            }
        }
        $ok = rename($temporal, $nueva) && $ok;
    }
    return $ok;
}

/** Borra la carpeta de fotos de un conductor (al borrarlo del todo). */
function fotosIdentidadBorrarConductor(int $idCliente, int $idConductor): void
{
    $carpeta = documentacionCarpetaFicha('clientes', $idCliente);
    if ($carpeta === null || $idConductor <= 0 || !is_dir($carpeta . 'CONDUCTORES/' . $idConductor)) {
        return;
    }
    foreach (glob($carpeta . 'CONDUCTORES/' . $idConductor . '/*') ?: [] as $archivo) {
        is_file($archivo) && unlink($archivo);
    }
    @rmdir($carpeta . 'CONDUCTORES/' . $idConductor);
}

/** ¿El conductor es el propio cliente? (mismo documento: entonces valen las fotos del cliente) */
function conductorEsElCliente(mysqli $conex, int $idCliente, string $documento): bool
{
    if ($documento === '') {
        return false;
    }
    $stmt = $conex->prepare("SELECT 1 FROM clientes WHERE codigo_cliente = ? AND cif = ?");
    $stmt->bind_param('is', $idCliente, $documento);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/**
 * HTML de los cuatro campos de foto. $prefijoId/$prefijoNombre distinguen el alta
 * del cliente, la ficha y el conductor. $existentes = fotosIdentidadExistentes(),
 * $urlVer = URL de la foto sin la clave (se añade "&clave=...").
 */
function fotosIdentidadCampos(string $prefijoId, ?string $prefijoNombre, array $existentes = [], string $urlVer = ''): string
{
    $html = '<div class="row g-2">';
    foreach (FOTOS_IDENTIDAD as $clave => [, $texto]) {
        $id = $prefijoId . $clave;
        $html .= '<div class="col-md-3 col-6" data-foto-identidad="' . $clave . '">'
            . '<label for="' . $id . '" class="form-label small mb-1">' . htmlspecialchars($texto)
            . '<span class="required foto-requerida">*</span>:</label>'
            . '<input type="file" class="form-control form-control-sm" id="' . $id . '"'
            . ($prefijoNombre !== null ? ' name="' . $prefijoNombre . $clave . '"' : '')
            . ' accept="image/*,.heic,.heif,application/pdf">'
            . '<div class="small mt-1 foto-actual">';
        if (!empty($existentes[$clave])) {
            $html .= '<a href="' . htmlspecialchars($urlVer . '&clave=' . $clave) . '" target="_blank" class="text-success">'
                . '<i class="fa-solid fa-circle-check"></i> Ver la actual</a> <span class="text-muted">(suba otra para cambiarla)</span>';
        }
        $html .= '</div></div>';
    }
    return $html . '</div>';
}

/**
 * Fotos del formulario de conductor ($_FILES conductor_foto_<clave>). Si el
 * conductor es el propio cliente (mismo documento), valen las fotos del cliente
 * y lo que se suba se guarda como del cliente; si no, se piden las suyas.
 * Solo se exigen a los conductores activos.
 *
 * @return array{0: array, 1: bool, 2: ?string} [subidas, es el cliente, error]
 */
function conductorFotosLeer(mysqli $conex, array $files, int $idCliente, int $idConductor, array $c): array
{
    $esCliente = conductorEsElCliente($conex, $idCliente, (string)$c['documento']);
    $existentes = $esCliente ? fotosIdentidadExistentes($idCliente)
        : ($idConductor > 0 ? fotosIdentidadExistentes($idCliente, $idConductor) : []);
    $requeridas = $c['activo'] ? fotosIdentidadRequeridas((string)$c['tipo_documento']) : [];
    [$subidas, $error] = fotosIdentidadLeerSubidas($files, 'conductor_foto_', $requeridas, $existentes);
    if ($error !== null && $esCliente) {
        $error .= ' (El conductor es el propio cliente: también puede subirlas en la pestaña GENERAL.)';
    }
    return [$subidas, $esCliente, $error];
}
