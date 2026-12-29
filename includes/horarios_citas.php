<?php
require_once __DIR__ . '/vacaciones_agenda.php';

function obtenerTramosHorarioUsuario($conex, $idUsuario, $fecha)
{
    $idUsuario = intval($idUsuario);
    if ($idUsuario <= 0 || empty($fecha)) {
        return array();
    }

    $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$fechaObj) {
        return array();
    }

    if (usuarioEnVacaciones($conex, $idUsuario, $fecha)) {
        return array();
    }

    $mapaDias = array(
        1 => array('lu_m_e', 'lu_m_s', 'lu_t_e', 'lu_t_s'),
        2 => array('ma_m_e', 'ma_m_s', 'ma_t_e', 'ma_t_s'),
        3 => array('mi_m_e', 'mi_m_s', 'mi_t_e', 'mi_t_s'),
        4 => array('ju_m_e', 'ju_m_s', 'ju_t_e', 'ju_t_s'),
        5 => array('vi_m_e', 'vi_m_s', 'vi_t_e', 'vi_t_s'),
        6 => array('sa_m_e', 'sa_m_s', 'sa_t_e', 'sa_t_s'),
        7 => array('do_m_e', 'do_m_s', 'do_t_e', 'do_t_s'),
    );

    $campos = $mapaDias[(int) $fechaObj->format('N')];
    asegurarTablaUsuariosHorariosRangos($conex);
    // Prioriza el horario asignado por rango de fechas y mantiene el horario de ficha como compatibilidad.
    $sql = "SELECT h.{$campos[0]}, h.{$campos[1]}, h.{$campos[2]}, h.{$campos[3]}
            FROM usuarios u
            LEFT JOIN usuarios_horarios_rangos uhr
                ON uhr.id_usuario = u.id_usuario
                AND uhr.activo = 1
                AND ? BETWEEN uhr.fecha_inicio AND uhr.fecha_fin
            LEFT JOIN horarios h ON h.id = COALESCE(uhr.id_horario, u.id_horario)
            WHERE u.id_usuario = ?
            ORDER BY uhr.fecha_inicio DESC, uhr.id DESC
            LIMIT 1";
    $stmt = $conex->prepare($sql);
    if (!$stmt) {
        return array();
    }
    $stmt->bind_param("si", $fecha, $idUsuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    if (!$resultado || $resultado->num_rows === 0) {
        $stmt->close();
        return array();
    }

    $horario = $resultado->fetch_assoc();
    $stmt->close();
    $tramos = array(
        array($horario[$campos[0]], $horario[$campos[1]]),
        array($horario[$campos[2]], $horario[$campos[3]]),
    );

    return array_values(array_filter($tramos, function ($tramo) {
        return horarioCitaEsHoraValida($tramo[0])
            && horarioCitaEsHoraValida($tramo[1])
            && horarioCitaHoraAMinutos($tramo[0]) < horarioCitaHoraAMinutos($tramo[1]);
    }));
}

function obtenerHorarioCompletoUsuarioFecha($conex, $idUsuario, $fecha)
{
    $idUsuario = intval($idUsuario);
    if ($idUsuario <= 0 || !fechaHorarioRangoValida($fecha)) {
        return null;
    }

    asegurarTablaUsuariosHorariosRangos($conex);
    // Devuelve el horario efectivo para una fecha: rango activo primero, horario de ficha despues.
    $sql = "SELECT h.*, COALESCE(uhr.id_horario, u.id_horario) AS id_horario_efectivo,
                   uhr.id AS id_rango_horario, uhr.fecha_inicio AS rango_fecha_inicio, uhr.fecha_fin AS rango_fecha_fin
            FROM usuarios u
            LEFT JOIN usuarios_horarios_rangos uhr
                ON uhr.id_usuario = u.id_usuario
                AND uhr.activo = 1
                AND ? BETWEEN uhr.fecha_inicio AND uhr.fecha_fin
            LEFT JOIN horarios h ON h.id = COALESCE(uhr.id_horario, u.id_horario)
            WHERE u.id_usuario = ?
            ORDER BY uhr.fecha_inicio DESC, uhr.id DESC
            LIMIT 1";
    $stmt = $conex->prepare($sql);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("si", $fecha, $idUsuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $horario = $resultado && $resultado->num_rows > 0 ? $resultado->fetch_assoc() : null;
    $stmt->close();

    return $horario;
}

function obtenerRangosHorarioUsuario($conex, $idUsuario)
{
    $idUsuario = intval($idUsuario);
    if ($idUsuario <= 0) {
        return array();
    }

    asegurarTablaUsuariosHorariosRangos($conex);
    $sql = "SELECT uhr.id, uhr.id_horario, uhr.fecha_inicio, uhr.fecha_fin, h.nombre AS horario
            FROM usuarios_horarios_rangos uhr
            INNER JOIN horarios h ON h.id = uhr.id_horario
            WHERE uhr.id_usuario = ? AND uhr.activo = 1
            ORDER BY uhr.fecha_inicio ASC, uhr.fecha_fin ASC, uhr.id ASC";
    $stmt = $conex->prepare($sql);
    if (!$stmt) {
        return array();
    }

    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();
    $resultado = $stmt->get_result();

    $rangos = array();
    while ($resultado && $row = $resultado->fetch_assoc()) {
        $rangos[] = $row;
    }
    $stmt->close();

    return $rangos;
}

function citaDentroHorarioUsuario($conex, $idUsuario, $fecha, $horaInicio, $duracion)
{
    $inicio = horarioCitaHoraAMinutos($horaInicio);
    $duracion = intval($duracion);
    if ($inicio === null || $duracion <= 0) {
        return false;
    }

    $fin = $inicio + $duracion;
    foreach (obtenerTramosHorarioUsuario($conex, $idUsuario, $fecha) as $tramo) {
        $tramoInicio = horarioCitaHoraAMinutos($tramo[0]);
        $tramoFin = horarioCitaHoraAMinutos($tramo[1]);
        if ($inicio >= $tramoInicio && $fin <= $tramoFin) {
            return true;
        }
    }

    return false;
}

function mensajeFueraHorarioUsuario($conex, $idUsuario, $fecha)
{
    if (usuarioEnVacaciones($conex, $idUsuario, $fecha)) {
        return 'El profesional esta de vacaciones ese dia. Su agenda esta bloqueada.';
    }
    $tramos = obtenerTramosHorarioUsuario($conex, $idUsuario, $fecha);
    if (empty($tramos)) {
        return 'El profesional no tiene horario asignado para ese dia.';
    }

    $partes = array_map(function ($tramo) {
        return substr($tramo[0], 0, 5) . '-' . substr($tramo[1], 0, 5);
    }, $tramos);

    return 'La cita queda fuera del horario del profesional para ese dia (' . implode(' y ', $partes) . ').';
}

function horarioCitaEsHoraValida($hora)
{
    return !empty($hora) && $hora !== '00:00:00' && $hora !== '00:00';
}

function horarioCitaHoraAMinutos($hora)
{
    if (!preg_match('/^(\d{1,2}):(\d{2})/', (string) $hora, $m)) {
        return null;
    }

    return ((int) $m[1] * 60) + (int) $m[2];
}

function asegurarTablaUsuariosHorariosRangos($conex)
{
    static $tablaAsegurada = false;
    if ($tablaAsegurada) {
        return;
    }

    $sql = "CREATE TABLE IF NOT EXISTS usuarios_horarios_rangos (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        id_usuario INT NOT NULL,
        id_horario INT NOT NULL,
        fecha_inicio DATE NOT NULL,
        fecha_fin DATE NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_usuario_fechas_activo (id_usuario, fecha_inicio, fecha_fin, activo),
        KEY idx_horario (id_horario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";

    $conex->query($sql);
    $tablaAsegurada = true;
}

function fechaHorarioRangoValida($fecha)
{
    $fechaObj = DateTime::createFromFormat('Y-m-d', (string) $fecha);
    return $fechaObj && $fechaObj->format('Y-m-d') === $fecha;
}

function existeSolapamientoHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $idExcluir = 0)
{
    $solapamientos = obtenerSolapamientosHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $idExcluir, 1);
    return !empty($solapamientos) ? $solapamientos[0] : false;
}

function obtenerSolapamientosHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $idExcluir = 0, $limite = 0)
{
    asegurarTablaUsuariosHorariosRangos($conex);

    $idUsuario = intval($idUsuario);
    $idExcluir = intval($idExcluir);
    $limite = intval($limite);
    $sql = "SELECT id, fecha_inicio, fecha_fin
            FROM usuarios_horarios_rangos
            WHERE id_usuario = ?
              AND activo = 1
              AND fecha_inicio <= ?
              AND fecha_fin >= ?";

    if ($idExcluir > 0) {
        $sql .= " AND id <> ?";
    }

    $sql .= " ORDER BY fecha_inicio ASC, fecha_fin ASC, id ASC";
    if ($limite > 0) {
        $sql .= " LIMIT " . $limite;
    }
    $stmt = $conex->prepare($sql);
    if (!$stmt) {
        return array(array('id' => 0, 'fecha_inicio' => $fechaInicio, 'fecha_fin' => $fechaFin));
    }

    if ($idExcluir > 0) {
        $stmt->bind_param("issi", $idUsuario, $fechaFin, $fechaInicio, $idExcluir);
    } else {
        $stmt->bind_param("iss", $idUsuario, $fechaFin, $fechaInicio);
    }
    $stmt->execute();
    $resultado = $stmt->get_result();

    $solapamientos = array();
    if ($resultado) {
        while ($row = $resultado->fetch_assoc()) {
            $solapamientos[] = $row;
        }
    }
    $stmt->close();

    return $solapamientos;
}
