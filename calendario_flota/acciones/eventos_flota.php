<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/mantenimientos.php";
require_once __DIR__ . "/../../includes/reservas.php";
requerirAlgunPermiso(['ver_submenu_flota_calendario-de-flota', 'ver_submenu_flota_mantenimientos', 'ver_submenu_flota_vehiculos']);

header('Content-Type: application/json; charset=utf-8');

// Eventos del calendario de la flota para FullCalendar, entre ?start= y ?end= (end no incluido).
// ?id_vehiculo=N o ?vehiculos=1,2,3: solo esos vehículos (sin el parámetro, todos). ?tipos=mantenimientos,vencimientos,revisiones,reservas: qué mostrar.
//   mantenimientos  programados y en curso (de fecha_inicio a fecha_fin)
//   vencimientos    fecha de la ITV y del seguro de cada vehículo
//   revisiones      próxima fecha del último mantenimiento periódico realizado de cada tipo (si no está ya programado)
//   reservas        entregas y devoluciones (las reales si ya las hubo)
const COLORES_FLOTA = [
    'programado' => '#0dcaf0', 'en_curso' => '#fd7e14',
    'vencido' => '#dc3545', 'proximo' => '#ffc107', 'vigente' => '#20c997',
    'revision' => '#6f42c1', 'entrega' => '#198754', 'devolucion' => '#0d6efd',
];

$desde = fechaYmdONull(substr((string)($_GET['start'] ?? ''), 0, 10)) ?? date('Y-m-01');
$hasta = fechaYmdONull(substr((string)($_GET['end'] ?? ''), 0, 10)) ?? date('Y-m-t');
$idVehiculo = (int)($_GET['id_vehiculo'] ?? 0);
$tipos = array_flip(explode(',', (string)($_GET['tipos'] ?? 'mantenimientos,vencimientos,revisiones,reservas')));
$verReservas = comprobarPermiso('ver_reservas') || comprobarPermiso('ver_submenu_reservas_cronograma');

$idsVehiculos = isset($_GET['vehiculos'])
    ? array_values(array_unique(array_map('intval', array_filter(explode(',', (string)$_GET['vehiculos']), 'is_numeric'))))
    : ($idVehiculo > 0 ? [$idVehiculo] : null);
if ($idsVehiculos === []) {
    echo json_encode([]); // ningún vehículo marcado
    exit;
}
// Enteros ya validados: van directamente en la consulta.
$filtroVehiculo = $idsVehiculos !== null ? ' AND v.id_vehiculo IN (' . implode(',', $idsVehiculos) . ')' : '';
$eventos = [];
$nombreVehiculo = fn(array $f) => $f['matricula'] . ' · ' . trim($f['marca'] . ' ' . $f['modelo']);
$diaSiguiente = fn(string $fecha) => date('Y-m-d', strtotime("$fecha +1 day"));

// Mantenimientos programados y en curso
if (isset($tipos['mantenimientos'])) {
    $stmt = $conex->prepare(
        "SELECT m.id_mantenimiento, m.id_vehiculo, m.estado, m.fecha_inicio, m.fecha_fin, m.descripcion,
                t.nombre AS tipo, v.matricula, v.marca, v.modelo
           FROM mantenimientos m
           JOIN vehiculos v ON v.id_vehiculo = m.id_vehiculo
      LEFT JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento
          WHERE m.estado IN ('programado', 'en_curso') AND m.fecha_inicio < ? AND COALESCE(m.fecha_fin, m.fecha_inicio) >= ? $filtroVehiculo
       ORDER BY m.fecha_inicio"
    );
    $stmt->bind_param('ss', $hasta, $desde);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $m) {
        $fin = $m['fecha_fin'] && $m['fecha_fin'] >= $m['fecha_inicio'] ? $m['fecha_fin'] : $m['fecha_inicio'];
        $que = $m['tipo'] ?: ($m['descripcion'] ?: 'Mantenimiento');
        $eventos[] = [
            'id' => 'mant-' . $m['id_mantenimiento'],
            'title' => "🔧 {$m['matricula']} · $que",
            'start' => $m['fecha_inicio'], 'end' => $diaSiguiente($fin), 'allDay' => true,
            'color' => COLORES_FLOTA[$m['estado']], 'textColor' => '#000',
            'extendedProps' => [
                'clase' => 'mantenimiento', 'id_mantenimiento' => (int)$m['id_mantenimiento'], 'id_vehiculo' => (int)$m['id_vehiculo'],
                'detalle' => $nombreVehiculo($m) . "\n" . ESTADOS_MANTENIMIENTO[$m['estado']][0] . ($m['descripcion'] ? "\n" . $m['descripcion'] : ''),
            ],
        ];
    }
}

// ITV y seguro
if (isset($tipos['vencimientos'])) {
    $tipoItv = $conex->query("SELECT id_tipo_mantenimiento FROM tipos_mantenimiento WHERE es_itv = 1 ORDER BY id_tipo_mantenimiento LIMIT 1")->fetch_row();
    $stmt = $conex->prepare(
        "SELECT v.id_vehiculo, v.matricula, v.marca, v.modelo, v.fecha_itv, v.fecha_vto_seguro, v.aseguradora
           FROM vehiculos v
          WHERE v.estado <> 'baja' AND ((v.fecha_itv >= ? AND v.fecha_itv < ?) OR (v.fecha_vto_seguro >= ? AND v.fecha_vto_seguro < ?)) $filtroVehiculo"
    );
    $stmt->bind_param('ssss', $desde, $hasta, $desde, $hasta);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $v) {
        foreach (['fecha_itv' => ['ITV', $tipoItv ? (int)$tipoItv[0] : null, '🛠'], 'fecha_vto_seguro' => ['Seguro', null, '🛡']] as $campo => [$concepto, $idTipo, $icono]) {
            if (!$v[$campo] || $v[$campo] < $desde || $v[$campo] >= $hasta) {
                continue;
            }
            $vto = estadoVencimiento($v[$campo]);
            $eventos[] = [
                'id' => "vto-$campo-{$v['id_vehiculo']}",
                'title' => "$icono $concepto {$v['matricula']}",
                'start' => $v[$campo], 'allDay' => true,
                'color' => COLORES_FLOTA[$vto['estado']] ?? COLORES_FLOTA['vigente'], 'textColor' => $vto['estado'] === 'proximo' ? '#000' : '#fff',
                'extendedProps' => [
                    'clase' => 'vencimiento', 'id_vehiculo' => (int)$v['id_vehiculo'], 'id_tipo_mantenimiento' => $idTipo, 'concepto' => $concepto,
                    'detalle' => $nombreVehiculo($v) . "\n" . ($vto['estado'] === 'vencido' ? "$concepto vencido" : "Vence el $concepto")
                        . ($campo === 'fecha_vto_seguro' && $v['aseguradora'] ? " ({$v['aseguradora']})" : ''),
                ],
            ];
        }
    }
}

// Revisiones periódicas: la próxima fecha del último realizado de cada tipo (no ITV), si no hay ya uno pendiente de ese tipo.
if (isset($tipos['revisiones'])) {
    $resultado = $conex->query(
        "SELECT m.id_vehiculo, m.id_tipo_mantenimiento, m.proxima_fecha, t.nombre AS tipo, v.matricula, v.marca, v.modelo
           FROM mantenimientos m
           JOIN tipos_mantenimiento t ON t.id_tipo_mantenimiento = m.id_tipo_mantenimiento AND t.es_itv = 0
           JOIN vehiculos v ON v.id_vehiculo = m.id_vehiculo AND v.estado <> 'baja'
          WHERE m.estado = 'realizado' $filtroVehiculo
            AND NOT EXISTS (SELECT 1 FROM mantenimientos p WHERE p.id_vehiculo = m.id_vehiculo
                               AND p.id_tipo_mantenimiento = m.id_tipo_mantenimiento AND p.estado IN ('programado', 'en_curso'))
       ORDER BY m.fecha_fin DESC, m.id_mantenimiento DESC"
    );
    $vistos = [];
    foreach ($resultado->fetch_all(MYSQLI_ASSOC) as $m) {
        $clave = $m['id_vehiculo'] . '-' . $m['id_tipo_mantenimiento'];
        if (isset($vistos[$clave])) {
            continue; // solo cuenta el último realizado de cada tipo
        }
        $vistos[$clave] = true;
        if (!$m['proxima_fecha'] || $m['proxima_fecha'] < $desde || $m['proxima_fecha'] >= $hasta) {
            continue;
        }
        $eventos[] = [
            'id' => "rev-$clave",
            'title' => "⏰ {$m['matricula']} · {$m['tipo']}",
            'start' => $m['proxima_fecha'], 'allDay' => true,
            'color' => COLORES_FLOTA['revision'],
            'extendedProps' => [
                'clase' => 'revision', 'id_vehiculo' => (int)$m['id_vehiculo'], 'id_tipo_mantenimiento' => (int)$m['id_tipo_mantenimiento'],
                'concepto' => $m['tipo'], 'detalle' => $nombreVehiculo($m) . "\nToca {$m['tipo']} (sin programar)",
            ],
        ];
    }
}

// Entregas y devoluciones de las reservas
if (isset($tipos['reservas']) && $verReservas) {
    $inicio = "$desde 00:00:00";
    $fin = "$hasta 00:00:00";
    $stmt = $conex->prepare(
        "SELECT r.id_reserva, r.id_vehiculo, r.estado, r.km_salida, COALESCE(r.fecha_entrega_real, r.fecha_recogida) AS entrega,
                COALESCE(r.fecha_devolucion_real, r.fecha_devolucion) AS devolucion, r.lugar_recogida, r.lugar_devolucion,
                TRIM(CONCAT(c.nombre, ' ', c.apellidos)) AS cliente, v.matricula, v.marca, v.modelo
           FROM reservas r
           JOIN vehiculos v ON v.id_vehiculo = r.id_vehiculo
           JOIN clientes c ON c.codigo_cliente = r.codigo_cliente
          WHERE r.estado <> 'cancelada' $filtroVehiculo
            AND ((COALESCE(r.fecha_entrega_real, r.fecha_recogida) >= ? AND COALESCE(r.fecha_entrega_real, r.fecha_recogida) < ?)
              OR (COALESCE(r.fecha_devolucion_real, r.fecha_devolucion) >= ? AND COALESCE(r.fecha_devolucion_real, r.fecha_devolucion) < ?))"
    );
    $stmt->bind_param('ssss', $inicio, $fin, $inicio, $fin);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        foreach (['entrega' => ['↗ Entrega', $r['lugar_recogida']], 'devolucion' => ['↘ Devolución', $r['lugar_devolucion'] ?: $r['lugar_recogida']]] as $campo => [$texto, $lugar]) {
            if ($r[$campo] < $inicio || $r[$campo] >= $fin) {
                continue;
            }
            $eventos[] = [
                'id' => "res-$campo-{$r['id_reserva']}",
                'title' => "$texto {$r['matricula']} · {$r['cliente']}",
                'start' => str_replace(' ', 'T', substr($r[$campo], 0, 16)),
                'allDay' => false,
                'color' => COLORES_FLOTA[$campo],
                'extendedProps' => [
                    'clase' => 'reserva', 'id_reserva' => (int)$r['id_reserva'], 'id_vehiculo' => (int)$r['id_vehiculo'],
                    'estado' => $r['estado'], 'km_salida' => $r['km_salida'] === null ? null : (int)$r['km_salida'],
                    'detalle' => $nombreVehiculo($r) . "\nReserva nº {$r['id_reserva']} (" . (ESTADOS_RESERVA[$r['estado']][0] ?? $r['estado']) . ")"
                        . ($lugar ? "\n$lugar" : ''),
                ],
            ];
        }
    }
}

echo json_encode($eventos, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
