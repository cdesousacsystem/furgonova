<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/validaciones.php";
requerirAlgunPermiso(['ver_submenu_inicio_calendario-de-tareas', 'ver_submenu_inicio_tareas']);

header('Content-Type: application/json; charset=utf-8');

// Tareas para FullCalendar entre ?start= y ?end= (fechas ISO; end no incluido).
// Filtros: ?responsable= ('' todos, 0 sin asignar, id de usuario) y ?estados=abierto,cerrado,cancelada.
const COLORES_ESTADO_TAREA = ['abierto' => '#0d6efd', 'cerrado' => '#198754', 'cancelada' => '#6c757d'];

$desde = fechaYmdONull(substr((string)($_GET['start'] ?? ''), 0, 10)) ?? date('Y-m-01');
$hasta = fechaYmdONull(substr((string)($_GET['end'] ?? ''), 0, 10)) ?? date('Y-m-t');
$responsable = (string)($_GET['responsable'] ?? '');
$estados = array_values(array_intersect(array_keys(COLORES_ESTADO_TAREA), explode(',', (string)($_GET['estados'] ?? 'abierto,cerrado'))));
if (!$estados) {
    echo json_encode([]);
    exit;
}

// fecha_fin vacía (0000-00-00) o anterior al inicio: la tarea es solo del día de inicio.
$finReal = "IF(t.fecha_fin IS NULL OR t.fecha_fin < t.fecha_ini, t.fecha_ini, t.fecha_fin)";
$marcas = implode(',', array_fill(0, count($estados), '?'));
$sql = "SELECT t.id_tarea, t.nombre, t.fecha_ini, t.hora_ini, $finReal AS fecha_fin, t.hora_fin, t.estado, t.responsable,
               t.telefono, t.obs, u.nombre AS nombre_responsable
          FROM tareas t
     LEFT JOIN usuarios u ON u.id_usuario = t.responsable
         WHERE t.fecha_ini < ? AND $finReal >= ? AND t.estado IN ($marcas)";
$tipos = 'ss' . str_repeat('s', count($estados));
$valores = array_merge([$hasta, $desde], $estados);
if ($responsable !== '') {
    $sql .= ' AND t.responsable = ?';
    $tipos .= 'i';
    $valores[] = (int)$responsable;
}
$stmt = $conex->prepare($sql . ' ORDER BY t.fecha_ini, t.hora_ini');
$stmt->bind_param($tipos, ...$valores);
$stmt->execute();

$eventos = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $t) {
    // Sin horas (00:00 las dos), la tarea ocupa días completos; FullCalendar quiere el fin exclusivo.
    $todoElDia = in_array($t['hora_ini'], [null, '', '00:00:00'], true) && in_array($t['hora_fin'], [null, '', '00:00:00'], true);
    $eventos[] = [
        'id' => 'tarea-' . $t['id_tarea'],
        'title' => $t['nombre'],
        'start' => $todoElDia ? $t['fecha_ini'] : $t['fecha_ini'] . 'T' . substr($t['hora_ini'], 0, 5),
        'end' => $todoElDia ? date('Y-m-d', strtotime($t['fecha_fin'] . ' +1 day'))
            : $t['fecha_fin'] . 'T' . substr(in_array($t['hora_fin'], [null, '', '00:00:00'], true) ? '23:59' : $t['hora_fin'], 0, 5),
        'allDay' => $todoElDia,
        'color' => COLORES_ESTADO_TAREA[$t['estado']] ?? '#0d6efd',
        'extendedProps' => [
            'id_tarea' => (int)$t['id_tarea'],
            'estado' => $t['estado'],
            'responsable' => (int)$t['responsable'],
            'nombre_responsable' => $t['nombre_responsable'] ?? '',
            'telefono' => $t['telefono'],
            'obs' => mb_substr(strip_tags((string)$t['obs']), 0, 200, 'UTF-8'),
        ],
    ];
}
echo json_encode($eventos, JSON_INVALID_UTF8_SUBSTITUTE);
