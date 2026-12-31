<?php
/**
 * Presupuestos de alquiler: estados, numeración, lectura y validación del
 * formulario (cabecera y líneas), importes, y aceptación (crea la reserva).
 * Lo usan presupuestos/ y reservas/ (aviso del presupuesto de origen).
 */
require_once __DIR__ . '/reservas.php';

/** Estados => [texto, clase del badge]. "caducado" no se guarda: es un pendiente con la validez pasada. */
const ESTADOS_PRESUPUESTO_ALQUILER = [
    'pendiente' => ['Pendiente', 'bg-warning text-dark'],
    'aceptado' => ['Aceptado', 'bg-success'],
    'rechazado' => ['Rechazado', 'bg-secondary'],
    'caducado' => ['Caducado', 'bg-danger'],
];

/** Tipos de línea => texto. */
const TIPOS_LINEA_PRESUPUESTO = [
    'alquiler' => 'Alquiler',
    'extra' => 'Extra',
    'libre' => 'Otro concepto',
];

/** Días de validez de un presupuesto nuevo. */
const DIAS_VALIDEZ_PRESUPUESTO = 15;

/** IVA de las líneas nuevas (el general). */
const IVA_PRESUPUESTO_DEFECTO = 21.0;

/** Líneas como máximo en un presupuesto. */
const LINEAS_MAXIMAS_PRESUPUESTO = 100;

/** 2027, 1 -> "P2027-0001" */
function numeroPresupuestoAlquiler(int $ejercicio, int $numero): string
{
    return sprintf('P%d-%04d', $ejercicio, $numero);
}

/** Estado que se muestra: un pendiente con la validez pasada sale como caducado. */
function estadoVisiblePresupuesto(string $estado, ?string $fechaValidez): string
{
    if ($estado === 'pendiente' && $fechaValidez !== null && $fechaValidez !== '' && $fechaValidez < date('Y-m-d')) {
        return 'caducado';
    }
    return $estado;
}

/** Valores de IVA que se pueden elegir (tabla tipos_iva). */
function tiposIvaPresupuesto(mysqli $conex): array
{
    $valores = array_map('floatval', array_column($conex->query("SELECT valor FROM tipos_iva ORDER BY valor DESC")->fetch_all(MYSQLI_NUM), 0));
    return $valores ?: [IVA_PRESUPUESTO_DEFECTO];
}

/**
 * Importes de una línea: base = precio × unidades (× días si por_dia), con el descuento;
 * cuota = base × IVA. Devuelve la línea con base, cuota y total.
 */
function calcularLineaPresupuesto(array $l, int $dias): array
{
    $bruto = (float)$l['precio'] * (float)$l['unidades'] * ((int)$l['por_dia'] ? $dias : 1);
    $l['base'] = round($bruto * (1 - (float)$l['descuento'] / 100), 2);
    $l['cuota'] = round($l['base'] * (float)$l['tipo_iva'] / 100, 2);
    $l['total'] = round($l['base'] + $l['cuota'], 2);
    return $l;
}

/** Precio por unidad ya con el descuento de la línea (el que pasa a la reserva). */
function precioConDescuentoPresupuesto(array $l): float
{
    return round((float)$l['precio'] * (1 - (float)$l['descuento'] / 100), 2);
}

/**
 * Tarifa de partida de un presupuesto: la del vehículo, si se ha elegido, o la del tipo.
 * Devuelve [precio_dia, fianza, km_dia_incluidos, precio_km_extra, precio_litro_combustible, deposito_litros] o null.
 */
function tarifaPresupuesto(mysqli $conex, ?int $idTipo, ?int $idVehiculo): ?array
{
    if ($idVehiculo) {
        $v = vehiculoParaReserva($conex, $idVehiculo);
        return $v ? array_intersect_key($v, array_flip(array_merge(['precio_dia', 'fianza'], COLUMNAS_CONDICIONES_ALQUILER))) : null;
    }
    if ($idTipo) {
        $stmt = $conex->prepare(
            "SELECT precio_dia_base AS precio_dia, fianza_base AS fianza, km_dia_incluidos, precio_km_extra,
                    precio_litro_combustible, deposito_litros
               FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?"
        );
        $stmt->bind_param('i', $idTipo);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }
    return null;
}

/**
 * Cabecera del formulario => [columna => valor] de `presupuestos_alquiler`.
 *
 * @return array{0: array<string, mixed>, 1: ?string} [campos, error]
 */
function presupuestoLeerFormulario(mysqli $conex, array $entrada): array
{
    $c = [
        'fecha' => fechaYmdONull($entrada['fecha'] ?? ''),
        'fecha_validez' => fechaYmdONull($entrada['fecha_validez'] ?? ''),
        // Sin cliente: a quién se hace (contacto_*); se vincula a un cliente después.
        'codigo_cliente' => (int)($entrada['codigo_cliente'] ?? 0) ?: null,
        'contacto_nombre' => mb_substr(trim((string)($entrada['contacto_nombre'] ?? '')), 0, 150, 'UTF-8'),
        'contacto_telefono' => mb_substr(trim((string)($entrada['contacto_telefono'] ?? '')), 0, 30, 'UTF-8'),
        'contacto_email' => mb_substr(trim((string)($entrada['contacto_email'] ?? '')), 0, 150, 'UTF-8'),
        'id_tipo_vehiculo' => (int)($entrada['id_tipo_vehiculo'] ?? 0) ?: null,
        'id_vehiculo' => (int)($entrada['id_vehiculo'] ?? 0) ?: null,
        'fecha_recogida' => fechaHoraONull($entrada['fecha_recogida'] ?? ''),
        'fecha_devolucion' => fechaHoraONull($entrada['fecha_devolucion'] ?? ''),
        'lugar_recogida' => mb_substr(trim((string)($entrada['lugar_recogida'] ?? '')), 0, 150, 'UTF-8'),
        'lugar_devolucion' => mb_substr(trim((string)($entrada['lugar_devolucion'] ?? '')), 0, 150, 'UTF-8'),
        'observaciones' => trim((string)($entrada['observaciones'] ?? '')),
        'observaciones_internas' => trim((string)($entrada['observaciones_internas'] ?? '')),
    ];
    if ($c['fecha'] === null) {
        return [[], 'Indique la fecha del presupuesto.'];
    }
    if ($c['fecha_validez'] !== null && $c['fecha_validez'] < $c['fecha']) {
        return [[], 'La fecha de validez no puede ser anterior a la del presupuesto.'];
    }
    if ($c['codigo_cliente'] === null) {
        if ($c['contacto_nombre'] === '') {
            return [[], 'Elija el cliente o, si todavía no lo es, escriba a nombre de quién es el presupuesto.'];
        }
        if ($c['contacto_email'] === '') {
            return [[], 'Sin cliente, el email de contacto es obligatorio: es adonde se envía el presupuesto.'];
        }
    } else {
        $stmt = $conex->prepare("SELECT 1 FROM clientes WHERE codigo_cliente = ?");
        $stmt->bind_param('i', $c['codigo_cliente']);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_row()) {
            return [[], 'El cliente no existe.'];
        }
    }
    if ($c['contacto_email'] !== '' && !filter_var($c['contacto_email'], FILTER_VALIDATE_EMAIL)) {
        return [[], 'El email de contacto no es válido.'];
    }
    if ($c['id_tipo_vehiculo'] === null && $c['id_vehiculo'] === null) {
        return [[], 'Elija el tipo de vehículo (o un vehículo concreto).'];
    }
    if ($c['id_vehiculo'] !== null) {
        $stmt = $conex->prepare("SELECT id_tipo_vehiculo, estado FROM vehiculos WHERE id_vehiculo = ?");
        $stmt->bind_param('i', $c['id_vehiculo']);
        $stmt->execute();
        $v = $stmt->get_result()->fetch_assoc();
        if (!$v) {
            return [[], 'El vehículo no existe.'];
        }
        if ($v['estado'] === 'baja') {
            return [[], 'El vehículo está dado de baja.'];
        }
        // Con un vehículo concreto, el tipo es el suyo.
        $c['id_tipo_vehiculo'] = $v['id_tipo_vehiculo'] !== null ? (int)$v['id_tipo_vehiculo'] : $c['id_tipo_vehiculo'];
    }
    if ($c['id_tipo_vehiculo'] !== null && !tipoVehiculoExiste($conex, $c['id_tipo_vehiculo'])) {
        return [[], 'El tipo de vehículo no existe.'];
    }
    if ($c['fecha_recogida'] === null || $c['fecha_devolucion'] === null) {
        return [[], 'Indique la fecha y la hora de recogida y de devolución.'];
    }
    $error = reservaValidarFechas($c['fecha_recogida'], $c['fecha_devolucion']);
    if ($error !== null) {
        return [[], $error];
    }
    $c['dias'] = diasAlquiler($c['fecha_recogida'], $c['fecha_devolucion']);

    $c['fianza'] = numeroDecimalONull($entrada['fianza'] ?? '');
    if (trim((string)($entrada['fianza'] ?? '')) !== '' && ($c['fianza'] === null || $c['fianza'] < 0)) {
        return [[], 'La fianza no es un importe válido.'];
    }
    $c['fianza'] = round($c['fianza'] ?? 0.0, 2);
    [$condiciones, $error] = condicionesAlquilerLeer($entrada);
    if ($error !== null) {
        return [[], $error];
    }
    $condiciones += ['km_dia_incluidos' => null, 'precio_km_extra' => 0.0, 'precio_litro_combustible' => 0.0, 'deposito_litros' => null];
    return [$c + $condiciones, null];
}

/**
 * Líneas del formulario: lineas[n][tipo, id_extra, descripcion, comentario, por_dia, unidades,
 * precio, descuento, tipo_iva], en el orden en que vienen. Debe haber una (y solo una) de alquiler;
 * los extras salen del catálogo (por día o por reserva según el extra) y no se repiten.
 * $extrasPermitidos: extras que el presupuesto ya tenía (se admiten aunque ya no se ofrezcan).
 *
 * @return array{0: array<int, array>, 1: ?string} [líneas con sus importes, error]
 */
function presupuestoLeerLineas(mysqli $conex, array $entrada, int $dias, array $extrasPermitidos = []): array
{
    $filas = array_values((array)($entrada['lineas'] ?? []));
    if (count($filas) > LINEAS_MAXIMAS_PRESUPUESTO) {
        return [[], 'Un presupuesto no puede tener más de ' . LINEAS_MAXIMAS_PRESUPUESTO . ' líneas.'];
    }
    $ivas = tiposIvaPresupuesto($conex);
    $catalogo = array_column($conex->query("SELECT id_extra, nombre, modo, activo FROM extras_alquiler")->fetch_all(MYSQLI_ASSOC), null, 'id_extra');
    $lineas = [];
    $hayAlquiler = false;
    $extrasUsados = [];
    foreach ($filas as $n => $f) {
        $num = $n + 1;
        $tipo = (string)($f['tipo'] ?? 'libre');
        if (!array_key_exists($tipo, TIPOS_LINEA_PRESUPUESTO)) {
            return [[], "Línea $num: tipo no válido."];
        }
        $l = [
            'tipo' => $tipo, 'id_extra' => null,
            'descripcion' => mb_substr(trim((string)($f['descripcion'] ?? '')), 0, 255, 'UTF-8'),
            'comentario' => mb_substr(trim((string)($f['comentario'] ?? '')), 0, 255, 'UTF-8'),
            'por_dia' => !empty($f['por_dia']) ? 1 : 0,
            'unidades' => numeroDecimalONull($f['unidades'] ?? '1'),
            'precio' => numeroDecimalONull($f['precio'] ?? '0'),
            'descuento' => numeroDecimalONull($f['descuento'] ?? '0') ?? 0.0,
            'tipo_iva' => numeroDecimalONull($f['tipo_iva'] ?? '') ?? IVA_PRESUPUESTO_DEFECTO,
        ];
        if ($tipo === 'alquiler') {
            if ($hayAlquiler) {
                return [[], 'Solo puede haber una línea de alquiler.'];
            }
            $hayAlquiler = true;
            $l['por_dia'] = 1;      // precio por día × días
            $l['unidades'] = 1.0;   // un presupuesto es para un vehículo
        } elseif ($tipo === 'extra') {
            $idExtra = (int)($f['id_extra'] ?? 0);
            $extra = $catalogo[$idExtra] ?? null;
            if (!$extra) {
                return [[], "Línea $num: el extra ya no existe."];
            }
            if (!(int)$extra['activo'] && !in_array($idExtra, $extrasPermitidos, true)) {
                return [[], 'El extra «' . $extra['nombre'] . '» ya no se ofrece.'];
            }
            if (isset($extrasUsados[$idExtra])) {
                return [[], 'El extra «' . $extra['nombre'] . '» está repetido: cambie sus unidades en una sola línea.'];
            }
            $extrasUsados[$idExtra] = true;
            $l['id_extra'] = $idExtra;
            $l['por_dia'] = $extra['modo'] === 'dia' ? 1 : 0;
            if ($l['descripcion'] === '') {
                $l['descripcion'] = $extra['nombre'];
            }
            // En la reserva, la cantidad de un extra es un número entero de unidades.
            if ($l['unidades'] === null || $l['unidades'] != floor($l['unidades']) || $l['unidades'] < 1 || $l['unidades'] > CANTIDAD_MAXIMA_EXTRA) {
                return [[], "Línea $num ({$l['descripcion']}): las unidades de un extra deben ser un número entero entre 1 y " . CANTIDAD_MAXIMA_EXTRA . '.'];
            }
        }
        if ($l['descripcion'] === '') {
            return [[], "Línea $num: escriba la descripción."];
        }
        if ($l['unidades'] === null || $l['unidades'] <= 0 || $l['unidades'] > 9999) {
            return [[], "Línea $num ({$l['descripcion']}): las unidades no son válidas."];
        }
        if ($l['precio'] === null || $l['precio'] < 0) {
            return [[], "Línea $num ({$l['descripcion']}): el precio no es válido."];
        }
        if ($l['descuento'] < 0 || $l['descuento'] > 100) {
            return [[], "Línea $num ({$l['descripcion']}): el descuento debe estar entre 0 y 100 %."];
        }
        if (!in_array((float)$l['tipo_iva'], $ivas, true)) {
            return [[], "Línea $num ({$l['descripcion']}): tipo de IVA no válido."];
        }
        $l['unidades'] = round($l['unidades'], 2);
        $l['precio'] = round($l['precio'], 2);
        $l['descuento'] = round($l['descuento'], 2);
        $lineas[] = calcularLineaPresupuesto($l, $dias);
    }
    if (!$hayAlquiler) {
        return [[], 'Falta la línea del alquiler.'];
    }
    return [$lineas, null];
}

/** Guarda las líneas (sustituye las que hubiera) y los totales de la cabecera. */
function presupuestoGuardarLineas(mysqli $conex, int $idPresupuesto, array $lineas): void
{
    $stmt = $conex->prepare("DELETE FROM presupuestos_alquiler_lineas WHERE id_presupuesto = ?");
    $stmt->bind_param('i', $idPresupuesto);
    $stmt->execute();
    $stmt = $conex->prepare(
        "INSERT INTO presupuestos_alquiler_lineas
            (id_presupuesto, orden, tipo, id_extra, descripcion, comentario, por_dia, unidades, precio, descuento, tipo_iva, base, cuota, total)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    foreach (array_values($lineas) as $n => $l) {
        $orden = $n + 1;
        $stmt->bind_param('iisissiddddddd', $idPresupuesto, $orden, $l['tipo'], $l['id_extra'], $l['descripcion'], $l['comentario'],
            $l['por_dia'], $l['unidades'], $l['precio'], $l['descuento'], $l['tipo_iva'], $l['base'], $l['cuota'], $l['total']);
        $stmt->execute();
    }
    $stmt = $conex->prepare(
        "UPDATE presupuestos_alquiler p
            JOIN (SELECT COALESCE(SUM(base), 0) AS base, COALESCE(SUM(cuota), 0) AS cuota FROM presupuestos_alquiler_lineas WHERE id_presupuesto = ?) t
            SET p.base = t.base, p.cuota_iva = t.cuota, p.total = t.base + t.cuota
          WHERE p.id_presupuesto = ?"
    );
    $stmt->bind_param('ii', $idPresupuesto, $idPresupuesto);
    $stmt->execute();
}

/** Siguiente número del ejercicio (bloquea la numeración hasta el final de la transacción). */
function presupuestoSiguienteNumero(mysqli $conex, int $ejercicio): int
{
    $stmt = $conex->prepare("SELECT COALESCE(MAX(numero), 0) + 1 FROM presupuestos_alquiler WHERE ejercicio = ? FOR UPDATE");
    $stmt->bind_param('i', $ejercicio);
    $stmt->execute();
    return (int)$stmt->get_result()->fetch_row()[0];
}

/** Presupuesto con cliente, tipo, vehículo y reserva (o null). */
function presupuestoLeer(mysqli $conex, int $idPresupuesto): ?array
{
    $stmt = $conex->prepare(
        "SELECT p.*, COALESCE(TRIM(CONCAT(c.nombre, ' ', c.apellidos)), p.contacto_nombre) AS cliente,
                c.cif AS cliente_cif, c.direccion AS cliente_direccion,
                c.cp AS cliente_cp, c.poblacion AS cliente_poblacion, c.provincia AS cliente_provincia,
                IF(c.codigo_cliente IS NULL, p.contacto_email, c.email) AS cliente_email,
                IF(c.codigo_cliente IS NULL, p.contacto_telefono, COALESCE(NULLIF(c.movil, ''), c.telefono)) AS cliente_telefono,
                t.nombre AS tipo_vehiculo, v.matricula, CONCAT(v.marca, ' ', v.modelo) AS vehiculo, r.estado AS estado_reserva
           FROM presupuestos_alquiler p
      LEFT JOIN clientes c ON c.codigo_cliente = p.codigo_cliente
      LEFT JOIN tipos_vehiculo t ON t.id_tipo_vehiculo = p.id_tipo_vehiculo
      LEFT JOIN vehiculos v ON v.id_vehiculo = p.id_vehiculo
      LEFT JOIN reservas r ON r.id_reserva = p.id_reserva
          WHERE p.id_presupuesto = ?"
    );
    $stmt->bind_param('i', $idPresupuesto);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if ($p) {
        $p['numero_completo'] = numeroPresupuestoAlquiler((int)$p['ejercicio'], (int)$p['numero']);
        $p['estado_visible'] = estadoVisiblePresupuesto($p['estado'], $p['fecha_validez']);
    }
    return $p ?: null;
}

/** Líneas de un presupuesto, en orden. */
function presupuestoLineas(mysqli $conex, int $idPresupuesto): array
{
    $stmt = $conex->prepare("SELECT * FROM presupuestos_alquiler_lineas WHERE id_presupuesto = ? ORDER BY orden, id_linea");
    $stmt->bind_param('i', $idPresupuesto);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Bases e IVA agrupados por tipo de IVA: [[tipo_iva, base, cuota, total], ...] */
function presupuestoTotalesPorIva(array $lineas): array
{
    $grupos = [];
    foreach ($lineas as $l) {
        $clave = number_format((float)$l['tipo_iva'], 2, '.', '');
        $grupos[$clave] = $grupos[$clave] ?? ['tipo_iva' => (float)$l['tipo_iva'], 'base' => 0.0, 'cuota' => 0.0];
        $grupos[$clave]['base'] += (float)$l['base'];
        $grupos[$clave]['cuota'] += (float)$l['cuota'];
    }
    krsort($grupos, SORT_NUMERIC);
    return array_map(fn($g) => $g + ['total' => round($g['base'] + $g['cuota'], 2)], array_values($grupos));
}

/**
 * Vehículos (no dados de baja) del tipo, libres entre dos fechas: [{id, text, km_actuales}].
 * Sin tipo, todos los vehículos.
 */
function vehiculosLibresPresupuesto(mysqli $conex, ?int $idTipo, string $recogida, string $devolucion): array
{
    $stmt = $conex->prepare(
        "SELECT v.id_vehiculo AS id, CONCAT(v.matricula, ' · ', v.marca, ' ', v.modelo) AS text, v.km_actuales
           FROM vehiculos v
          WHERE v.estado <> 'baja' AND (? = 0 OR v.id_tipo_vehiculo = ?)
       ORDER BY v.matricula"
    );
    $tipo = (int)$idTipo;
    $stmt->bind_param('ii', $tipo, $tipo);
    $stmt->execute();
    $libres = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $v) {
        if (!reservaConflictos($conex, (int)$v['id'], $recogida, $devolucion)) {
            $libres[] = $v;
        }
    }
    return $libres;
}

/**
 * Acepta un presupuesto pendiente y crea su reserva (confirmada), en la transacción abierta:
 *   - vehículo: $idVehiculo (o el del presupuesto); debe ser del tipo presupuestado y estar libre;
 *   - alquiler: precio por día con el descuento de su línea, y su importe como total;
 *   - extras: con su precio con descuento y sus unidades;
 *   - líneas libres: como otros cargos de la reserva (origen presupuesto);
 *   - fianza, lugares, observaciones y condiciones de km y combustible del presupuesto.
 * El IVA de las líneas no pasa a la reserva (se factura en la Fase 5c).
 *
 * @return array{0: bool, 1: string, 2: ?int} [ok, mensaje, id de la reserva]
 */
function presupuestoAceptar(mysqli $conex, int $idPresupuesto, ?int $idVehiculo, int $idUsuario): array
{
    $stmt = $conex->prepare("SELECT * FROM presupuestos_alquiler WHERE id_presupuesto = ? FOR UPDATE");
    $stmt->bind_param('i', $idPresupuesto);
    $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc();
    if (!$p) {
        return [false, 'El presupuesto no existe.', null];
    }
    if ($p['estado'] !== 'pendiente') {
        return [false, 'Solo se pueden aceptar presupuestos pendientes.', null];
    }
    if ($p['codigo_cliente'] === null) {
        return [false, 'El presupuesto no tiene cliente: vincúlelo a un cliente (o cree uno nuevo) y guárdelo antes de aceptarlo.', null];
    }
    $idVehiculo = $idVehiculo ?: ($p['id_vehiculo'] !== null ? (int)$p['id_vehiculo'] : null);
    if (!$idVehiculo) {
        return [false, 'Elija el vehículo de la reserva.', null];
    }
    $stmt = $conex->prepare("SELECT id_tipo_vehiculo FROM vehiculos WHERE id_vehiculo = ?");
    $stmt->bind_param('i', $idVehiculo);
    $stmt->execute();
    $tipoVehiculo = $stmt->get_result()->fetch_row();
    if (!$tipoVehiculo) {
        return [false, 'El vehículo no existe.', null];
    }
    if ($p['id_tipo_vehiculo'] !== null && (int)$tipoVehiculo[0] !== (int)$p['id_tipo_vehiculo']) {
        return [false, 'El vehículo no es del tipo presupuestado. Cambie el tipo en el presupuesto o elija otro vehículo.', null];
    }

    $lineas = presupuestoLineas($conex, $idPresupuesto);
    $alquiler = null;
    foreach ($lineas as $l) {
        if ($l['tipo'] === 'alquiler') {
            $alquiler = $l;
        }
    }
    if (!$alquiler) {
        return [false, 'El presupuesto no tiene línea de alquiler.', null];
    }

    $c = [
        'id_vehiculo' => $idVehiculo, 'codigo_cliente' => (int)$p['codigo_cliente'], 'id_conductor' => null,
        'fecha_recogida' => $p['fecha_recogida'], 'fecha_devolucion' => $p['fecha_devolucion'],
        'lugar_recogida' => $p['lugar_recogida'], 'lugar_devolucion' => $p['lugar_devolucion'],
        'obs' => trim('Presupuesto ' . numeroPresupuestoAlquiler((int)$p['ejercicio'], (int)$p['numero']) . ".\n" . (string)$p['observaciones']),
        'precio_dia' => precioConDescuentoPresupuesto($alquiler), 'total' => (float)$alquiler['base'], 'fianza' => (float)$p['fianza'],
    ];
    foreach (COLUMNAS_CONDICIONES_ALQUILER as $col) {
        $c[$col] = $p[$col];
    }
    // Cliente con reservas bloqueadas, vehículo dado de baja u ocupado en esas fechas: no se acepta.
    [$c, $error] = reservaComprobarGuardado($conex, $c, 'confirmada', true, true);
    if ($error !== null) {
        return [false, $error, null];
    }

    $columnas = COLUMNAS_FORMULARIO_RESERVA;
    $valores = array_map(fn($col) => $c[$col], $columnas);
    array_push($columnas, 'estado', 'id_usuario_creador');
    array_push($valores, 'confirmada', $idUsuario);
    $stmt = $conex->prepare("INSERT INTO reservas (`" . implode('`, `', $columnas) . "`) VALUES (" . rtrim(str_repeat('?, ', count($columnas)), ', ') . ")");
    bindTodoTexto($stmt, $valores);
    $stmt->execute();
    $idReserva = (int)$conex->insert_id;

    $extras = [];
    foreach ($lineas as $l) {
        if ($l['tipo'] === 'extra') {
            $extras[(int)$l['id_extra']] = [
                'id_extra' => (int)$l['id_extra'], 'nombre' => $l['descripcion'], 'modo' => (int)$l['por_dia'] ? 'dia' : 'reserva',
                'precio' => precioConDescuentoPresupuesto($l), 'cantidad' => (int)$l['unidades'],
            ];
        } elseif ($l['tipo'] === 'libre') {
            $cantidad = (float)$l['unidades'] * ((int)$l['por_dia'] ? (int)$p['dias'] : 1);
            $concepto = $l['descripcion'] . ($l['comentario'] !== '' ? ' (' . $l['comentario'] . ')' : '');
            reservaAnadirCargo($conex, $idReserva, $concepto, $cantidad, precioConDescuentoPresupuesto($l), 'presupuesto', (float)$l['base']);
        }
    }
    reservaGuardarExtras($conex, $idReserva, $extras, $c['dias']);
    reservaRecalcularCargos($conex, $idReserva);

    $stmt = $conex->prepare("UPDATE presupuestos_alquiler SET estado = 'aceptado', id_reserva = ?, id_vehiculo = ?, fecha_aceptacion = NOW() WHERE id_presupuesto = ?");
    $stmt->bind_param('iii', $idReserva, $idVehiculo, $idPresupuesto);
    $stmt->execute();
    return [true, 'Presupuesto aceptado: se ha creado la reserva nº ' . $idReserva . ' (confirmada).', $idReserva];
}
