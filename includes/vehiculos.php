<?php
/**
 * Flota: catálogos, lectura del formulario de vehículo y vencimientos.
 * Lo usan vehiculos/ y, más adelante, mantenimientos y reservas.
 */
require_once __DIR__ . '/validaciones.php';

/** Estados de un vehículo => [texto, clase del badge]. */
const ESTADOS_VEHICULO = [
    'disponible' => ['Disponible', 'bg-success'],
    'alquilada' => ['Alquilada', 'bg-primary'],
    'taller' => ['En taller', 'bg-warning text-dark'],
    'baja' => ['Baja', 'bg-secondary'],
];
const COMBUSTIBLES_VEHICULO = ['Diésel', 'Gasolina', 'Híbrido', 'Eléctrico', 'GLP', 'GNC'];
const CAMBIOS_VEHICULO = ['Manual', 'Automático'];

/** Días de antelación con que se avisa de que vence la ITV o el seguro. */
const DIAS_AVISO_VENCIMIENTO = 30;

/** "1234 bcd", "1234-BCD" -> "1234BCD" */
function normalizarMatricula($matricula): string
{
    return strtoupper(preg_replace('/[\s\-.]/', '', (string)$matricula));
}

/** Número decimal escrito con coma o punto ("1.234,50", "1234.5") o null si está vacío o no es un número. */
function numeroDecimalONull($valor): ?float
{
    $valor = trim((string)$valor);
    if ($valor === '') {
        return null;
    }
    if (strpos($valor, ',') !== false) {
        $valor = str_replace(['.', ','], ['', '.'], $valor);
    }
    return is_numeric($valor) ? (float)$valor : null;
}

/**
 * Estado de un vencimiento (ITV, seguro): ['estado' => sin_fecha|vencido|proximo|vigente, 'dias' => ?int]
 * 'dias' es negativo si ya venció.
 */
function estadoVencimiento(?string $fecha, int $diasAviso = DIAS_AVISO_VENCIMIENTO): array
{
    if ($fecha === null || $fecha === '' || $fecha === '0000-00-00') {
        return ['estado' => 'sin_fecha', 'dias' => null];
    }
    $dias = (int)(new DateTime('today'))->diff(new DateTime($fecha))->format('%r%a');
    $estado = $dias < 0 ? 'vencido' : ($dias <= $diasAviso ? 'proximo' : 'vigente');
    return ['estado' => $estado, 'dias' => $dias];
}

/**
 * Convierte el formulario de vehículo en [columna => valor] de `vehiculos`.
 * Solo devuelve las columnas cuyo campo viene en el formulario.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function vehiculoLeerFormulario(array $entrada): array
{
    $c = [];
    $hay = fn(string $campo) => array_key_exists($campo, $entrada);
    $texto = fn(string $campo, int $max) => mb_substr(trim((string)$entrada[$campo]), 0, $max, 'UTF-8');

    if ($hay('matricula')) {
        $c['matricula'] = normalizarMatricula($entrada['matricula']);
        if (!preg_match('/^[A-Z0-9]{4,12}$/', $c['matricula'])) {
            return [[], 'Indique una matrícula válida (letras y números, sin espacios).'];
        }
    }
    if ($hay('bastidor')) {
        $c['bastidor'] = strtoupper(preg_replace('/\s+/', '', (string)$entrada['bastidor']));
        if ($c['bastidor'] !== '' && !preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $c['bastidor'])) {
            return [[], 'El número de bastidor (VIN) tiene 17 caracteres y no lleva las letras I, O ni Q.'];
        }
    }
    foreach (['marca' => 60, 'modelo' => 80, 'color' => 40, 'aseguradora' => 100, 'poliza' => 50] as $campo => $max) {
        if ($hay($campo)) {
            $c[$campo] = $texto($campo, $max);
        }
    }
    foreach (['marca', 'modelo'] as $obligatorio) {
        if (array_key_exists($obligatorio, $c) && $c[$obligatorio] === '') {
            return [[], 'La marca y el modelo son obligatorios.'];
        }
    }
    if ($hay('obs')) {
        $c['obs'] = trim((string)$entrada['obs']);
    }
    if ($hay('id_tipo_vehiculo')) {
        $c['id_tipo_vehiculo'] = (int)$entrada['id_tipo_vehiculo'] > 0 ? (int)$entrada['id_tipo_vehiculo'] : null;
    }

    if ($hay('combustible')) {
        $c['combustible'] = (string)$entrada['combustible'];
        if (!in_array($c['combustible'], COMBUSTIBLES_VEHICULO, true)) {
            return [[], 'Combustible no válido.'];
        }
    }
    if ($hay('cambio')) {
        $c['cambio'] = (string)$entrada['cambio'];
        if (!in_array($c['cambio'], CAMBIOS_VEHICULO, true)) {
            return [[], 'Tipo de cambio no válido.'];
        }
    }
    if ($hay('estado')) {
        $c['estado'] = (string)$entrada['estado'];
        if (!array_key_exists($c['estado'], ESTADOS_VEHICULO)) {
            return [[], 'Estado no válido.'];
        }
    }

    if ($hay('plazas')) {
        $c['plazas'] = (int)$entrada['plazas'];
        if ($c['plazas'] < 1 || $c['plazas'] > 9) {
            return [[], 'Las plazas deben estar entre 1 y 9.'];
        }
    }
    if ($hay('km_actuales')) {
        $km = trim(str_replace(['.', ' '], '', (string)$entrada['km_actuales']));
        if ($km !== '' && !ctype_digit($km)) {
            return [[], 'Los kilómetros deben ser un número entero.'];
        }
        $c['km_actuales'] = (int)$km;
    }
    // Importes opcionales (vacío = NULL = la tarifa del tipo)
    foreach (['precio_dia' => 'El precio por día', 'fianza' => 'La fianza'] as $campo => $nombre) {
        if ($hay($campo)) {
            $c[$campo] = numeroDecimalONull($entrada[$campo]);
            if (trim((string)$entrada[$campo]) !== '' && ($c[$campo] === null || $c[$campo] < 0)) {
                return [[], "$nombre no es un número válido."];
            }
        }
    }

    foreach (['fecha_matriculacion', 'fecha_itv', 'fecha_vto_seguro'] as $campo) {
        if ($hay($campo)) {
            $c[$campo] = fechaYmdONull($entrada[$campo]);
        }
    }
    if (($c['fecha_matriculacion'] ?? null) !== null && $c['fecha_matriculacion'] > date('Y-m-d')) {
        return [[], 'La fecha de matriculación no puede ser futura.'];
    }

    return [$c, null];
}

/** ¿Hay otro vehículo con la misma matrícula (o el mismo bastidor)? Devuelve el mensaje de error o null. */
function vehiculoDuplicado(mysqli $conex, array $campos, int $excluirId = 0): ?string
{
    if (isset($campos['matricula'])) {
        $stmt = $conex->prepare("SELECT 1 FROM vehiculos WHERE matricula = ? AND id_vehiculo <> ?");
        $stmt->bind_param('si', $campos['matricula'], $excluirId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_row()) {
            return "Ya existe un vehículo con la matrícula {$campos['matricula']}.";
        }
    }
    if (!empty($campos['bastidor'])) {
        $stmt = $conex->prepare("SELECT matricula FROM vehiculos WHERE bastidor = ? AND id_vehiculo <> ?");
        $stmt->bind_param('si', $campos['bastidor'], $excluirId);
        $stmt->execute();
        if ($fila = $stmt->get_result()->fetch_row()) {
            return "El bastidor ya está asignado al vehículo {$fila[0]}.";
        }
    }
    return null;
}

/** ¿Existe el tipo de vehículo? (null = sin tipo, válido) */
function tipoVehiculoExiste(mysqli $conex, ?int $idTipo): bool
{
    if ($idTipo === null) {
        return true;
    }
    $stmt = $conex->prepare("SELECT 1 FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
    $stmt->bind_param('i', $idTipo);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/** bind_param con todos los valores como texto (los NULL se envían como NULL). */
function bindTodoTexto(mysqli_stmt $stmt, array $valores): void
{
    $stmt->bind_param(str_repeat('s', count($valores)), ...array_values($valores));
}

/**
 * Lee y valida el formulario de tipo de vehículo (crear_tipo_vehiculo.php y
 * editar_tipo_vehiculo.php). Devuelve [campos, null] o [[], mensaje de error].
 * $excluirId: el tipo que se edita, para no compararlo consigo mismo al buscar
 * nombres repetidos.
 */
function tipoVehiculoLeerFormulario(mysqli $conex, array $entrada, int $excluirId = 0): array
{
    $c = [
        'nombre' => mb_substr(trim((string)($entrada['nombre'] ?? '')), 0, 100, 'UTF-8'),
        'descripcion' => mb_substr(trim((string)($entrada['descripcion'] ?? '')), 0, 255, 'UTF-8'),
        'precio_dia_base' => numeroDecimalONull($entrada['precio_dia_base'] ?? ''),
        'fianza_base' => numeroDecimalONull($entrada['fianza_base'] ?? ''),
    ];
    if ($c['nombre'] === '') {
        return [[], 'El nombre es obligatorio.'];
    }
    foreach (['precio_dia_base', 'fianza_base'] as $campo) {
        if (trim((string)($entrada[$campo] ?? '')) !== '' && ($c[$campo] === null || $c[$campo] < 0)) {
            return [[], 'El precio y la fianza deben ser importes válidos.'];
        }
        $c[$campo] = $c[$campo] ?? 0.0;
    }
    [$condiciones, $error] = condicionesAlquilerLeer($entrada);
    if ($error !== null) {
        return [[], $error];
    }
    $stmt = $conex->prepare("SELECT 1 FROM tipos_vehiculo WHERE nombre = ? AND id_tipo_vehiculo <> ?");
    $stmt->bind_param('si', $c['nombre'], $excluirId);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        return [[], 'Ya existe un tipo de vehículo con ese nombre.'];
    }
    // Si el formulario no trae alguna condición, la de por defecto (sin límite de km, sin cargos).
    $condiciones += ['km_dia_incluidos' => null, 'precio_km_extra' => 0.0, 'precio_litro_combustible' => 0.0, 'deposito_litros' => null];
    return [$c + $condiciones, null];
}

/** Columnas de las condiciones de km y combustible (en `tipos_vehiculo` y, copiadas, en `reservas`). */
const COLUMNAS_CONDICIONES_ALQUILER = ['km_dia_incluidos', 'precio_km_extra', 'precio_litro_combustible', 'deposito_litros'];

/** Capacidad máxima del depósito que se admite, en litros. */
const DEPOSITO_MAXIMO_LITROS = 300;

/**
 * Lee las condiciones de km y combustible de un formulario (tipo de vehículo o reserva):
 *   km_dia_incluidos          km por día que entran en el precio; vacío = sin límite (null)
 *   precio_km_extra           € por km de más; vacío = 0
 *   precio_litro_combustible  € por litro que falte; vacío = 0
 *   deposito_litros           capacidad del depósito; vacío = sin indicar (null)
 * Solo devuelve las columnas cuyo campo viene en $entrada.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function condicionesAlquilerLeer(array $entrada): array
{
    $c = [];
    $errores = [
        'km_dia_incluidos' => 'Los km incluidos por día deben ser un número entero.',
        'deposito_litros' => 'La capacidad del depósito debe ser un número entero de litros.',
    ];
    foreach ($errores as $campo => $mensaje) {
        if (!array_key_exists($campo, $entrada)) {
            continue;
        }
        $valor = trim(str_replace(['.', ' '], '', (string)$entrada[$campo]));
        if ($valor !== '' && !ctype_digit($valor)) {
            return [[], $mensaje];
        }
        $c[$campo] = $valor === '' ? null : (int)$valor;
    }
    if (($c['deposito_litros'] ?? null) !== null && ($c['deposito_litros'] < 1 || $c['deposito_litros'] > DEPOSITO_MAXIMO_LITROS)) {
        return [[], 'La capacidad del depósito debe estar entre 1 y ' . DEPOSITO_MAXIMO_LITROS . ' litros.'];
    }
    foreach (['precio_km_extra' => 'El precio del km de más', 'precio_litro_combustible' => 'El precio del litro de combustible'] as $campo => $nombre) {
        if (!array_key_exists($campo, $entrada)) {
            continue;
        }
        $c[$campo] = numeroDecimalONull($entrada[$campo]);
        if (trim((string)$entrada[$campo]) !== '' && ($c[$campo] === null || $c[$campo] < 0)) {
            return [[], "$nombre no es un importe válido."];
        }
        $c[$campo] = round($c[$campo] ?? 0.0, $campo === 'precio_litro_combustible' ? 3 : 2);
    }
    return [$c, null];
}
