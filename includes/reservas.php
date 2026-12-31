<?php
/**
 * Reservas: lectura del formulario, días y precio, disponibilidad del
 * vehículo (otras reservas y mantenimientos), conductor, y cambios de estado
 * con su efecto en el vehículo. Lo usan reservas/, clientes/ y vehiculos/.
 */
require_once __DIR__ . '/vehiculos.php';
require_once __DIR__ . '/extras_alquiler.php';

/** Estados => [texto, clase del badge, color de la barra del cronograma]. */
const ESTADOS_RESERVA = [
    'pendiente' => ['Pendiente', 'bg-warning text-dark', '#f0ad4e'],
    'confirmada' => ['Confirmada', 'bg-primary', '#0d6efd'],
    'entregada' => ['Entregada', 'bg-success', '#198754'],
    'devuelta' => ['Devuelta', 'bg-secondary', '#6c757d'],
    'cancelada' => ['Cancelada', 'bg-danger', '#dc3545'],
];

/** A qué estados se puede pasar desde cada uno. */
const TRANSICIONES_RESERVA = [
    'pendiente' => ['confirmada', 'cancelada'],
    'confirmada' => ['pendiente', 'entregada', 'cancelada'],
    'entregada' => ['devuelta'],
    'devuelta' => [],
    'cancelada' => ['pendiente'],
];

/** Estados en los que la reserva ocupa el vehículo. */
const ESTADOS_RESERVA_OCUPAN = ['pendiente', 'confirmada', 'entregada'];

/** Estados en los que se pueden cambiar vehículo y fechas (también arrastrando en el cronograma). */
const ESTADOS_RESERVA_MOVIBLES = ['pendiente', 'confirmada'];

/** Una reserva entregada que se pasa de fecha sin devolver ocupa el vehículo hasta estas horas después de ahora. */
const HORAS_BLOQUEO_SIN_DEVOLVER = 24;

/** Minutos de cortesía: devolver hasta 59 min tarde no cuenta como un día más. */
const MINUTOS_CORTESIA_RESERVA = 59;

/** Duración máxima de una reserva, en días. */
const DIAS_MAXIMOS_RESERVA = 366;

/** Niveles del depósito (octavos) => texto. */
const NIVELES_COMBUSTIBLE = [0 => 'Vacío', 1 => '1/8', 2 => '1/4', 3 => '3/8', 4 => '1/2', 5 => '5/8', 6 => '3/4', 7 => '7/8', 8 => 'Lleno'];

/** "2026-12-30T09:00", "2026-12-30 09:00[:ss]" -> "2026-12-30 09:00:00"; null si no es válida. */
function fechaHoraONull($valor): ?string
{
    $valor = str_replace('T', ' ', trim((string)$valor));
    foreach (['!Y-m-d H:i:s', '!Y-m-d H:i'] as $formato) {
        $f = DateTime::createFromFormat($formato, $valor);
        if ($f && $f->format(substr($formato, 1)) === $valor) {
            return $f->format('Y-m-d H:i:00');
        }
    }
    return null;
}

/** Días que se cobran: cada 24 h o fracción (con los minutos de cortesía), mínimo 1. */
function diasAlquiler(string $recogida, string $devolucion): int
{
    $segundos = strtotime($devolucion) - strtotime($recogida) - MINUTOS_CORTESIA_RESERVA * 60;
    return max(1, (int)ceil($segundos / 86400));
}

/**
 * Datos del vehículo para una reserva: tarifa aplicada (propia o del tipo), estado, km
 * y condiciones de km y combustible de su tipo.
 */
function vehiculoParaReserva(mysqli $conex, int $idVehiculo): ?array
{
    $stmt = $conex->prepare(
        "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.estado, v.km_actuales,
                COALESCE(v.precio_dia, t.precio_dia_base, 0) AS precio_dia,
                COALESCE(v.fianza, t.fianza_base, 0) AS fianza,
                t.km_dia_incluidos, COALESCE(t.precio_km_extra, 0) AS precio_km_extra,
                COALESCE(t.precio_litro_combustible, 0) AS precio_litro_combustible, t.deposito_litros
           FROM vehiculos v LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = v.id_tipo_vehiculo
          WHERE v.id_vehiculo = ?"
    );
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Convierte el formulario de reserva en [columna => valor] de `reservas`.
 * precio_dia, fianza y total quedan en null si vienen vacíos (los completa reservaCompletarImportes).
 * Las condiciones de km y combustible solo se devuelven si vienen en el formulario (vacío en
 * km incluidos = sin límite); si no vienen, reservaCompletarImportes pone las del vehículo.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function reservaLeerFormulario(array $entrada): array
{
    $c = [
        'id_vehiculo' => (int)($entrada['id_vehiculo'] ?? 0),
        'codigo_cliente' => (int)($entrada['codigo_cliente'] ?? 0),
        'id_conductor' => (int)($entrada['id_conductor'] ?? 0) ?: null,
        'fecha_recogida' => fechaHoraONull($entrada['fecha_recogida'] ?? ''),
        'fecha_devolucion' => fechaHoraONull($entrada['fecha_devolucion'] ?? ''),
        'lugar_recogida' => mb_substr(trim((string)($entrada['lugar_recogida'] ?? '')), 0, 150, 'UTF-8'),
        'lugar_devolucion' => mb_substr(trim((string)($entrada['lugar_devolucion'] ?? '')), 0, 150, 'UTF-8'),
        'obs' => trim((string)($entrada['obs'] ?? '')),
    ];
    if ($c['codigo_cliente'] <= 0) {
        return [[], 'Elija el cliente.'];
    }
    if ($c['id_vehiculo'] <= 0) {
        return [[], 'Elija el vehículo.'];
    }
    if ($c['fecha_recogida'] === null || $c['fecha_devolucion'] === null) {
        return [[], 'Indique la fecha y la hora de recogida y de devolución.'];
    }
    $error = reservaValidarFechas($c['fecha_recogida'], $c['fecha_devolucion']);
    if ($error !== null) {
        return [[], $error];
    }
    foreach (['precio_dia' => 'El precio por día', 'fianza' => 'La fianza', 'total' => 'El total'] as $campo => $nombre) {
        $c[$campo] = numeroDecimalONull($entrada[$campo] ?? '');
        if (trim((string)($entrada[$campo] ?? '')) !== '' && ($c[$campo] === null || $c[$campo] < 0)) {
            return [[], "$nombre no es un importe válido."];
        }
    }
    [$condiciones, $error] = condicionesAlquilerLeer($entrada);
    if ($error !== null) {
        return [[], $error];
    }
    return [$c + $condiciones, null];
}

function reservaValidarFechas(string $recogida, string $devolucion): ?string
{
    if ($devolucion <= $recogida) {
        return 'La devolución debe ser posterior a la recogida.';
    }
    if (diasAlquiler($recogida, $devolucion) > DIAS_MAXIMOS_RESERVA) {
        return 'Una reserva no puede durar más de ' . DIAS_MAXIMOS_RESERVA . ' días.';
    }
    return null;
}

/**
 * Días, y precio, fianza y total por defecto (tarifa del vehículo; total = precio × días).
 * Las condiciones de km y combustible que no vengan en $c se toman del tipo del vehículo.
 */
function reservaCompletarImportes(array $c, array $vehiculo): array
{
    $c['dias'] = diasAlquiler($c['fecha_recogida'], $c['fecha_devolucion']);
    $c['precio_dia'] = $c['precio_dia'] ?? (float)$vehiculo['precio_dia'];
    $c['fianza'] = $c['fianza'] ?? (float)$vehiculo['fianza'];
    $c['total'] = $c['total'] ?? round($c['precio_dia'] * $c['dias'], 2);
    foreach (COLUMNAS_CONDICIONES_ALQUILER as $col) {
        if (!array_key_exists($col, $c)) {
            $c[$col] = $vehiculo[$col];
        }
    }
    return $c;
}

/**
 * Lo que impide reservar el vehículo entre dos fechas: otras reservas que lo
 * ocupan (una entregada que se pasa de fecha sin devolver lo ocupa hasta
 * HORAS_BLOQUEO_SIN_DEVOLVER horas después de ahora) y mantenimientos programados o en curso (por días completos; uno en
 * curso sin salida prevista lo bloquea indefinidamente).
 *
 * @return string[] mensajes (vacío = disponible)
 */
function reservaConflictos(mysqli $conex, int $idVehiculo, string $desde, string $hasta, int $excluirReserva = 0): array
{
    $conflictos = [];
    $stmt = $conex->prepare(
        "SELECT r.id_reserva, r.estado, r.fecha_recogida, r.fecha_devolucion, CONCAT(c.nombre, ' ', c.apellidos) AS cliente
           FROM reservas r JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
          WHERE r.id_vehiculo = ? AND r.id_reserva <> ?
            AND r.estado IN ('pendiente', 'confirmada', 'entregada')
            AND r.fecha_recogida < ?
            AND IF(r.estado = 'entregada' AND r.fecha_devolucion < NOW(), NOW() + INTERVAL ? HOUR, r.fecha_devolucion) > ?
       ORDER BY r.fecha_recogida LIMIT 3"
    );
    $horas = HORAS_BLOQUEO_SIN_DEVOLVER;
    $stmt->bind_param('iisis', $idVehiculo, $excluirReserva, $hasta, $horas, $desde);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        $conflictos[] = 'Reserva nº ' . $r['id_reserva'] . ' de ' . trim($r['cliente']) . ' (' . ESTADOS_RESERVA[$r['estado']][0] . ', '
            . date('d/m/Y H:i', strtotime($r['fecha_recogida'])) . ' – ' . date('d/m/Y H:i', strtotime($r['fecha_devolucion'])) . ')'
            . ($r['estado'] === 'entregada' ? ': el vehículo aún no se ha devuelto' : '');
    }

    $stmt = $conex->prepare(
        "SELECT m.estado, m.fecha_inicio, m.fecha_fin, CONCAT_WS(': ', t.nombre, NULLIF(m.descripcion, '')) AS concepto
           FROM mantenimientos m LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
          WHERE m.id_vehiculo = ? AND m.estado IN ('programado', 'en_curso')
            AND m.fecha_inicio < ?
            AND (CASE WHEN m.fecha_fin IS NOT NULL THEN DATE_ADD(m.fecha_fin, INTERVAL 1 DAY)
                      WHEN m.estado = 'en_curso' THEN '9999-12-31'
                      ELSE DATE_ADD(m.fecha_inicio, INTERVAL 1 DAY) END) > ?
       ORDER BY m.fecha_inicio LIMIT 3"
    );
    $stmt->bind_param('iss', $idVehiculo, $hasta, $desde);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $m) {
        $periodo = date('d/m/Y', strtotime($m['fecha_inicio']))
            . ($m['fecha_fin'] ? ' – ' . date('d/m/Y', strtotime($m['fecha_fin'])) : ($m['estado'] === 'en_curso' ? ', sin salida prevista' : ''));
        $conflictos[] = 'Mantenimiento ' . ($m['estado'] === 'en_curso' ? 'en curso' : 'programado') . ': ' . $m['concepto'] . " ($periodo)";
    }
    return $conflictos;
}

/** ¿El conductor puede llevar el vehículo? Devuelve el error o null. */
function reservaValidarConductor(mysqli $conex, ?int $idConductor, int $codigoCliente, string $fechaDevolucion): ?string
{
    if ($idConductor === null) {
        return null;
    }
    $stmt = $conex->prepare("SELECT codigo_cliente, activo, carnet_fecha_caducidad, CONCAT(nombre, ' ', apellidos) AS nombre FROM clientes_conductores WHERE id_conductor = ?");
    $stmt->bind_param('i', $idConductor);
    $stmt->execute();
    $conductor = $stmt->get_result()->fetch_assoc();
    if (!$conductor || (int)$conductor['codigo_cliente'] !== $codigoCliente) {
        return 'El conductor no pertenece a este cliente.';
    }
    if (!(int)$conductor['activo']) {
        return 'El conductor ' . trim($conductor['nombre']) . ' está dado de baja.';
    }
    if ($conductor['carnet_fecha_caducidad'] !== null && $conductor['carnet_fecha_caducidad'] < substr($fechaDevolucion, 0, 10)) {
        return 'El carné de ' . trim($conductor['nombre']) . ' caduca el ' . date('d/m/Y', strtotime($conductor['carnet_fecha_caducidad'])) . ', antes de la devolución.';
    }
    return null;
}

/**
 * Estado del vehículo según sus reservas: "Alquilada" mientras tenga una
 * entregada; si ya no tiene ninguna, de "Alquilada" vuelve a "Disponible".
 * No toca los vehículos en taller ni de baja.
 */
function vehiculoSincronizarReservas(mysqli $conex, int $idVehiculo): void
{
    $stmt = $conex->prepare(
        "UPDATE vehiculos v
            SET v.estado = IF(EXISTS(SELECT 1 FROM reservas r WHERE r.id_vehiculo = v.id_vehiculo AND r.estado = 'entregada'),
                              IF(v.estado = 'disponible', 'alquilada', v.estado),
                              IF(v.estado = 'alquilada', 'disponible', v.estado))
          WHERE v.id_vehiculo = ?"
    );
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
}

/** Reserva con los datos de vehículo, cliente y conductor (o null). */
function reservaLeer(mysqli $conex, int $idReserva): ?array
{
    $stmt = $conex->prepare(
        "SELECT r.*, v.matricula, CONCAT(v.marca, ' ', v.modelo) AS vehiculo, v.km_actuales,
                TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS cliente,
                TRIM(CONCAT(cd.nombre, ' ', cd.apellidos)) AS conductor
           FROM reservas r
           JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
           JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
      LEFT JOIN clientes_conductores cd ON cd.id_conductor = r.id_conductor
          WHERE r.id_reserva = ?"
    );
    $stmt->bind_param('i', $idReserva);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/**
 * Cambia el estado de una reserva comprobando la transición y sus requisitos.
 *   entregada: conductor asignado, vehículo libre (sin otra entregada ni en taller),
 *              km de salida (>= los actuales) y combustible; el vehículo pasa a Alquilada.
 *   devuelta:  km de entrada (>= los de salida) y combustible; actualiza los km del
 *              vehículo y lo deja Disponible.
 *   pendiente / confirmada: vuelve a comprobar la disponibilidad.
 *   cancelada: motivo opcional.
 * $datos: km, combustible, fecha (Y-m-d H:i, por defecto ahora), id_motivo_cancelacion.
 *
 * @return array{0: bool, 1: string} [ok, mensaje]
 */
function reservaCambiarEstado(mysqli $conex, int $idReserva, string $nuevo, array $datos = []): array
{
    $r = reservaLeer($conex, $idReserva);
    if (!$r) {
        return [false, 'La reserva no existe.'];
    }
    if (!array_key_exists($nuevo, ESTADOS_RESERVA)) {
        return [false, 'Estado no válido.'];
    }
    if (!in_array($nuevo, TRANSICIONES_RESERVA[$r['estado']], true)) {
        return [false, 'Una reserva ' . mb_strtolower(ESTADOS_RESERVA[$r['estado']][0]) . ' no puede pasar a ' . mb_strtolower(ESTADOS_RESERVA[$nuevo][0]) . '.'];
    }
    $idVehiculo = (int)$r['id_vehiculo'];
    $fecha = fechaHoraONull($datos['fecha'] ?? '') ?? date('Y-m-d H:i:00');
    $km = enteroReservaONull($datos['km'] ?? '');
    $combustible = (isset($datos['combustible']) && $datos['combustible'] !== '' && ctype_digit((string)$datos['combustible']))
        ? (int)$datos['combustible'] : null;

    if (in_array($nuevo, ['pendiente', 'confirmada'], true)) {
        $conflictos = reservaConflictos($conex, $idVehiculo, $r['fecha_recogida'], $r['fecha_devolucion'], $idReserva);
        if ($conflictos) {
            return [false, 'El vehículo no está libre: ' . implode('; ', $conflictos)];
        }
        $stmt = $conex->prepare("UPDATE reservas SET estado = ?, id_motivo_cancelacion = NULL WHERE id_reserva = ?");
        $stmt->bind_param('si', $nuevo, $idReserva);
        $stmt->execute();
        return [true, 'Reserva ' . mb_strtolower(ESTADOS_RESERVA[$nuevo][0]) . '.'];
    }

    if ($nuevo === 'cancelada') {
        $motivo = (int)($datos['id_motivo_cancelacion'] ?? 0) ?: null;
        $stmt = $conex->prepare("UPDATE reservas SET estado = 'cancelada', id_motivo_cancelacion = ? WHERE id_reserva = ?");
        $stmt->bind_param('ii', $motivo, $idReserva);
        $stmt->execute();
        return [true, 'Reserva cancelada.'];
    }

    if ($km === false || $km === null) {
        return [false, 'Indique los km del vehículo.'];
    }
    if ($combustible === null || $combustible > 8) {
        return [false, 'Indique el nivel de combustible.'];
    }

    if ($nuevo === 'entregada') {
        if ($r['id_conductor'] === null) {
            return [false, 'Asigne un conductor a la reserva antes de entregar el vehículo.'];
        }
        $error = reservaValidarConductor($conex, (int)$r['id_conductor'], (int)$r['codigo_cliente'], $r['fecha_devolucion']);
        if ($error !== null) {
            return [false, $error];
        }
        $stmt = $conex->prepare(
            "SELECT v.estado, v.km_actuales,
                    (SELECT r2.id_reserva FROM reservas r2 WHERE r2.id_vehiculo = v.id_vehiculo AND r2.estado = 'entregada' AND r2.id_reserva <> ? LIMIT 1) AS otra,
                    (SELECT COUNT(*) FROM mantenimientos m WHERE m.id_vehiculo = v.id_vehiculo AND m.estado = 'en_curso') AS en_taller
               FROM vehiculos v WHERE v.id_vehiculo = ?"
        );
        $stmt->bind_param('ii', $idReserva, $idVehiculo);
        $stmt->execute();
        $v = $stmt->get_result()->fetch_assoc();
        if ($v['estado'] === 'baja') {
            return [false, 'El vehículo está dado de baja.'];
        }
        if ($v['otra']) {
            return [false, 'El vehículo sigue entregado en la reserva nº ' . $v['otra'] . ': regístrela como devuelta primero.'];
        }
        if ((int)$v['en_taller'] > 0) {
            return [false, 'El vehículo tiene un mantenimiento en curso: termínelo antes de entregarlo.'];
        }
        if ($km < (int)$v['km_actuales']) {
            return [false, 'Los km de salida no pueden ser menores que los actuales del vehículo (' . number_format((int)$v['km_actuales'], 0, ',', '.') . ').'];
        }
        $stmt = $conex->prepare("UPDATE reservas SET estado = 'entregada', fecha_entrega_real = ?, km_salida = ?, combustible_salida = ? WHERE id_reserva = ?");
        $stmt->bind_param('siii', $fecha, $km, $combustible, $idReserva);
        $stmt->execute();
        $stmt = $conex->prepare("UPDATE vehiculos SET km_actuales = GREATEST(km_actuales, ?) WHERE id_vehiculo = ?");
        $stmt->bind_param('ii', $km, $idVehiculo);
        $stmt->execute();
        vehiculoSincronizarReservas($conex, $idVehiculo);
        return [true, 'Vehículo entregado.'];
    }

    // devuelta
    if ($km < (int)$r['km_salida']) {
        return [false, 'Los km de entrada no pueden ser menores que los de salida (' . number_format((int)$r['km_salida'], 0, ',', '.') . ').'];
    }
    if ($r['fecha_entrega_real'] !== null && $fecha < $r['fecha_entrega_real']) {
        return [false, 'La devolución no puede ser anterior a la entrega.'];
    }
    $stmt = $conex->prepare("UPDATE reservas SET estado = 'devuelta', fecha_devolucion_real = ?, km_entrada = ?, combustible_entrada = ? WHERE id_reserva = ?");
    $stmt->bind_param('siii', $fecha, $km, $combustible, $idReserva);
    $stmt->execute();
    $stmt = $conex->prepare("UPDATE vehiculos SET km_actuales = GREATEST(km_actuales, ?) WHERE id_vehiculo = ?");
    $stmt->bind_param('ii', $km, $idVehiculo);
    $stmt->execute();
    vehiculoSincronizarReservas($conex, $idVehiculo);
    $kmRecorridos = $km - (int)$r['km_salida'];
    return [true, 'Vehículo devuelto: ' . number_format($kmRecorridos, 0, ',', '.') . ' km recorridos.'];
}

/** Entero sin signo con o sin puntos de miles; '' -> null; false si no es un número. */
function enteroReservaONull($valor)
{
    $valor = trim(str_replace(['.', ' '], '', (string)$valor));
    if ($valor === '') {
        return null;
    }
    return ctype_digit($valor) ? (int)$valor : false;
}

/** Columnas de `reservas` que se guardan desde el formulario. */
const COLUMNAS_FORMULARIO_RESERVA = ['id_vehiculo', 'codigo_cliente', 'id_conductor', 'fecha_recogida', 'fecha_devolucion',
    'lugar_recogida', 'lugar_devolucion', 'precio_dia', 'dias', 'total', 'fianza', 'obs',
    'km_dia_incluidos', 'precio_km_extra', 'precio_litro_combustible', 'deposito_litros'];

/** Estados en los que ya no se cambian los extras ni las condiciones de km y combustible. */
const ESTADOS_RESERVA_CERRADOS = ['devuelta', 'cancelada'];

/**
 * Comprobaciones comunes de crear_reserva.php y editar_reserva.php sobre los campos ya
 * leídos con reservaLeerFormulario(): cliente (y si tiene las reservas bloqueadas),
 * vehículo, conductor y disponibilidad; completa los importes.
 *   $estado         estado con el que queda la reserva
 *   $cambiaCliente / $cambiaVehiculo   en un alta, true
 *   $excluirReserva la reserva que se edita (0 en un alta), para no chocar consigo misma
 * Devuelve [campos, null, []] o [[], mensaje de error, conflictos].
 */
function reservaComprobarGuardado(mysqli $conex, array $c, string $estado, bool $cambiaCliente, bool $cambiaVehiculo, int $excluirReserva = 0): array
{
    $stmt = $conex->prepare("SELECT bloquear_ventas FROM clientes WHERE codigo_cliente = ?");
    $stmt->bind_param('i', $c['codigo_cliente']);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
    if (!$cliente) {
        return [[], 'El cliente no existe.', []];
    }
    // Cliente con las reservas bloqueadas (ficha del cliente, datos financieros): no se le hacen reservas nuevas.
    if ($cliente['bloquear_ventas'] === 's' && $cambiaCliente) {
        return [[], 'Este cliente tiene las reservas bloqueadas (ver su ficha).', []];
    }
    $vehiculo = vehiculoParaReserva($conex, $c['id_vehiculo']);
    if (!$vehiculo) {
        return [[], 'El vehículo no existe.', []];
    }
    if ($vehiculo['estado'] === 'baja' && $cambiaVehiculo) {
        return [[], 'El vehículo está dado de baja.', []];
    }
    if (in_array($estado, ESTADOS_RESERVA_OCUPAN, true)) {
        $error = reservaValidarConductor($conex, $c['id_conductor'], $c['codigo_cliente'], $c['fecha_devolucion']);
        if ($error !== null) {
            return [[], $error, []];
        }
        $conflictos = reservaConflictos($conex, $c['id_vehiculo'], $c['fecha_recogida'], $c['fecha_devolucion'], $excluirReserva);
        if ($conflictos) {
            return [[], 'El vehículo no está libre en esas fechas: ' . implode('; ', $conflictos), $conflictos];
        }
    }
    return [reservaCompletarImportes($c, $vehiculo), null, []];
}

/* ---------------------------------------------------------------------- */
/* EXTRAS DE LA RESERVA                                                    */
/* ---------------------------------------------------------------------- */

/**
 * Los extras pedidos en el formulario: extras[n][id_extra], extras[n][cantidad].
 * El formulario envía extras_enviados=1; si no viene, los extras no se tocan (null).
 *
 * @return array{0: ?array<int, int>, 1: ?string} [[id_extra => cantidad] o null, error]
 */
function reservaLeerExtrasFormulario(array $entrada): array
{
    if (empty($entrada['extras_enviados'])) {
        return [null, null];
    }
    $pedidos = [];
    foreach ((array)($entrada['extras'] ?? []) as $linea) {
        $idExtra = (int)($linea['id_extra'] ?? 0);
        $cantidad = trim((string)($linea['cantidad'] ?? '1'));
        if ($idExtra <= 0) {
            continue;
        }
        if (!ctype_digit($cantidad) || (int)$cantidad < 1 || (int)$cantidad > CANTIDAD_MAXIMA_EXTRA) {
            return [null, 'La cantidad de cada extra debe estar entre 1 y ' . CANTIDAD_MAXIMA_EXTRA . '.'];
        }
        // El mismo extra dos veces: se suman las cantidades.
        $pedidos[$idExtra] = min(CANTIDAD_MAXIMA_EXTRA, ($pedidos[$idExtra] ?? 0) + (int)$cantidad);
    }
    return [$pedidos, null];
}

/** Extras guardados de una reserva, por id_extra. */
function reservaExtrasGuardados(mysqli $conex, int $idReserva): array
{
    $stmt = $conex->prepare("SELECT id_extra, nombre, modo, precio, cantidad, importe FROM reservas_extras WHERE id_reserva = ? ORDER BY nombre");
    $stmt->bind_param('i', $idReserva);
    $stmt->execute();
    return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'id_extra');
}

/**
 * Convierte los extras pedidos en líneas listas para guardar. Los que la reserva ya tenía
 * conservan su nombre, modo y precio (lo acordado); los nuevos toman los del catálogo y
 * deben estar activos.
 *
 * @param array<int, int> $pedidos [id_extra => cantidad]
 * @return array{0: array<int, array>, 1: ?string} [líneas, error]
 */
function reservaPrepararExtras(mysqli $conex, int $idReserva, array $pedidos): array
{
    $guardados = $idReserva ? reservaExtrasGuardados($conex, $idReserva) : [];
    $nuevos = array_diff(array_keys($pedidos), array_keys($guardados));
    $catalogo = [];
    if ($nuevos) {
        $marcas = rtrim(str_repeat('?, ', count($nuevos)), ', ');
        $stmt = $conex->prepare("SELECT id_extra, nombre, modo, precio, activo FROM extras_alquiler WHERE id_extra IN ($marcas)");
        bindTodoTexto($stmt, array_values($nuevos));
        $stmt->execute();
        $catalogo = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), null, 'id_extra');
    }
    $lineas = [];
    foreach ($pedidos as $idExtra => $cantidad) {
        $origen = $guardados[$idExtra] ?? $catalogo[$idExtra] ?? null;
        if ($origen === null) {
            return [[], 'Uno de los extras ya no existe. Vuelva a abrir la reserva.'];
        }
        if (!isset($guardados[$idExtra]) && !(int)$origen['activo']) {
            return [[], 'El extra «' . $origen['nombre'] . '» ya no se ofrece.'];
        }
        $lineas[$idExtra] = [
            'id_extra' => $idExtra, 'nombre' => $origen['nombre'], 'modo' => $origen['modo'],
            'precio' => (float)$origen['precio'], 'cantidad' => $cantidad,
        ];
    }
    return [$lineas, null];
}

/**
 * Guarda los extras de una reserva (quita los que ya no estén) y su total.
 * Devuelve el total de los extras.
 */
function reservaGuardarExtras(mysqli $conex, int $idReserva, array $lineas, int $dias): float
{
    $ids = array_keys($lineas);
    if ($ids) {
        $marcas = rtrim(str_repeat('?, ', count($ids)), ', ');
        $stmt = $conex->prepare("DELETE FROM reservas_extras WHERE id_reserva = ? AND id_extra NOT IN ($marcas)");
        bindTodoTexto($stmt, array_merge([$idReserva], $ids));
    } else {
        $stmt = $conex->prepare("DELETE FROM reservas_extras WHERE id_reserva = ?");
        $stmt->bind_param('i', $idReserva);
    }
    $stmt->execute();

    $stmt = $conex->prepare(
        "INSERT INTO reservas_extras (id_reserva, id_extra, nombre, modo, precio, cantidad, importe) VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE cantidad = VALUES(cantidad), importe = VALUES(importe)"
    );
    foreach ($lineas as $l) {
        $importe = importeExtraAlquiler($l['precio'], $l['cantidad'], $l['modo'], $dias);
        $stmt->bind_param('iissdid', $idReserva, $l['id_extra'], $l['nombre'], $l['modo'], $l['precio'], $l['cantidad'], $importe);
        $stmt->execute();
    }
    return reservaRecalcularExtras($conex, $idReserva, $dias);
}

/**
 * Vuelve a calcular el importe de los extras con los días de la reserva (los que se cobran
 * por día cambian al mover o alargar la reserva) y guarda su total. Devuelve el total.
 */
function reservaRecalcularExtras(mysqli $conex, int $idReserva, int $dias): float
{
    $stmt = $conex->prepare("UPDATE reservas_extras SET importe = ROUND(precio * cantidad * IF(modo = 'dia', ?, 1), 2) WHERE id_reserva = ?");
    $stmt->bind_param('ii', $dias, $idReserva);
    $stmt->execute();
    $stmt = $conex->prepare(
        "UPDATE reservas SET total_extras = (SELECT COALESCE(SUM(importe), 0) FROM reservas_extras WHERE id_reserva = ?) WHERE id_reserva = ?"
    );
    $stmt->bind_param('ii', $idReserva, $idReserva);
    $stmt->execute();
    $stmt = $conex->prepare("SELECT total_extras FROM reservas WHERE id_reserva = ?");
    $stmt->bind_param('i', $idReserva);
    $stmt->execute();
    return (float)$stmt->get_result()->fetch_row()[0];
}

/* ---------------------------------------------------------------------- */
/* OTROS CARGOS DE LA RESERVA                                              */
/* ---------------------------------------------------------------------- */

/** Origen de un cargo => texto. */
const ORIGENES_CARGO_RESERVA = [
    'presupuesto' => 'Del presupuesto',
    'devolucion' => 'De la devolución',
];

/** Otros cargos de una reserva (ni el alquiler ni los extras). */
function reservaCargos(mysqli $conex, int $idReserva): array
{
    $stmt = $conex->prepare("SELECT id_cargo, concepto, cantidad, precio, importe, origen FROM reservas_cargos WHERE id_reserva = ? ORDER BY id_cargo");
    $stmt->bind_param('i', $idReserva);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/**
 * Añade un cargo a la reserva. importe = precio × cantidad, salvo que se dé ya calculado
 * (el de una línea del presupuesto, con su descuento). No recalcula el total: reservaRecalcularCargos.
 */
function reservaAnadirCargo(mysqli $conex, int $idReserva, string $concepto, float $cantidad, float $precio, string $origen, ?float $importe = null): void
{
    $importe = $importe ?? round($cantidad * $precio, 2);
    $concepto = mb_substr($concepto, 0, 255, 'UTF-8');
    $stmt = $conex->prepare("INSERT INTO reservas_cargos (id_reserva, concepto, cantidad, precio, importe, origen) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('isddds', $idReserva, $concepto, $cantidad, $precio, $importe, $origen);
    $stmt->execute();
}

/** Guarda en la reserva el total de sus otros cargos y lo devuelve. */
function reservaRecalcularCargos(mysqli $conex, int $idReserva): float
{
    $stmt = $conex->prepare(
        "UPDATE reservas SET total_cargos = (SELECT COALESCE(SUM(importe), 0) FROM reservas_cargos WHERE id_reserva = ?) WHERE id_reserva = ?"
    );
    $stmt->bind_param('ii', $idReserva, $idReserva);
    $stmt->execute();
    $stmt = $conex->prepare("SELECT total_cargos FROM reservas WHERE id_reserva = ?");
    $stmt->bind_param('i', $idReserva);
    $stmt->execute();
    return (float)$stmt->get_result()->fetch_row()[0];
}
