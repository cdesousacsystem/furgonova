<?php
/**
 * Validaciones y normalizaciones comunes (documentos de identidad, IBAN, fechas).
 */

const TIPOS_DOCUMENTO_CLIENTE = ['DNI', 'NIE', 'CIF', 'PASAPORTE', 'OTRO'];
const TIPOS_DOCUMENTO_CONDUCTOR = ['DNI', 'NIE', 'PASAPORTE', 'OTRO'];

/** Permisos de conducción del carné español (Reglamento General de Conductores). */
const TIPOS_CARNET = ['AM', 'A1', 'A2', 'A', 'B', 'BE', 'C1', 'C1E', 'C', 'CE', 'D1', 'D1E', 'D', 'DE'];

/** Quita espacios, guiones y puntos y pasa a mayúsculas: "12.345.678-z" -> "12345678Z". */
function normalizarDocumento($documento): string
{
    return strtoupper(preg_replace('/[\s.\-]/', '', (string)$documento));
}

/** Comprueba la letra de control de un DNI (8 cifras + letra) o NIE (X/Y/Z + 7 cifras + letra). */
function documentoIdentidadValido(string $tipo, string $documento): bool
{
    $letras = 'TRWAGMYFPDXBNJZSQVHLCKE';
    if ($tipo === 'DNI' && preg_match('/^(\d{8})([A-Z])$/', $documento, $m)) {
        return $letras[(int)$m[1] % 23] === $m[2];
    }
    if ($tipo === 'NIE' && preg_match('/^([XYZ])(\d{7})([A-Z])$/', $documento, $m)) {
        $numero = (int)(strtr($m[1], 'XYZ', '012') . $m[2]);
        return $letras[$numero % 23] === $m[3];
    }
    // Pasaportes, CIF y otros documentos no se validan aquí.
    return !in_array($tipo, ['DNI', 'NIE'], true);
}

/** IBAN sin espacios y en mayúsculas. */
function normalizarIban($iban): string
{
    return strtoupper(preg_replace('/\s+/', '', (string)$iban));
}

/** Validación ISO 13616 (mod 97). Un IBAN vacío se considera válido (campo opcional). */
function ibanValido(string $iban): bool
{
    if ($iban === '') {
        return true;
    }
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban)) {
        return false;
    }
    $reordenado = substr($iban, 4) . substr($iban, 0, 4);
    $numerico = '';
    foreach (str_split($reordenado) as $caracter) {
        $numerico .= ctype_alpha($caracter) ? (string)(ord($caracter) - 55) : $caracter;
    }
    $resto = 0;
    foreach (str_split($numerico, 7) as $bloque) {
        $resto = (int)($resto . $bloque) % 97;
    }
    return $resto === 1;
}

/** Fecha 'Y-m-d' válida o null (vacía, 0000-00-00 o con formato incorrecto). */
function fechaYmdONull($fecha): ?string
{
    $fecha = trim((string)$fecha);
    if ($fecha === '' || $fecha === '0000-00-00') {
        return null;
    }
    $objeto = DateTime::createFromFormat('!Y-m-d', $fecha);
    return ($objeto && $objeto->format('Y-m-d') === $fecha) ? $fecha : null;
}

/** Años cumplidos entre una fecha 'Y-m-d' y hoy, o null. */
function aniosDesde(?string $fecha): ?int
{
    if ($fecha === null) {
        return null;
    }
    return (new DateTime($fecha))->diff(new DateTime('today'))->y;
}
