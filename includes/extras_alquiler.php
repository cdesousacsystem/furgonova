<?php
/**
 * Extras de alquiler: catálogo (segundo conductor, seguro, accesorios...) y
 * cálculo de su importe en una reserva. Lo usan extras_alquiler/ y reservas.
 */
require_once __DIR__ . '/vehiculos.php';

/** Cómo se cobra un extra => texto. */
const MODOS_EXTRA_ALQUILER = [
    'dia' => 'Por día',
    'reserva' => 'Por reserva',
];

/** Unidades máximas de un mismo extra en una reserva. */
const CANTIDAD_MAXIMA_EXTRA = 20;

/** Importe de un extra en una reserva: precio × cantidad, y × días si se cobra por día. */
function importeExtraAlquiler(float $precio, int $cantidad, string $modo, int $dias): float
{
    return round($precio * $cantidad * ($modo === 'dia' ? $dias : 1), 2);
}

/** Extras que se ofrecen en reservas nuevas: [{id_extra, nombre, descripcion, precio, modo}] */
function extrasAlquilerActivos(mysqli $conex): array
{
    return $conex->query("SELECT id_extra, nombre, descripcion, precio, modo FROM extras_alquiler WHERE activo = 1 ORDER BY nombre")
        ->fetch_all(MYSQLI_ASSOC);
}

/**
 * Lee y valida el formulario de extra (crear_extra_alquiler.php y editar_extra_alquiler.php).
 * $excluirId: el extra que se edita, para no compararlo consigo mismo al buscar nombres repetidos.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function extraAlquilerLeerFormulario(mysqli $conex, array $entrada, int $excluirId = 0): array
{
    $c = [
        'nombre' => mb_substr(trim((string)($entrada['nombre'] ?? '')), 0, 100, 'UTF-8'),
        'descripcion' => mb_substr(trim((string)($entrada['descripcion'] ?? '')), 0, 255, 'UTF-8'),
        'precio' => numeroDecimalONull($entrada['precio'] ?? ''),
        'modo' => (string)($entrada['modo'] ?? ''),
        'activo' => !empty($entrada['activo']) ? 1 : 0,
    ];
    if ($c['nombre'] === '') {
        return [[], 'El nombre es obligatorio.'];
    }
    if (trim((string)($entrada['precio'] ?? '')) !== '' && ($c['precio'] === null || $c['precio'] < 0)) {
        return [[], 'El precio no es un importe válido.'];
    }
    $c['precio'] = round($c['precio'] ?? 0.0, 2);
    if (!array_key_exists($c['modo'], MODOS_EXTRA_ALQUILER)) {
        return [[], 'Indique si el extra se cobra por día o por reserva.'];
    }
    $stmt = $conex->prepare("SELECT 1 FROM extras_alquiler WHERE nombre = ? AND id_extra <> ?");
    $stmt->bind_param('si', $c['nombre'], $excluirId);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        return [[], 'Ya existe un extra con ese nombre.'];
    }
    return [$c, null];
}
