<?php
// Horarios del personal: horario base de la ficha y rangos de horario por fechas.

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
