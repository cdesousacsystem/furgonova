<?php
function obtenerDocumentosConsentimiento(): array
{
    $directorio = __DIR__ . '/../clientes/consentimientos/documentos';
    $archivos = glob($directorio . DIRECTORY_SEPARATOR . '*.php') ?: [];
    $documentos = array_map('basename', $archivos);

    natcasesort($documentos);

    return array_values($documentos);
}

function documentoConsentimientoValido(string $nombreHtml): bool
{
    $nombreHtml = trim($nombreHtml);

    if ($nombreHtml === '') {
        return true;
    }

    if ($nombreHtml !== basename($nombreHtml)) {
        return false;
    }

    return in_array($nombreHtml, obtenerDocumentosConsentimiento(), true);
}

function pintarOpcionesDocumentosConsentimiento(string $seleccionado = ''): void
{
    echo '<option value="">Seleccione un documento</option>';

    foreach (obtenerDocumentosConsentimiento() as $documento) {
        $selected = ($documento === $seleccionado) ? ' selected' : '';
        $documentoHtml = htmlspecialchars($documento, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        echo '<option value="' . $documentoHtml . '"' . $selected . '>' . $documentoHtml . '</option>';
    }
}
?>
