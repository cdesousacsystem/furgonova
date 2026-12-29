<?php
function asegurarCamposPlantillasConsentimientos($conexion)
{
    if (!$conexion || !($conexion instanceof mysqli)) {
        return;
    }

    $columnaLopd = $conexion->query("SHOW COLUMNS FROM tipos_consentimiento LIKE 'lopd'");
    if ($columnaLopd && $columnaLopd->num_rows === 0) {
        $conexion->query("ALTER TABLE tipos_consentimiento ADD lopd TINYINT(1) NOT NULL DEFAULT 0 AFTER nombre_tecnico");
    }
}
?>
