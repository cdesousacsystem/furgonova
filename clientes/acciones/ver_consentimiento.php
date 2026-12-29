<?php
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/consentimientos_lopd.php";
require_once __DIR__ . "/../../plantillas_consentimientos/asegurar_campos_plantillas_consentimientos.php";

function limpiarTextoConsentimiento($valor)
{
    $valor = trim((string)$valor);
    $valor = preg_replace('/\s+/u', ' ', $valor);
    return $valor;
}

function extraerDatoConsentimiento($datosDocumento, $clave)
{
    $datosDocumento = (string)$datosDocumento;
    if ($datosDocumento === '') {
        return '';
    }

    if (preg_match('/' . preg_quote($clave, '/') . '\s*:\s*([^,}]+)/u', $datosDocumento, $coincidencias)) {
        return limpiarTextoConsentimiento($coincidencias[1]);
    }

    return '';
}

function escaparHtmlConsentimiento($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sustituirCamposConsentimiento($html, $valores)
{
    return preg_replace_callback(
        '/<span\b([^>]*\bclass=(["\'])([^"\']*\bcampo_[^"\']*)\2[^>]*)>(.*?)<\/span>/isu',
        function ($coincidencias) use ($valores) {
            $atributos = $coincidencias[1];
            $clases = preg_split('/\s+/', trim($coincidencias[3]));
            $contenidoOriginal = $coincidencias[4];
            $valor = '';

            foreach ($clases as $clase) {
                if (isset($valores[$clase])) {
                    $valor = $valores[$clase];
                    break;
                }
            }

            preg_match('/^\s*/u', $contenidoOriginal, $espacioInicial);
            preg_match('/\s*$/u', $contenidoOriginal, $espacioFinal);

            return '<span' . $atributos . '>'
                . ($espacioInicial[0] ?? '')
                . escaparHtmlConsentimiento($valor)
                . ($espacioFinal[0] ?? '')
                . '</span>';
        },
        $html
    );
}

function insertarEnHeadConsentimiento($html, $contenido)
{
    if (preg_match('/<head\b[^>]*>/i', $html)) {
        return preg_replace('/(<head\b[^>]*>)/i', '$1' . "\n" . $contenido, $html, 1);
    }

    return $contenido . $html;
}

function agregarClaseConsentimiento($atributos, $clase)
{
    if (preg_match('/\bclass=(["\'])(.*?)\1/isu', $atributos)) {
        return preg_replace('/\bclass=(["\'])(.*?)\1/isu', 'class=$1$2 ' . $clase . '$1', $atributos, 1);
    }

    return rtrim($atributos) . ' class="' . $clase . '"';
}

function reemplazarUltimaCoincidenciaConsentimiento($html, $patron, $callback)
{
    if (!preg_match_all($patron, $html, $coincidencias, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        return [$html, false];
    }

    $ultima = $coincidencias[count($coincidencias) - 1];
    $reemplazo = $callback($ultima);
    $inicio = $ultima[0][1];
    $longitud = strlen($ultima[0][0]);

    return [substr_replace($html, $reemplazo, $inicio, $longitud), true];
}

function insertarFirmaPacienteEnHueco($html, $urlFirma)
{
    if ($urlFirma === '') {
        return $html;
    }

    $firmaBloque = '<div class="firma-paciente-bloque">'
        . '<img class="firma-paciente-img" src="' . escaparHtmlConsentimiento($urlFirma) . '?v=' . time() . '" alt="Firma del paciente">'
        . '<div class="firma-paciente-texto">Firmado paciente:</div>'
        . '</div>';
    $patronTextoPaciente = '/<div\b([^>]*)>\s*(?:Firma(?:do)?\s+(?:del\s+)?paciente|Firmado\s+paciente)\s*:?\s*<\/div>/isu';
    $patronLineaFirma = '/<div\b((?=[^>]*\bclass=(["\'])(?=[^"\']*\blinea-firma\b)[^"\']*\2)[^>]*)>\s*<\/div>/isu';

    [$htmlConFirma, $insertada] = reemplazarUltimaCoincidenciaConsentimiento(
        $html,
        $patronLineaFirma,
        function ($coincidencia) use ($firmaBloque) {
            $atributos = agregarClaseConsentimiento($coincidencia[1][0], 'firma-paciente-linea');
            return '<div' . $atributos . '>' . $firmaBloque . '</div>';
        }
    );

    if ($insertada) {
        [$htmlSinTextoDuplicado] = reemplazarUltimaCoincidenciaConsentimiento(
            $htmlConFirma,
            $patronTextoPaciente,
            function ($coincidencia) {
                $atributos = agregarClaseConsentimiento($coincidencia[1][0], 'firma-paciente-texto-original');
                return '<div' . $atributos . '>&nbsp;</div>';
            }
        );

        return $htmlSinTextoDuplicado;
    }

    [$htmlConFirma, $insertada] = reemplazarUltimaCoincidenciaConsentimiento(
        $html,
        $patronTextoPaciente,
        function ($coincidencia) use ($firmaBloque) {
            $atributos = agregarClaseConsentimiento($coincidencia[1][0], 'firma-paciente-celda');
            return '<div' . $atributos . '>' . $firmaBloque . '</div>';
        }
    );

    return $htmlConFirma;
}

function marcarRespuestasLopdEnPlantilla($html, $respuestas)
{
    $tablaMarcada = false;

    return preg_replace_callback(
        '/<table\b[^>]*>.*?AUTORIZ.*?<\/table>/isu',
        function ($coincidencia) use ($respuestas, &$tablaMarcada) {
            if ($tablaMarcada) {
                return $coincidencia[0];
            }

            $tablaMarcada = true;
            $tabla = $coincidencia[0];
            foreach (array_keys(preguntasLopdConsentimiento()) as $clave) {
                $respuesta = normalizarRespuestaLopd($respuestas[$clave] ?? '');
                $si = $respuesta === 'si' ? 'X' : '___';
                $no = $respuesta === 'no' ? 'X' : '___';
                $tabla = preg_replace(
                    '/<tr>\s*<td>\s*___\s*<\/td>\s*<td>\s*___\s*<\/td>/isu',
                    '<tr><td>' . $si . '</td><td>' . $no . '</td>',
                    $tabla,
                    1
                );
            }

            return $tabla;
        },
        $html,
        1
    );
}

function insertarFirmaTecnicoEnHueco($html, $urlFirma)
{
    if ($urlFirma === '') {
        return $html;
    }

    $firmaBloque = '<div class="firma-tecnico-bloque">'
        . '<img class="firma-tecnico-img" src="' . escaparHtmlConsentimiento($urlFirma) . '?v=' . time() . '" alt="Firma del tecnico">'
        . '<div class="firma-tecnico-texto">Firmado facultativo:</div>'
        . '</div>';
    $patronTextoTecnico = '/<div\b([^>]*)>\s*(?:Firma(?:do)?\s+(?:del\s+)?(?:facultativo|t(?:&eacute;|é|e)cnico|dentista)|Firmado\s+(?:facultativo|t(?:&eacute;|é|e)cnico|dentista))\s*:?\s*<\/div>/isu';
    $patronLineaFirma = '/<div\b((?=[^>]*\bclass=(["\'])(?=[^"\']*\blinea-firma\b)[^"\']*\2)[^>]*)>\s*<\/div>/isu';

    if (preg_match_all($patronLineaFirma, $html, $coincidencias, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
        $indice = count($coincidencias) >= 2 ? count($coincidencias) - 2 : count($coincidencias) - 1;
        $coincidencia = $coincidencias[$indice];
        $atributos = agregarClaseConsentimiento($coincidencia[1][0], 'firma-tecnico-linea');
        $reemplazo = '<div' . $atributos . '>' . $firmaBloque . '</div>';
        $htmlConFirma = substr_replace($html, $reemplazo, $coincidencia[0][1], strlen($coincidencia[0][0]));

        [$htmlSinTextoDuplicado] = reemplazarUltimaCoincidenciaConsentimiento(
            $htmlConFirma,
            $patronTextoTecnico,
            function ($coincidenciaTexto) {
                $atributos = agregarClaseConsentimiento($coincidenciaTexto[1][0], 'firma-tecnico-texto-original');
                return '<div' . $atributos . '>&nbsp;</div>';
            }
        );

        return $htmlSinTextoDuplicado;
    }

    [$htmlConFirma] = reemplazarUltimaCoincidenciaConsentimiento(
        $html,
        $patronTextoTecnico,
        function ($coincidencia) use ($firmaBloque) {
            $atributos = agregarClaseConsentimiento($coincidencia[1][0], 'firma-tecnico-celda');
            return '<div' . $atributos . '>' . $firmaBloque . '</div>';
        }
    );

    return $htmlConFirma;
}

$idCliente = filter_input(INPUT_GET, 'id_cliente', FILTER_VALIDATE_INT);
$idConsentimiento = filter_input(INPUT_GET, 'id_consentimiento', FILTER_VALIDATE_INT);

if (!$idCliente || !$idConsentimiento) {
    http_response_code(400);
    echo 'Faltan datos del consentimiento.';
    exit;
}

if (!$conex || !($conex instanceof mysqli)) {
    http_response_code(500);
    echo 'No se pudo conectar con la base de datos.';
    exit;
}

mysqli_set_charset($conex, 'utf8');
asegurarCamposPlantillasConsentimientos($conex);

$sqlConsentimiento = "SELECT cc.id, cc.id_cliente, cc.id_tecnico, cc.fecha, cc.datos_documento, cc.firmado,
                             COALESCE(tc.nombre_html, '') AS nombre_html,
                             tc.lopd,
                             u.nombre AS nombre_tecnico
                      FROM consentimientos_clientes cc
                      LEFT JOIN tipos_consentimiento tc ON cc.id_tipo_consentimiento = tc.id
                      LEFT JOIN usuarios u ON cc.id_tecnico = u.id_usuario
                      WHERE cc.id = ? AND cc.id_cliente = ?
                      LIMIT 1";
$stmtConsentimiento = mysqli_prepare($conex, $sqlConsentimiento);
if (!$stmtConsentimiento) {
    http_response_code(500);
    echo 'No se pudo preparar la consulta del consentimiento.';
    exit;
}

mysqli_stmt_bind_param($stmtConsentimiento, 'ii', $idConsentimiento, $idCliente);
mysqli_stmt_execute($stmtConsentimiento);
$resultadoConsentimiento = mysqli_stmt_get_result($stmtConsentimiento);
$consentimiento = $resultadoConsentimiento ? mysqli_fetch_assoc($resultadoConsentimiento) : null;
mysqli_stmt_close($stmtConsentimiento);

if (!$consentimiento) {
    http_response_code(404);
    echo 'Consentimiento no encontrado.';
    exit;
}

$sqlCliente = 'SELECT nombre, apellidos, cif FROM clientes WHERE codigo_cliente = ? LIMIT 1';
$stmtCliente = mysqli_prepare($conex, $sqlCliente);
if (!$stmtCliente) {
    http_response_code(500);
    echo 'No se pudo preparar la consulta del cliente.';
    exit;
}

mysqli_stmt_bind_param($stmtCliente, 'i', $idCliente);
mysqli_stmt_execute($stmtCliente);
$resultadoCliente = mysqli_stmt_get_result($stmtCliente);
$cliente = $resultadoCliente ? mysqli_fetch_assoc($resultadoCliente) : null;
mysqli_stmt_close($stmtCliente);

if (!$cliente) {
    http_response_code(404);
    echo 'Cliente no encontrado.';
    exit;
}

$datosDocumento = (string)($consentimiento['datos_documento'] ?? '');
$nombrePaciente = extraerDatoConsentimiento($datosDocumento, 'nombre_paciente');
if ($nombrePaciente === '') {
    $nombrePaciente = extraerDatoConsentimiento($datosDocumento, 'nombre_completo');
}
if ($nombrePaciente === '') {
    $nombrePaciente = limpiarTextoConsentimiento((string)($cliente['nombre'] ?? '') . ' ' . (string)($cliente['apellidos'] ?? ''));
}

$dniPaciente = extraerDatoConsentimiento($datosDocumento, 'dni');
if ($dniPaciente === '') {
    $dniPaciente = extraerDatoConsentimiento($datosDocumento, 'cif');
}
if ($dniPaciente === '') {
    $dniPaciente = limpiarTextoConsentimiento($cliente['cif'] ?? '');
}

$fechaDocumento = extraerDatoConsentimiento($datosDocumento, 'fecha_actual');
if ($fechaDocumento === '') {
    $fechaDocumento = limpiarTextoConsentimiento($consentimiento['fecha'] ?? date('Y-m-d'));
}

$nombreTecnico = extraerDatoConsentimiento($datosDocumento, 'nombre_tecnico');
if ($nombreTecnico === '') {
    $nombreTecnico = limpiarTextoConsentimiento($consentimiento['nombre_tecnico'] ?? '');
}
$respuestasLopd = extraerRespuestasLopd($datosDocumento, 'extraerDatoConsentimiento');
$lopdActivo = ((int)($consentimiento['lopd'] ?? 0) === 1);

$nombreHtml = trim((string)($consentimiento['nombre_html'] ?? ''));
if ($nombreHtml === '') {
    http_response_code(404);
    echo 'El tipo de consentimiento no tiene documento HTML configurado.';
    exit;
}

$documentosDir = realpath(__DIR__ . '/../consentimientos/documentos');
$rutaDocumento = $documentosDir ? realpath($documentosDir . DIRECTORY_SEPARATOR . basename($nombreHtml)) : false;

if (!$documentosDir || !$rutaDocumento || strpos($rutaDocumento, $documentosDir) !== 0 || !is_file($rutaDocumento)) {
    http_response_code(404);
    echo 'Documento de consentimiento no encontrado.';
    exit;
}

ob_start();
include $rutaDocumento;
$htmlDocumento = ob_get_clean();

$valoresCampos = [
    'campo_nombrepaciente' => $nombrePaciente,
    'campo_dni' => $dniPaciente,
    'campo_fecha' => $fechaDocumento,
    'campo_nombretecnico' => $nombreTecnico,
    'campo_clinica' => 'CLINICA GIMÉNEZ CAPATAZ',
];

$htmlDocumento = sustituirCamposConsentimiento($htmlDocumento, $valoresCampos);
if ($lopdActivo) {
    $htmlDocumento = marcarRespuestasLopdEnPlantilla($htmlDocumento, $respuestasLopd);
}

$baseDocumentos = '../consentimientos/documentos/';
$rutaCssDocumento = $documentosDir . DIRECTORY_SEPARATOR . 'consentimiento_informado_fisioterapia.css';
$cssDocumento = is_file($rutaCssDocumento) ? file_get_contents($rutaCssDocumento) : '';
$estilosExtra = <<<HTML
<base href="{$baseDocumentos}">
<style>
{$cssDocumento}

    .campo_nombrepaciente,
    .campo_dni,
    .campo_fecha,
    .campo_nombretecnico,
    .campo_clinica {
        font-weight: 700;
        border-bottom: 1px solid #000;
        padding: 0 4px;
    }

    .firma-paciente-bloque,
    .firma-tecnico-bloque {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        width: 2.2in;
        margin: -0.95in auto 0;
        line-height: 1.05;
        text-align: center;
    }

    .firma-paciente-img,
    .firma-tecnico-img {
        display: block;
        width: 2in;
        height: 0.72in;
        object-fit: contain;
        object-position: center bottom;
        margin: 0;
    }

    .firma-paciente-texto,
    .firma-tecnico-texto {
        font-size: 10pt;
        white-space: nowrap;
        margin-top: 2pt;
    }

    .linea.linea-firma.firma-paciente-linea,
    .linea.linea-firma.firma-tecnico-linea {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        height: 0.18in;
        overflow: visible;
        border-bottom: 1px solid #000;
        transform: none;
    }

    .firma-paciente-celda,
    .firma-tecnico-celda {
        min-height: 0.95in;
        display: flex;
        align-items: flex-end;
    }

    .firma-paciente-celda .firma-paciente-bloque,
    .firma-tecnico-celda .firma-tecnico-bloque {
        margin: 0;
    }

</style>
HTML;
$htmlDocumento = insertarEnHeadConsentimiento($htmlDocumento, $estilosExtra);

$scriptClientes = dirname(dirname($_SERVER['SCRIPT_NAME']));
$baseFirmas = rtrim(str_replace('\\', '/', $scriptClientes), '/') . '/consentimientos/firmas/';

$rutaFirmaTecnico = __DIR__ . '/../consentimientos/firmas/t' . (int)$idConsentimiento . '.png';
if (is_file($rutaFirmaTecnico)) {
    $urlFirmaTecnico = $baseFirmas . 't' . (int)$idConsentimiento . '.png';
    $htmlDocumento = insertarFirmaTecnicoEnHueco($htmlDocumento, $urlFirmaTecnico);
}

$rutaFirma = __DIR__ . '/../consentimientos/firmas/' . (int)$idConsentimiento . '.png';
if (is_file($rutaFirma)) {
    $urlFirma = $baseFirmas . (int)$idConsentimiento . '.png';
    $htmlDocumento = insertarFirmaPacienteEnHueco($htmlDocumento, $urlFirma);
}

header('Content-Type: text/html; charset=utf-8');
echo $htmlDocumento;
?>
