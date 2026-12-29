<?php
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/consentimientos_lopd.php";
require_once __DIR__ . "/../../plantillas_consentimientos/asegurar_campos_plantillas_consentimientos.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function limpiarTextoFirma($valor)
{
    $valor = trim((string)$valor);
    $valor = preg_replace('/\s+/u', ' ', $valor);
    return $valor;
}

function extraerDatoDocumento($datosDocumento, $clave)
{
    $datosDocumento = (string)$datosDocumento;
    if ($datosDocumento === '') {
        return '';
    }

    if (preg_match('/' . preg_quote($clave, '/') . '\s*:\s*([^,}]+)/u', $datosDocumento, $coincidencias)) {
        return limpiarTextoFirma($coincidencias[1]);
    }

    return '';
}

function guardarFirmaCuadrada($rutaDestino, $contenidoImagen)
{
    $imagenFuente = @imagecreatefromstring($contenidoImagen);
    if (!$imagenFuente) {
        return false;
    }

    $anchoFuente = imagesx($imagenFuente);
    $altoFuente = imagesy($imagenFuente);
    $lado = max($anchoFuente, $altoFuente);

    $imagenDestino = imagecreatetruecolor($lado, $lado);
    $blanco = imagecolorallocate($imagenDestino, 255, 255, 255);
    imagefill($imagenDestino, 0, 0, $blanco);

    $escala = min($lado / max(1, $anchoFuente), $lado / max(1, $altoFuente));
    $anchoNuevo = max(1, (int)round($anchoFuente * $escala));
    $altoNuevo = max(1, (int)round($altoFuente * $escala));
    $dstX = (int)floor(($lado - $anchoNuevo) / 2);
    $dstY = (int)floor(($lado - $altoNuevo) / 2);

    imagecopyresampled($imagenDestino, $imagenFuente, $dstX, $dstY, 0, 0, $anchoNuevo, $altoNuevo, $anchoFuente, $altoFuente);

    $resultado = imagepng($imagenDestino, $rutaDestino);

    imagedestroy($imagenFuente);
    imagedestroy($imagenDestino);

    return $resultado;
}

$idCliente = filter_input(INPUT_GET, 'id_cliente', FILTER_VALIDATE_INT);
if (!$idCliente) {
    $idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
}

$idConsentimiento = filter_input(INPUT_GET, 'id_consentimiento', FILTER_VALIDATE_INT);
if (!$idConsentimiento) {
    $idConsentimiento = filter_input(INPUT_POST, 'id_consentimiento', FILTER_VALIDATE_INT);
}

$soloDocumento = filter_input(INPUT_GET, 'vista_documento', FILTER_VALIDATE_INT) === 1;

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

$sqlConsentimiento = "SELECT cc.id, cc.id_tipo_consentimiento, cc.id_tecnico, cc.datos_documento, cc.firmado, tc.nombre_html,
                             tc.nombre_paciente, tc.dni_paciente, tc.firma, tc.fecha_actual, tc.nombre_tecnico,
                             tc.lopd,
                             u.nombre AS nombre_tecnico_consentimiento
                      FROM consentimientos_clientes cc
                      INNER JOIN tipos_consentimiento tc ON cc.id_tipo_consentimiento = tc.id
                      LEFT JOIN usuarios u ON cc.id_tecnico = u.id_usuario
                      WHERE cc.id = ? AND cc.id_cliente = ?
                      LIMIT 1";
$stmtConsentimiento = mysqli_prepare($conex, $sqlConsentimiento);
if (!$stmtConsentimiento) {
    http_response_code(500);
    echo 'No se pudo preparar la consulta.';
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

$nombreCompletoCliente = limpiarTextoFirma(trim((string)($cliente['nombre'] ?? '') . ' ' . (string)($cliente['apellidos'] ?? '')));
$cifCliente = limpiarTextoFirma((string)($cliente['cif'] ?? ''));

$nombreTecnicoConsentimiento = limpiarTextoFirma((string)($consentimiento['nombre_tecnico_consentimiento'] ?? ''));

$nombreHtml = trim((string)$consentimiento['nombre_html']);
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

if ($soloDocumento) {
    ob_start();
    include $rutaDocumento;
    $htmlOriginal = ob_get_clean();
    if (stripos($htmlOriginal, '<head') !== false) {
        $htmlOriginal = preg_replace('/<head(\b[^>]*)?>/i', '<head$1><base href="../consentimientos/documentos/">', $htmlOriginal, 1);
    }

    header('Content-Type: text/html; charset=utf-8');
    echo $htmlOriginal;
    exit;
}

$mensajeExito = '';
$mensajeError = '';
$consentimientoFirmado = ((string)($consentimiento['firmado'] ?? '0') === '1');
$pedirNombrePaciente = ((int)($consentimiento['nombre_paciente'] ?? 0) === 1);
$pedirCif = ((int)($consentimiento['dni_paciente'] ?? 0) === 1);
$pedirNombreTecnico = ((int)($consentimiento['nombre_tecnico'] ?? 0) === 1);
$pedirFirma = ((int)($consentimiento['firma'] ?? 0) === 1);
$pedirFechaActual = ((int)($consentimiento['fecha_actual'] ?? 0) === 1);
$pedirLopd = ((int)($consentimiento['lopd'] ?? 0) === 1);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$consentimientoFirmado) {
    $fechaActual = limpiarTextoFirma($_POST['fecha_actual'] ?? date('Y-m-d'));
    $firmaBase64 = (string)($_POST['firma_base64'] ?? '');
    $respuestasLopdPost = [];
    foreach (array_keys(preguntasLopdConsentimiento()) as $claveLopd) {
        $respuestasLopdPost[$claveLopd] = normalizarRespuestaLopd($_POST[$claveLopd] ?? '');
    }

    $faltanDatos = false;
    if ($pedirFechaActual && $fechaActual === '') {
        $faltanDatos = true;
    }
    if ($pedirFirma && $firmaBase64 === '') {
        $faltanDatos = true;
    }
    if ($pedirLopd) {
        foreach ($respuestasLopdPost as $respuestaLopd) {
            if ($respuestaLopd === '') {
                $faltanDatos = true;
                break;
            }
        }
    }

    if ($faltanDatos) {
        http_response_code(422);
        $mensajeError = 'Debes completar los campos obligatorios.';
    } else {
        $firmaBinaria = null;
        if ($pedirFirma) {
            $posicionBase64 = strpos($firmaBase64, 'base64,');
            if ($posicionBase64 !== false) {
                $firmaBase64 = substr($firmaBase64, $posicionBase64 + 7);
            }

            $firmaBinaria = base64_decode($firmaBase64, true);
        }

        if ($pedirFirma && $firmaBinaria === false) {
            http_response_code(422);
            $mensajeError = 'La firma no tiene un formato válido.';
        } else {
            $firmasDir = __DIR__ . '/../consentimientos/firmas';
            if ($pedirFirma && !is_dir($firmasDir) && !mkdir($firmasDir, 0777, true) && !is_dir($firmasDir)) {
                http_response_code(500);
                $mensajeError = 'No se pudo crear la carpeta de firmas.';
            } else {
                $rutaFirma = $firmasDir . DIRECTORY_SEPARATOR . $idConsentimiento . '.png';

                if ($pedirFirma && !guardarFirmaCuadrada($rutaFirma, $firmaBinaria)) {
                    http_response_code(500);
                    $mensajeError = 'No se pudo guardar la firma en disco.';
                } else {
                    $datosDocumentoPartes = [];
                    $datosDocumentoPartes[] = 'nombre_paciente:' . $nombreCompletoCliente;
                    $datosDocumentoPartes[] = 'nombre_completo:' . $nombreCompletoCliente;
                    $datosDocumentoPartes[] = 'cif:' . $cifCliente;
                    $datosDocumentoPartes[] = 'dni:' . $cifCliente;
                    if ($nombreTecnicoConsentimiento !== '') {
                        $datosDocumentoPartes[] = 'nombre_tecnico:' . $nombreTecnicoConsentimiento;
                    }
                    if ($pedirFechaActual) {
                        $datosDocumentoPartes[] = 'fecha_actual:' . $fechaActual;
                    }
                    if ($pedirLopd) {
                        foreach ($respuestasLopdPost as $claveLopd => $respuestaLopd) {
                            $datosDocumentoPartes[] = $claveLopd . ':' . $respuestaLopd;
                        }
                    }
                    $datosDocumento = '{' . implode(', ', $datosDocumentoPartes) . '}';
                    $sqlActualizar = 'UPDATE consentimientos_clientes
                                      SET datos_documento = ?, firmado = 1
                                      WHERE id = ? AND id_cliente = ?
                                      LIMIT 1';
                    $stmtActualizar = mysqli_prepare($conex, $sqlActualizar);

                    if (!$stmtActualizar) {
                        http_response_code(500);
                        $mensajeError = 'No se pudo preparar la actualizacion del consentimiento.';
                    } else {
                        mysqli_stmt_bind_param($stmtActualizar, 'sii', $datosDocumento, $idConsentimiento, $idCliente);
                        if (mysqli_stmt_execute($stmtActualizar)) {
                            $mensajeExito = 'Documento firmado con exito.';
                            $consentimientoFirmado = true;
                            $consentimiento['datos_documento'] = $datosDocumento;
                            $consentimiento['firmado'] = '1';
                        } else {
                            http_response_code(500);
                            $mensajeError = 'No se pudo guardar el consentimiento en la base de datos.';
                        }
                        mysqli_stmt_close($stmtActualizar);
                    }
                }
            }
        }
    }
}

$datosDocumentoGuardado = (string)($consentimiento['datos_documento'] ?? '');
$nombreCompletoGuardado = extraerDatoDocumento($datosDocumentoGuardado, 'nombre_paciente');
if ($nombreCompletoGuardado === '') {
    $nombreCompletoGuardado = extraerDatoDocumento($datosDocumentoGuardado, 'nombre_completo');
}
$cifGuardado = extraerDatoDocumento($datosDocumentoGuardado, 'cif');
if ($cifGuardado === '') {
    $cifGuardado = extraerDatoDocumento($datosDocumentoGuardado, 'dni');
}
$fechaActualGuardada = extraerDatoDocumento($datosDocumentoGuardado, 'fecha_actual');
$nombreTecnicoGuardado = extraerDatoDocumento($datosDocumentoGuardado, 'nombre_tecnico');
$respuestasLopdGuardadas = extraerRespuestasLopd($datosDocumentoGuardado, 'extraerDatoDocumento');

if ($nombreCompletoGuardado === '') {
    $nombreCompletoGuardado = $nombreCompletoCliente;
}
if ($cifGuardado === '') {
    $cifGuardado = $cifCliente;
}
if ($fechaActualGuardada === '') {
    $fechaActualGuardada = date('Y-m-d');
}
if ($nombreTecnicoGuardado === '') {
    $nombreTecnicoGuardado = $nombreTecnicoConsentimiento;
}

$firmaExiste = is_file(__DIR__ . '/../consentimientos/firmas/' . $idConsentimiento . '.png');
$urlFirma = '../consentimientos/firmas/' . $idConsentimiento . '.png';
$urlDocumentoBase = $consentimientoFirmado
    ? 'ver_consentimiento.php?id_cliente=' . (int)$idCliente . '&id_consentimiento=' . (int)$idConsentimiento
    : $_SERVER['PHP_SELF'] . '?id_cliente=' . (int)$idCliente . '&id_consentimiento=' . (int)$idConsentimiento . '&vista_documento=1';
$urlDocumento = htmlspecialchars($urlDocumentoBase, ENT_QUOTES, 'UTF-8');
$actionFormulario = htmlspecialchars($_SERVER['PHP_SELF'] . '?id_cliente=' . (int)$idCliente . '&id_consentimiento=' . (int)$idConsentimiento, ENT_QUOTES, 'UTF-8');
$nombreCompletoValue = htmlspecialchars($nombreCompletoGuardado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$cifValue = htmlspecialchars($cifGuardado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$fechaActualValue = htmlspecialchars($fechaActualGuardada, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$nombreTecnicoValue = htmlspecialchars($nombreTecnicoGuardado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$mensajeExitoHtml = $mensajeExito !== '' ? '<div class="alert ok">' . htmlspecialchars($mensajeExito, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>' : '';
$mensajeErrorHtml = $mensajeError !== '' ? '<div class="alert error">' . htmlspecialchars($mensajeError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</div>' : '';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Firmar consentimiento</title>
    <style>
        :root {
            --bg: #f2efe8;
            --panel: #ffffff;
            --panel-border: #d7d0c5;
            --text: #1e1b16;
            --muted: #6d6255;
            --accent: #1f5f4a;
            --accent-dark: #174738;
            --danger: #8d2f2f;
            --danger-bg: #f9e8e8;
            --success: #215936;
            --success-bg: #e8f4ea;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(31, 95, 74, 0.12), transparent 32%),
                radial-gradient(circle at bottom right, rgba(141, 47, 47, 0.08), transparent 28%),
                var(--bg);
            color: var(--text);
        }

        .pagina {
            display: grid;
            grid-template-columns: minmax(340px, 1.1fr) minmax(320px, 0.9fr);
            gap: 20px;
            min-height: 100vh;
            padding: 22px;
        }

        .panel {
            background: var(--panel);
            border: 1px solid var(--panel-border);
            border-radius: 18px;
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .panel-cabecera {
            padding: 22px 24px 16px;
            border-bottom: 1px solid #e6dfd3;
        }

        .etiqueta {
            text-transform: uppercase;
            letter-spacing: 0.14em;
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 8px;
        }

        h1 {
            margin: 0;
            font-size: 28px;
            line-height: 1.1;
        }

        .subtitulo {
            margin-top: 8px;
            color: var(--muted);
            font-size: 14px;
        }

        .panel-cuerpo {
            padding: 22px 24px 24px;
        }

        .fila-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 18px;
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 14px;
        }

        .alert {
            margin: 0 0 16px;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid transparent;
            font-size: 14px;
        }

        .alert.ok {
            background: var(--success-bg);
            border-color: rgba(33, 89, 54, 0.18);
            color: var(--success);
        }

        .alert.error {
            background: var(--danger-bg);
            border-color: rgba(141, 47, 47, 0.2);
            color: var(--danger);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 14px;
            margin-bottom: 18px;
        }

        .campo {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        label {
            font-size: 14px;
            font-weight: 700;
        }

        input[type="text"] {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #cfc7ba;
            border-radius: 12px;
            font-size: 15px;
            outline: none;
            background: #fff;
        }

        .lopd-box {
            margin-top: 18px;
            padding: 14px;
            border: 1px solid #d4ccbe;
            border-radius: 14px;
            background: #fbfaf7;
        }

        .lopd-pregunta {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 12px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #e6dfd3;
        }

        .lopd-pregunta:last-child {
            border-bottom: 0;
        }

        .lopd-opcion {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-weight: 700;
        }

        input[type="text"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(31, 95, 74, 0.12);
        }

        .firma-box {
            margin-top: 8px;
        }

        .nota {
            margin: 0 0 10px;
            color: var(--muted);
            font-size: 14px;
        }

        .canvas-wrap {
            width: min(100%, 420px);
        }

        canvas {
            display: block;
            width: 100%;
            aspect-ratio: 1 / 1;
            border: 2px solid #1c1c1c;
            border-radius: 14px;
            background: #fff;
            touch-action: none;
        }

        .acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 14px;
        }

        button {
            appearance: none;
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }

        .btn-secundario {
            background: #ece7de;
            color: #322b23;
        }

        .btn-primario {
            background: var(--accent);
            color: #fff;
        }

        .btn-primario:hover {
            background: var(--accent-dark);
        }

        .firma-previa {
            margin-top: 22px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .firma-previa img {
            width: 220px;
            height: 220px;
            object-fit: contain;
            background: #fff;
            border: 1px solid #d4ccbe;
            border-radius: 14px;
        }

        .documento-panel {
            padding: 16px;
        }

        iframe {
            width: 100%;
            min-height: calc(100vh - 54px);
            border: 1px solid #d4ccbe;
            border-radius: 14px;
            background: #fff;
        }

        @media (max-width: 1100px) {
            .pagina {
                grid-template-columns: 1fr;
            }

            iframe {
                min-height: 78vh;
            }
        }

        @media (max-width: 640px) {
            .pagina {
                padding: 14px;
            }

            .panel-cabecera,
            .panel-cuerpo {
                padding-left: 16px;
                padding-right: 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <main class="pagina">
        <section class="panel">
            <div class="panel-cabecera">
                <div class="etiqueta">Consentimiento informado</div>
                <h1>Firma del consentimiento</h1>
                <div class="subtitulo">Rellena los datos, dibuja la firma y guarda el consentimiento firmado.</div>
            </div>
            <div class="panel-cuerpo">
                <?php echo $mensajeExitoHtml; ?>
                <?php echo $mensajeErrorHtml; ?>

                <?php if ($consentimientoFirmado): ?>
                    <div class="alert ok">Documento firmado con exito.</div>
                <?php endif; ?>

                <form method="post" action="<?php echo $actionFormulario; ?>" id="formFirmaConsentimiento">
                    <input type="hidden" name="id_cliente" value="<?php echo (int)$idCliente; ?>">
                    <input type="hidden" name="id_consentimiento" value="<?php echo (int)$idConsentimiento; ?>">
                    <input type="hidden" name="firma_base64" id="firma_base64">

                    <div class="form-grid">
                        <?php if ($pedirNombrePaciente): ?>
                            <div class="campo">
                                <label for="nombre_paciente">Nombre paciente</label>
                                <input type="text" id="nombre_paciente" name="nombre_paciente" value="<?php echo $nombreCompletoValue; ?>" placeholder="Nombre y apellidos" readonly aria-readonly="true">
                            </div>
                        <?php endif; ?>
                        <?php if ($pedirCif): ?>
                            <div class="campo">
                                <label for="cif">CIF / DNI</label>
                                <input type="text" id="cif" name="cif" value="<?php echo $cifValue; ?>" placeholder="12345678A" readonly aria-readonly="true">
                            </div>
                        <?php endif; ?>
                        <?php if ($pedirFechaActual): ?>
                            <div class="campo">
                                <label for="fecha_actual">Fecha actual</label>
                                <input type="text" id="fecha_actual" name="fecha_actual" value="<?php echo $fechaActualValue; ?>" readonly required>
                            </div>
                        <?php endif; ?>
                        <?php if ($pedirNombreTecnico): ?>
                            <div class="campo">
                                <label for="nombre_tecnico">Nombre técnico</label>
                                <input type="text" id="nombre_tecnico" name="nombre_tecnico" value="<?php echo $nombreTecnicoValue; ?>" placeholder="Nombre del técnico" readonly required>
                            </div>
                        <?php endif; ?>
	                    </div>

		                    <?php if ($pedirFirma): ?>
                    <div class="firma-box">
                        <label>Firma</label>
                        <?php if ($consentimientoFirmado): ?>
                            <div class="alert ok">Documento firmado. No se puede modificar ni volver a firmar.</div>
                        <?php else: ?>
                            <p class="nota">Dibuja dentro del recuadro cuadrado. La imagen se guardará como PNG cuadrado.</p>
                            <div class="canvas-wrap">
                                <canvas id="lienzoFirma" width="420" height="420"></canvas>
                            </div>
                            <div class="acciones">
                                <button type="button" class="btn-secundario" id="btnLimpiarFirma">Limpiar firma</button>
                                <button type="submit" class="btn-primario">Guardar consentimiento firmado</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <?php if (!$consentimientoFirmado): ?>
                        <div class="acciones">
                            <button type="submit" class="btn-primario">Guardar consentimiento firmado</button>
                        </div>
	                        <?php endif; ?>
	                    <?php endif; ?>

	                    <?php if ($pedirLopd): ?>
	                    <div class="lopd-box">
	                        <div class="etiqueta">LOPD</div>
	                        <h2 style="margin:0 0 10px;font-size:18px;">Autorizacion para tratar datos personales</h2>
	                        <?php foreach (preguntasLopdConsentimiento() as $claveLopd => $textoLopd): ?>
	                            <?php $respuestaLopd = $respuestasLopdGuardadas[$claveLopd] ?? ''; ?>
	                            <div class="lopd-pregunta">
	                                <div><?php echo htmlspecialchars($textoLopd, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
	                                <label class="lopd-opcion">
	                                    <input type="radio" name="<?php echo htmlspecialchars($claveLopd, ENT_QUOTES, 'UTF-8'); ?>" value="si" required <?php echo $respuestaLopd === 'si' ? 'checked' : ''; ?> <?php echo $consentimientoFirmado ? 'disabled' : ''; ?>>
	                                    Si
	                                </label>
	                                <label class="lopd-opcion">
	                                    <input type="radio" name="<?php echo htmlspecialchars($claveLopd, ENT_QUOTES, 'UTF-8'); ?>" value="no" required <?php echo $respuestaLopd === 'no' ? 'checked' : ''; ?> <?php echo $consentimientoFirmado ? 'disabled' : ''; ?>>
	                                    No
	                                </label>
	                            </div>
	                        <?php endforeach; ?>
	                    </div>
	                    <?php endif; ?>
	                </form>

                <div class="firma-previa">
                    <div class="etiqueta" style="margin: 0;">Firma guardada</div>
                    <?php if ($firmaExiste): ?>
                        <img src="<?php echo htmlspecialchars($urlFirma, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>?v=<?php echo time(); ?>" alt="Firma guardada">
                    <?php else: ?>
                        <div class="subtitulo">Todavía no se ha guardado ninguna firma.</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="panel documento-panel">
            <iframe title="Documento de consentimiento" src="<?php echo $urlDocumento; ?>"></iframe>
        </section>
    </main>

    <?php if (!$consentimientoFirmado && $pedirFirma): ?>
    <script>
        (function () {
            const canvas = document.getElementById('lienzoFirma');
            const form = document.getElementById('formFirmaConsentimiento');
            const hiddenFirma = document.getElementById('firma_base64');
            const botonLimpiar = document.getElementById('btnLimpiarFirma');
            const context = canvas.getContext('2d');

            let dibujando = false;
            let ultimoX = 0;
            let ultimoY = 0;
            let haFirmado = false;

            function prepararLienzo() {
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.strokeStyle = '#111111';
                context.lineWidth = 3;
                context.lineCap = 'round';
                context.lineJoin = 'round';
            }

            function obtenerPosicion(evento) {
                const rect = canvas.getBoundingClientRect();
                const punto = evento.touches ? evento.touches[0] : evento;

                return {
                    x: (punto.clientX - rect.left) * (canvas.width / rect.width),
                    y: (punto.clientY - rect.top) * (canvas.height / rect.height)
                };
            }

            function comenzarTrazo(evento) {
                evento.preventDefault();
                dibujando = true;

                const posicion = obtenerPosicion(evento);
                ultimoX = posicion.x;
                ultimoY = posicion.y;
            }

            function trazar(evento) {
                if (!dibujando) {
                    return;
                }

                evento.preventDefault();
                const posicion = obtenerPosicion(evento);

                context.beginPath();
                context.moveTo(ultimoX, ultimoY);
                context.lineTo(posicion.x, posicion.y);
                context.stroke();

                ultimoX = posicion.x;
                ultimoY = posicion.y;
                haFirmado = true;
            }

            function terminarTrazo(evento) {
                if (evento) {
                    evento.preventDefault();
                }

                dibujando = false;
            }

            botonLimpiar.addEventListener('click', function () {
                prepararLienzo();
                haFirmado = false;
            });

            canvas.addEventListener('mousedown', comenzarTrazo);
            canvas.addEventListener('mousemove', trazar);
            canvas.addEventListener('mouseup', terminarTrazo);
            canvas.addEventListener('mouseleave', terminarTrazo);
            canvas.addEventListener('touchstart', comenzarTrazo, { passive: false });
            canvas.addEventListener('touchmove', trazar, { passive: false });
            canvas.addEventListener('touchend', terminarTrazo, { passive: false });

            prepararLienzo();

            form.addEventListener('submit', function (evento) {
                if (!haFirmado) {
                    evento.preventDefault();
                    alert('Debes dibujar la firma antes de guardar.');
                    return;
                }

                hiddenFirma.value = canvas.toDataURL('image/png');
            });
        })();
    </script>
    <?php endif; ?>
</body>
</html>
