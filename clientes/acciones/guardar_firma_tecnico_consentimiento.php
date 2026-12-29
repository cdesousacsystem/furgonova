<?php
require_once __DIR__ . "/../../includes/conex.php";

header('Content-Type: application/json; charset=utf-8');

function guardarFirmaTecnicoCuadrada($rutaDestino, $contenidoImagen)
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

$idCliente = filter_input(INPUT_POST, 'id_cliente', FILTER_VALIDATE_INT);
$idConsentimiento = filter_input(INPUT_POST, 'id_consentimiento', FILTER_VALIDATE_INT);
$firmaBase64 = (string)($_POST['firma_base64'] ?? '');

if (!$idCliente || !$idConsentimiento || $firmaBase64 === '') {
    echo json_encode(['success' => false, 'message' => 'Faltan datos para guardar la firma.']);
    exit;
}

if (!$conex || !($conex instanceof mysqli)) {
    echo json_encode(['success' => false, 'message' => 'No se pudo conectar con la base de datos.']);
    exit;
}

mysqli_set_charset($conex, 'utf8');

$sqlConsentimiento = 'SELECT id FROM consentimientos_clientes WHERE id = ? AND id_cliente = ? LIMIT 1';
$stmtConsentimiento = mysqli_prepare($conex, $sqlConsentimiento);
if (!$stmtConsentimiento) {
    echo json_encode(['success' => false, 'message' => 'No se pudo validar el consentimiento.']);
    exit;
}

mysqli_stmt_bind_param($stmtConsentimiento, 'ii', $idConsentimiento, $idCliente);
mysqli_stmt_execute($stmtConsentimiento);
$resultadoConsentimiento = mysqli_stmt_get_result($stmtConsentimiento);
$consentimiento = $resultadoConsentimiento ? mysqli_fetch_assoc($resultadoConsentimiento) : null;
mysqli_stmt_close($stmtConsentimiento);

if (!$consentimiento) {
    echo json_encode(['success' => false, 'message' => 'Consentimiento no encontrado.']);
    exit;
}

$posicionBase64 = strpos($firmaBase64, 'base64,');
if ($posicionBase64 !== false) {
    $firmaBase64 = substr($firmaBase64, $posicionBase64 + 7);
}

$firmaBinaria = base64_decode($firmaBase64, true);
if ($firmaBinaria === false) {
    echo json_encode(['success' => false, 'message' => 'La firma no tiene un formato válido.']);
    exit;
}

$firmasDir = __DIR__ . '/../consentimientos/firmas';
if (!is_dir($firmasDir) && !mkdir($firmasDir, 0777, true) && !is_dir($firmasDir)) {
    echo json_encode(['success' => false, 'message' => 'No se pudo crear la carpeta de firmas.']);
    exit;
}

$rutaFirma = $firmasDir . DIRECTORY_SEPARATOR . 't' . $idConsentimiento . '.png';
if (!guardarFirmaTecnicoCuadrada($rutaFirma, $firmaBinaria)) {
    echo json_encode(['success' => false, 'message' => 'No se pudo guardar la firma del técnico.']);
    exit;
}

echo json_encode(['success' => true, 'message' => 'Firma del técnico guardada correctamente.']);
?>
