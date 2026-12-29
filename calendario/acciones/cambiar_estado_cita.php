<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . '/../../includes/vacaciones_agenda.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/sesiones_citas.php";
require_once __DIR__ . "/../../includes/turnos.php";

$idCita = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$estado = isset($_REQUEST['estado']) ? (string) $_REQUEST['estado'] : '';

$resultadoEstadoAnterior = $conex->query("SELECT estado, id_usuario, date FROM citas WHERE id = $idCita LIMIT 1");
$citaAnterior = $resultadoEstadoAnterior ? $resultadoEstadoAnterior->fetch_assoc() : null;
if (!$citaAnterior || $estado === '') {
    echo json_encode(['success' => false, 'message' => 'No se ha podido identificar la cita o su estado.']);
    exit;
}

$estadoAnterior = (string) $citaAnterior['estado'];
if ($estadoAnterior === 'Cancelada' && $estado !== 'Cancelada' && usuarioEnVacaciones($conex, $citaAnterior['id_usuario'], $citaAnterior['date'])) {
    echo json_encode(['success' => false, 'message' => 'El profesional esta de vacaciones. Agenda bloqueada.']);
    exit;
}
if ($estado === 'En-consulta' && $estadoAnterior !== 'En-consulta') {
    $mensajeConsulta = comprobarConsultaLibre($conex, $idCita, $citaAnterior['id_usuario'], $citaAnterior['date']);
    if ($mensajeConsulta !== '') {
        echo json_encode(['success' => false, 'message' => $mensajeConsulta]);
        exit;
    }
}
$estadosConsumidos = ['Finalizada', 'Cobrada'];
$entraEnEstadoConsumido = in_array($estado, $estadosConsumidos, true)
    && !in_array($estadoAnterior, $estadosConsumidos, true);
$saleDeEstadoConsumido = in_array($estadoAnterior, $estadosConsumidos, true)
    && !in_array($estado, $estadosConsumidos, true);
$fechaCancelacion = $estado === 'Cancelada' && $estadoAnterior !== 'Cancelada'
    ? date('Y-m-d H:i:s')
    : '0000-00-00 00:00:00';

if ($entraEnEstadoConsumido) {
    $sqlBonosCaducados = "SELECT b.nombre
                          FROM citas_det cd
                          INNER JOIN clientes_bonos cb ON cb.id = cd.id_bono
                          INNER JOIN bonos b ON b.id = cb.id_bono
                          WHERE cd.id_cita = $idCita
                            AND cd.bono = 's'
                            AND b.tiempo_caducidad_dias > 0
                            AND cb.fecha_asignacion IS NOT NULL
                            AND cb.fecha_asignacion <> '0000-00-00'
                            AND DATE_ADD(cb.fecha_asignacion, INTERVAL b.tiempo_caducidad_dias DAY) <= CURDATE()
                          LIMIT 1";
    $resultadoBonosCaducados = $conex->query($sqlBonosCaducados);
    if ($resultadoBonosCaducados && $bonoCaducado = $resultadoBonosCaducados->fetch_assoc()) {
        echo json_encode([
            'success' => false,
            'message' => 'El bono ' . $bonoCaducado['nombre'] . ' esta caducado y no se puede utilizar.'
        ]);
        exit;
    }

    $sqlVolantesCaducados = "SELECT v.numero_volante
                             FROM citas_det cd
                             INNER JOIN volantes v ON v.id = cd.id_volante
                             WHERE cd.id_cita = $idCita
                               AND cd.volante = 's'
                               AND v.fecha_caducidad IS NOT NULL
                               AND v.fecha_caducidad <> '0000-00-00'
                               AND v.fecha_caducidad <= CURDATE()
                             LIMIT 1";
    $resultadoVolantesCaducados = $conex->query($sqlVolantesCaducados);
    if ($resultadoVolantesCaducados && $volanteCaducado = $resultadoVolantesCaducados->fetch_assoc()) {
        echo json_encode([
            'success' => false,
            'message' => 'El volante ' . $volanteCaducado['numero_volante'] . ' está caducado y no se puede utilizar.'
        ]);
        exit;
    }

    $mensajeSesiones = '';
    if (!prepararAsignacionesSesionesCita($conex, $idCita, $mensajeSesiones)) {
        echo json_encode(['success' => false, 'message' => $mensajeSesiones]);
        exit;
    }
}

$estadoSql = $conex->real_escape_string($estado);
$fechaCancelacionSql = $conex->real_escape_string($fechaCancelacion);
$resultado = $conex->query(
    "UPDATE citas
     SET estado = '$estadoSql', fecha_cancelacion = '$fechaCancelacionSql'
     WHERE id = $idCita"
);
$mensajeError = '';

if ($resultado && $entraEnEstadoConsumido) {
    $resultado = consumirSesionesCita($conex, $idCita, $mensajeError);
} elseif ($resultado && $saleDeEstadoConsumido) {
    $resultado = devolverSesionesCita($conex, $idCita, $mensajeError);
}

if ($resultado && $estado === 'Cancelada' && $estadoAnterior !== 'Cancelada') {
    $resultado = descanjearLineasCita($conex, $idCita);
    if (!$resultado && $mensajeError === '') {
        $mensajeError = 'No se han podido deshacer los canjes de la cita cancelada.';
    }
}

if ($resultado) {
    actualizarHorasTurno($conex, $idCita, $estado, $estadoAnterior);
    actualizarTurnoTrasCambioEstado($conex, $idCita, $estado, $estadoAnterior);
}

if ($resultado) {
    echo json_encode(['success' => true, 'message' => 'Estado de cita editado con éxito.']);
} else {
    echo json_encode([
        'success' => false,
        'message' => $mensajeError !== '' ? $mensajeError : 'Error al editar estado de cita.'
    ]);
}
