<?php
function preguntasLopdConsentimiento()
{
    return [
        'lopd_comunicacion' => 'Comunicacion a su medico prescriptor, a otros profesionales sanitarios, a otros centros sanitarios y a entidades del Grupo.',
        'lopd_investigacion' => 'Investigacion cientifica.',
        'lopd_informacion' => 'Informacion sobre novedades medicas y sobre nuestros productos o servicios.',
    ];
}

function normalizarRespuestaLopd($valor)
{
    $valor = strtolower(trim((string)$valor));
    return in_array($valor, ['si', 'no'], true) ? $valor : '';
}

function extraerRespuestasLopd($datosDocumento, $callbackExtraer)
{
    $respuestas = [];
    foreach (array_keys(preguntasLopdConsentimiento()) as $clave) {
        $respuestas[$clave] = normalizarRespuestaLopd($callbackExtraer($datosDocumento, $clave));
    }

    return $respuestas;
}

function htmlTablaLopdConsentimiento($respuestas)
{
    $html = '<div class="lopd-consentimiento-bloque">';
    $html .= '<table class="lopd-consentimiento-tabla">';
    $html .= '<thead><tr><th>Si</th><th>NO</th><th>AUTORIZACION PARA TRATAR DATOS PERSONALES</th></tr></thead><tbody>';

    foreach (preguntasLopdConsentimiento() as $clave => $texto) {
        $respuesta = normalizarRespuestaLopd($respuestas[$clave] ?? '');
        $html .= '<tr>';
        $html .= '<td class="lopd-casilla">' . ($respuesta === 'si' ? 'X' : '') . '</td>';
        $html .= '<td class="lopd-casilla">' . ($respuesta === 'no' ? 'X' : '') . '</td>';
        $html .= '<td>' . htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td>';
        $html .= '</tr>';
    }

    $html .= '</tbody></table>';
    $html .= '<p>Para realizar el tratamiento de datos descrito, el responsable del tratamiento necesita su consentimiento explicito o el de su representante legal.</p>';
    $html .= '<p>El Interesado consiente el tratamiento de sus datos en los terminos expuestos.</p>';
    $html .= '</div>';

    return $html;
}
?>
