<?php
/**
 * Mantenimiento de la flota: lectura del formulario, cálculo del siguiente
 * mantenimiento, efecto sobre el vehículo (km, ITV, "en taller") y avisos
 * de vencimientos. Lo usan mantenimientos/, vehiculos/ y el menú.
 */
require_once __DIR__ . '/vehiculos.php';

/** Estados de un mantenimiento => [texto, clase del badge]. */
const ESTADOS_MANTENIMIENTO = [
    'programado' => ['Programado', 'bg-info text-dark'],
    'en_curso' => ['En curso', 'bg-warning text-dark'],
    'realizado' => ['Realizado', 'bg-success'],
];

/** Km de antelación con que se avisa de un mantenimiento por kilometraje. */
const KM_AVISO_MANTENIMIENTO = 1000;

/** Tipo de mantenimiento o null si no existe. */
function tipoMantenimiento(mysqli $conex, ?int $idTipo): ?array
{
    if (!$idTipo) {
        return null;
    }
    $stmt = $conex->prepare("SELECT * FROM tipos_mantenimiento WHERE id_tipo_mantenimiento = ?");
    $stmt->bind_param('i', $idTipo);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc() ?: null;
}

/** Entero sin signo escrito con o sin puntos de miles; '' -> null; false si no es un número. */
function enteroONull($valor)
{
    $valor = trim(str_replace(['.', ' '], '', (string)$valor));
    if ($valor === '') {
        return null;
    }
    return ctype_digit($valor) ? (int)$valor : false;
}

/**
 * Convierte el formulario de mantenimiento en [columna => valor] de `mantenimientos`.
 * Es un formulario completo: los campos que faltan quedan vacíos.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function mantenimientoLeerFormulario(array $entrada): array
{
    $c = [
        'id_vehiculo' => (int)($entrada['id_vehiculo'] ?? 0),
        'id_tipo_mantenimiento' => (int)($entrada['id_tipo_mantenimiento'] ?? 0) ?: null,
        'estado' => (string)($entrada['estado'] ?? 'programado'),
        'fecha_inicio' => fechaYmdONull($entrada['fecha_inicio'] ?? ''),
        'fecha_fin' => fechaYmdONull($entrada['fecha_fin'] ?? ''),
        'descripcion' => mb_substr(trim((string)($entrada['descripcion'] ?? '')), 0, 255, 'UTF-8'),
        'id_proveedor' => (int)($entrada['id_proveedor'] ?? 0) ?: null,
        'proxima_fecha' => fechaYmdONull($entrada['proxima_fecha'] ?? ''),
        'obs' => trim((string)($entrada['obs'] ?? '')),
    ];

    if ($c['id_vehiculo'] <= 0) {
        return [[], 'Elija el vehículo.'];
    }
    if (!array_key_exists($c['estado'], ESTADOS_MANTENIMIENTO)) {
        return [[], 'Estado no válido.'];
    }
    if ($c['id_tipo_mantenimiento'] === null && $c['descripcion'] === '') {
        return [[], 'Indique el tipo de mantenimiento o una descripción.'];
    }
    if ($c['fecha_inicio'] === null) {
        return [[], 'Indique la fecha.'];
    }

    foreach (['km' => 'Los km', 'proximo_km' => 'Los km del próximo'] as $campo => $nombre) {
        $c[$campo] = enteroONull($entrada[$campo] ?? '');
        if ($c[$campo] === false) {
            return [[], "$nombre deben ser un número entero."];
        }
    }
    $c['coste'] = numeroDecimalONull($entrada['coste'] ?? '');
    if (trim((string)($entrada['coste'] ?? '')) !== '' && ($c['coste'] === null || $c['coste'] < 0)) {
        return [[], 'El coste no es un importe válido.'];
    }

    $hoy = date('Y-m-d');
    if ($c['estado'] === 'realizado') {
        $c['fecha_fin'] = $c['fecha_fin'] ?? $c['fecha_inicio'];
        if ($c['fecha_fin'] > $hoy) {
            return [[], 'Un mantenimiento realizado no puede terminar en una fecha futura.'];
        }
    }
    if ($c['estado'] !== 'programado' && $c['fecha_inicio'] > $hoy) {
        return [[], 'Un mantenimiento en curso o realizado no puede empezar en una fecha futura.'];
    }
    if ($c['fecha_fin'] !== null && $c['fecha_fin'] < $c['fecha_inicio']) {
        return [[], 'La fecha de fin no puede ser anterior a la de inicio.'];
    }
    $referencia = $c['fecha_fin'] ?? $c['fecha_inicio'];
    if ($c['proxima_fecha'] !== null && $c['proxima_fecha'] <= $referencia) {
        return [[], 'La próxima fecha debe ser posterior a la del mantenimiento.'];
    }
    if ($c['proximo_km'] !== null && $c['km'] !== null && $c['proximo_km'] <= $c['km']) {
        return [[], 'Los km del próximo deben ser mayores que los de este mantenimiento.'];
    }

    return [$c, null];
}

/** 'Y-m-d' + N meses; si el día no existe en el mes de destino, el último del mes (31/01 + 1 = 28/02). */
function sumarMesesFecha(string $fecha, int $meses): string
{
    $f = new DateTime($fecha);
    $dia = (int)$f->format('d');
    $f->modify('first day of this month')->modify("+$meses months");
    $f->setDate((int)$f->format('Y'), (int)$f->format('m'), min($dia, (int)$f->format('t')));
    return $f->format('Y-m-d');
}

/**
 * Al realizar un mantenimiento periódico, si no se indicó cuándo toca el
 * siguiente se calcula con los intervalos del tipo.
 */
function mantenimientoCompletarProximo(array $c, ?array $tipo): array
{
    if ($c['estado'] !== 'realizado' || $tipo === null) {
        return $c;
    }
    if ($c['proxima_fecha'] === null && !empty($tipo['intervalo_meses'])) {
        $c['proxima_fecha'] = sumarMesesFecha($c['fecha_fin'], (int)$tipo['intervalo_meses']);
    }
    if ($c['proximo_km'] === null && $c['km'] !== null && !empty($tipo['intervalo_km'])) {
        $c['proximo_km'] = $c['km'] + (int)$tipo['intervalo_km'];
    }
    return $c;
}

/**
 * Aplica al vehículo el efecto de sus mantenimientos:
 *  - km_actuales: nunca por debajo de los km de un mantenimiento en curso o realizado;
 *  - fecha_itv: la próxima fecha de la última ITV realizada;
 *  - estado: "En taller" mientras haya alguno en curso; cuando se termina el
 *    último en curso ($terminoEnCurso) vuelve a "Disponible".
 * Un vehículo dado de baja no cambia de estado.
 *
 * @return array{km_actuales: int, estado: string, fecha_itv: ?string}
 */
function vehiculoSincronizarMantenimientos(mysqli $conex, int $idVehiculo, bool $terminoEnCurso = false): array
{
    $stmt = $conex->prepare(
        "UPDATE vehiculos v
            SET v.km_actuales = GREATEST(v.km_actuales, COALESCE((SELECT MAX(m.km) FROM mantenimientos m
                                 WHERE m.id_vehiculo = v.id_vehiculo AND m.estado IN ('en_curso', 'realizado')), 0))
          WHERE v.id_vehiculo = ?"
    );
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();

    $stmt = $conex->prepare(
        "SELECT m.proxima_fecha FROM mantenimientos m
           JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento AND t.es_itv = 1
          WHERE m.id_vehiculo = ? AND m.estado = 'realizado' AND m.proxima_fecha IS NOT NULL
       ORDER BY m.fecha_fin DESC, m.id_mantenimiento DESC LIMIT 1"
    );
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    if ($fila = $stmt->get_result()->fetch_row()) {
        $stmt = $conex->prepare("UPDATE vehiculos SET fecha_itv = ? WHERE id_vehiculo = ?");
        $stmt->bind_param('si', $fila[0], $idVehiculo);
        $stmt->execute();
    }

    $stmt = $conex->prepare("SELECT COUNT(*) FROM mantenimientos WHERE id_vehiculo = ? AND estado = 'en_curso'");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $enCurso = (int)$stmt->get_result()->fetch_row()[0];
    if ($enCurso > 0 || $terminoEnCurso) {
        $stmt = $conex->prepare($enCurso > 0
            ? "UPDATE vehiculos SET estado = 'taller' WHERE id_vehiculo = ? AND estado <> 'baja'"
            : "UPDATE vehiculos SET estado = 'disponible' WHERE id_vehiculo = ? AND estado = 'taller'");
        $stmt->bind_param('i', $idVehiculo);
        $stmt->execute();
    }

    $stmt = $conex->prepare("SELECT km_actuales, estado, fecha_itv FROM vehiculos WHERE id_vehiculo = ?");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $v = $stmt->get_result()->fetch_assoc() ?: ['km_actuales' => 0, 'estado' => '', 'fecha_itv' => null];
    $v['km_actuales'] = (int)$v['km_actuales'];
    return $v;
}

/**
 * Avisos de la flota (vehículos que no están de baja), lo más urgente primero:
 *  - ITV y seguro vencidos o que vencen en DIAS_AVISO_VENCIMIENTO días;
 *  - mantenimientos periódicos cuya próxima fecha o próximos km se acercan
 *    (KM_AVISO_MANTENIMIENTO), según el último realizado de cada tipo;
 *  - mantenimientos programados cuya fecha ya pasó sin empezarlos.
 * 'programado' = ya hay uno programado o en curso de ese tipo (no cuenta como pendiente).
 */
function vencimientosFlota(mysqli $conex, ?int $idVehiculo = null): array
{
    $filtro = $idVehiculo ? 'AND v.id_vehiculo = ' . (int)$idVehiculo : '';
    $vehiculos = [];
    foreach ($conex->query("SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.km_actuales, v.fecha_itv, v.fecha_vto_seguro
                              FROM vehiculos v WHERE v.estado <> 'baja' $filtro")->fetch_all(MYSQLI_ASSOC) as $v) {
        $vehiculos[(int)$v['id_vehiculo']] = $v;
    }
    if (!$vehiculos) {
        return [];
    }
    $ids = implode(',', array_keys($vehiculos));

    // Tipos con algo pendiente (programado o en curso) por vehículo
    $pendientes = [];
    foreach ($conex->query("SELECT DISTINCT id_vehiculo, id_tipo_mantenimiento FROM mantenimientos
                             WHERE estado IN ('programado', 'en_curso') AND id_tipo_mantenimiento IS NOT NULL
                               AND id_vehiculo IN ($ids)")->fetch_all(MYSQLI_NUM) as [$idV, $idT]) {
        $pendientes["$idV-$idT"] = true;
    }
    $tipoItv = $conex->query("SELECT id_tipo_mantenimiento FROM tipos_mantenimiento WHERE es_itv = 1 ORDER BY id_tipo_mantenimiento LIMIT 1")->fetch_row();
    $idTipoItv = $tipoItv ? (int)$tipoItv[0] : null;

    $avisos = [];
    $nuevo = function (array $v, string $concepto, ?int $idTipo, string $estado, string $texto, array $extra = []) use (&$avisos, $pendientes) {
        $avisos[] = array_merge([
            'id_vehiculo' => (int)$v['id_vehiculo'],
            'matricula' => $v['matricula'],
            'vehiculo' => trim($v['marca'] . ' ' . $v['modelo']),
            'concepto' => $concepto,
            'id_tipo_mantenimiento' => $idTipo,
            'id_mantenimiento' => null,
            'estado' => $estado,
            'texto' => $texto,
            'fecha' => null,
            'dias' => null,
            'km_restantes' => null,
            'programado' => $idTipo !== null && isset($pendientes[$v['id_vehiculo'] . '-' . $idTipo]),
        ], $extra);
    };
    $textoFecha = function (array $vto, string $fecha, string $que) {
        return $vto['estado'] === 'vencido'
            ? "$que el " . formatearFechaDmy($fecha) . ' (hace ' . (-$vto['dias']) . ' días)'
            : "$que el " . formatearFechaDmy($fecha) . ' (dentro de ' . $vto['dias'] . ' días)';
    };

    // ITV y seguro
    foreach ($vehiculos as $v) {
        foreach (['fecha_itv' => ['ITV', $idTipoItv], 'fecha_vto_seguro' => ['Seguro', null]] as $campo => [$concepto, $idTipo]) {
            $vto = estadoVencimiento($v[$campo]);
            if (in_array($vto['estado'], ['vencido', 'proximo'], true)) {
                $nuevo($v, $concepto, $idTipo, $vto['estado'], $textoFecha($vto, $v[$campo], $vto['estado'] === 'vencido' ? 'Venció' : 'Vence'),
                    ['fecha' => $v[$campo], 'dias' => $vto['dias']]);
            }
        }
    }

    // Mantenimientos periódicos: el último realizado de cada tipo (no ITV) por vehículo
    $vistos = [];
    $sql = "SELECT m.id_vehiculo, m.id_tipo_mantenimiento, m.proxima_fecha, m.proximo_km, t.nombre
              FROM mantenimientos m
              JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento AND t.es_itv = 0
             WHERE m.estado = 'realizado' AND m.id_vehiculo IN ($ids)
          ORDER BY m.fecha_fin DESC, m.id_mantenimiento DESC";
    foreach ($conex->query($sql)->fetch_all(MYSQLI_ASSOC) as $m) {
        $clave = $m['id_vehiculo'] . '-' . $m['id_tipo_mantenimiento'];
        if (isset($vistos[$clave])) {
            continue;
        }
        $vistos[$clave] = true;
        $v = $vehiculos[(int)$m['id_vehiculo']];
        $motivos = [];
        $estado = null;
        $extra = [];
        if ($m['proxima_fecha'] !== null) {
            $vto = estadoVencimiento($m['proxima_fecha']);
            if (in_array($vto['estado'], ['vencido', 'proximo'], true)) {
                $estado = $vto['estado'];
                $motivos[] = $textoFecha($vto, $m['proxima_fecha'], $vto['estado'] === 'vencido' ? 'Tocaba' : 'Toca');
                $extra += ['fecha' => $m['proxima_fecha'], 'dias' => $vto['dias']];
            }
        }
        if ($m['proximo_km'] !== null) {
            $restantes = (int)$m['proximo_km'] - (int)$v['km_actuales'];
            if ($restantes <= KM_AVISO_MANTENIMIENTO) {
                $estado = ($restantes <= 0 || $estado === 'vencido') ? 'vencido' : 'proximo';
                $motivos[] = $restantes <= 0
                    ? 'Tocaba a los ' . number_format((int)$m['proximo_km'], 0, ',', '.') . ' km (pasado en ' . number_format(-$restantes, 0, ',', '.') . ' km)'
                    : 'Toca a los ' . number_format((int)$m['proximo_km'], 0, ',', '.') . ' km (faltan ' . number_format($restantes, 0, ',', '.') . ' km)';
                $extra['km_restantes'] = $restantes;
            }
        }
        if ($estado !== null) {
            $nuevo($v, $m['nombre'], (int)$m['id_tipo_mantenimiento'], $estado, implode(' · ', $motivos), $extra);
        }
    }

    // Programados que ya deberían haber empezado
    $sql = "SELECT m.id_mantenimiento, m.id_vehiculo, m.id_tipo_mantenimiento, m.fecha_inicio, COALESCE(t.nombre, m.descripcion) AS concepto
              FROM mantenimientos m
         LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
             WHERE m.estado = 'programado' AND m.fecha_inicio < CURDATE() AND m.id_vehiculo IN ($ids)";
    foreach ($conex->query($sql)->fetch_all(MYSQLI_ASSOC) as $m) {
        $vto = estadoVencimiento($m['fecha_inicio']);
        $nuevo($vehiculos[(int)$m['id_vehiculo']], $m['concepto'], null, 'vencido',
            'Programado para el ' . formatearFechaDmy($m['fecha_inicio']) . ' y sin empezar',
            ['id_mantenimiento' => (int)$m['id_mantenimiento'], 'id_tipo_mantenimiento' => $m['id_tipo_mantenimiento'] !== null ? (int)$m['id_tipo_mantenimiento'] : null,
             'fecha' => $m['fecha_inicio'], 'dias' => $vto['dias']]);
    }

    // Lo más urgente primero: sin programar antes que programados, vencidos antes que próximos
    usort($avisos, function ($a, $b) {
        return [$a['programado'], $a['estado'] !== 'vencido', $a['dias'] ?? PHP_INT_MAX, $a['km_restantes'] ?? PHP_INT_MAX, $a['matricula']]
            <=> [$b['programado'], $b['estado'] !== 'vencido', $b['dias'] ?? PHP_INT_MAX, $b['km_restantes'] ?? PHP_INT_MAX, $b['matricula']];
    });
    return $avisos;
}

/** Avisos que todavía no tienen un mantenimiento programado (contador del menú). */
function contarVencimientosPendientes(mysqli $conex): int
{
    return count(array_filter(vencimientosFlota($conex), fn($a) => !$a['programado']));
}

/**
 * Lee y valida el formulario de tipo de mantenimiento (crear_tipo_mantenimiento.php
 * y editar_tipo_mantenimiento.php). Devuelve [campos, null] o [[], mensaje de error].
 */
function tipoMantenimientoLeerFormulario(mysqli $conex, array $entrada, int $excluirId = 0): array
{
    $c = [
        'nombre' => mb_substr(trim((string)($entrada['nombre'] ?? '')), 0, 100, 'UTF-8'),
        'descripcion' => mb_substr(trim((string)($entrada['descripcion'] ?? '')), 0, 255, 'UTF-8'),
        'intervalo_km' => enteroONull($entrada['intervalo_km'] ?? ''),
        'intervalo_meses' => enteroONull($entrada['intervalo_meses'] ?? ''),
        'es_itv' => !empty($entrada['es_itv']) ? 1 : 0,
    ];
    if ($c['nombre'] === '') {
        return [[], 'El nombre es obligatorio.'];
    }
    if ($c['intervalo_km'] === false || $c['intervalo_km'] === 0 || ($c['intervalo_km'] !== null && $c['intervalo_km'] > 1000000)) {
        return [[], 'El intervalo en km debe ser un número entero mayor que cero.'];
    }
    if ($c['intervalo_meses'] === false || $c['intervalo_meses'] === 0 || ($c['intervalo_meses'] !== null && $c['intervalo_meses'] > 120)) {
        return [[], 'El intervalo en meses debe estar entre 1 y 120.'];
    }
    $stmt = $conex->prepare("SELECT 1 FROM tipos_mantenimiento WHERE nombre = ? AND id_tipo_mantenimiento <> ?");
    $stmt->bind_param('si', $c['nombre'], $excluirId);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        return [[], 'Ya existe un tipo de mantenimiento con ese nombre.'];
    }
    return [$c, null];
}

/**
 * Lee y valida el formulario de mantenimiento para guardarlo (crear_mantenimiento.php
 * y editar_mantenimiento.php): datos, vehículo, tipo y taller, y completa el próximo.
 * Devuelve [campos, null] o [[], mensaje de error].
 */
function mantenimientoPrepararGuardado(mysqli $conex, array $entrada): array
{
    [$c, $error] = mantenimientoLeerFormulario($entrada);
    if ($error !== null) {
        return [[], $error];
    }
    $stmt = $conex->prepare("SELECT estado FROM vehiculos WHERE id_vehiculo = ?");
    $stmt->bind_param('i', $c['id_vehiculo']);
    $stmt->execute();
    $vehiculo = $stmt->get_result()->fetch_assoc();
    if (!$vehiculo) {
        return [[], 'El vehículo no existe.'];
    }
    if ($vehiculo['estado'] === 'baja' && $c['estado'] !== 'realizado') {
        return [[], 'El vehículo está dado de baja: solo se pueden registrar mantenimientos ya realizados.'];
    }
    $tipo = tipoMantenimiento($conex, $c['id_tipo_mantenimiento']);
    if ($c['id_tipo_mantenimiento'] !== null && $tipo === null) {
        return [[], 'El tipo de mantenimiento no existe.'];
    }
    if ($c['id_proveedor'] !== null) {
        $stmt = $conex->prepare("SELECT 1 FROM proveedores WHERE id = ?");
        $stmt->bind_param('i', $c['id_proveedor']);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_row()) {
            return [[], 'El taller elegido no existe.'];
        }
    }
    return [mantenimientoCompletarProximo($c, $tipo), null];
}

/** Columnas de `mantenimientos` que se guardan desde el formulario. */
const COLUMNAS_FORMULARIO_MANTENIMIENTO = ['id_vehiculo', 'id_tipo_mantenimiento', 'estado', 'fecha_inicio', 'fecha_fin', 'km',
    'descripcion', 'coste', 'id_proveedor', 'proxima_fecha', 'proximo_km', 'obs'];
