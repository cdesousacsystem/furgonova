<?php
require_once __DIR__ . '/vacaciones_agenda.php';

function dw_ensure_tables($conex)
{
    mysqli_query($conex, "CREATE TABLE IF NOT EXISTS citas_web_disponibilidad_config (
        id_usuario INT(11) NOT NULL,
        publicar_todo_horario TINYINT(1) NOT NULL DEFAULT 1,
        fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id_usuario)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");

    mysqli_query($conex, "CREATE TABLE IF NOT EXISTS citas_web_disponibilidad (
        id INT(11) NOT NULL AUTO_INCREMENT,
        id_usuario INT(11) NOT NULL,
        dia_semana TINYINT(1) NOT NULL,
        hora_inicio TIME NOT NULL,
        hora_fin TIME NOT NULL,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id),
        KEY idx_usuario_dia (id_usuario, dia_semana)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8");
}

function dw_minutes($time)
{
    $parts = explode(':', (string)$time);
    return ((int)$parts[0] * 60) + (int)$parts[1];
}

function dw_time($minutes)
{
    return sprintf('%02d:%02d:00', floor($minutes / 60), $minutes % 60);
}

function dw_valid_time($time)
{
    return preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)$time);
}

function dw_day_prefix_by_weekday($diaSemana)
{
    $map = array(1 => 'lu', 2 => 'ma', 3 => 'mi', 4 => 'ju', 5 => 'vi', 6 => 'sa', 7 => 'do');
    return isset($map[(int)$diaSemana]) ? $map[(int)$diaSemana] : '';
}

function dw_day_prefix_by_date($fecha)
{
    return dw_day_prefix_by_weekday((int)date('N', strtotime($fecha)));
}

function dw_horario_intervalos_por_dia($horario, $diaSemana)
{
    $prefix = dw_day_prefix_by_weekday($diaSemana);
    $intervalos = array();
    if ($prefix === '') {
        return $intervalos;
    }

    foreach (array('m', 't') as $turno) {
        $inicio = $horario[$prefix . '_' . $turno . '_e'] ?? '00:00:00';
        $fin = $horario[$prefix . '_' . $turno . '_s'] ?? '00:00:00';
        if ($inicio && $fin && $inicio !== '00:00:00' && $fin !== '00:00:00' && dw_minutes($fin) > dw_minutes($inicio)) {
            $intervalos[] = array(dw_minutes($inicio), dw_minutes($fin));
        }
    }

    return $intervalos;
}

function dw_horario_intervalos_por_fecha($horario, $fecha)
{
    return dw_horario_intervalos_por_dia($horario, (int)date('N', strtotime($fecha)));
}

function dw_intersecar_intervalos($baseIntervalos, $limiteIntervalos)
{
    $resultado = array();
    foreach ($baseIntervalos as $base) {
        foreach ($limiteIntervalos as $limite) {
            $inicio = max($base[0], $limite[0]);
            $fin = min($base[1], $limite[1]);
            if ($fin > $inicio) {
                $resultado[] = array($inicio, $fin);
            }
        }
    }

    return $resultado;
}

function dw_config_usuario($conex, $idUsuario)
{
    dw_ensure_tables($conex);
    $idUsuario = intval($idUsuario);
    $sql = "SELECT publicar_todo_horario FROM citas_web_disponibilidad_config WHERE id_usuario = '$idUsuario' LIMIT 1";
    $resultado = mysqli_query($conex, $sql);
    if ($resultado && mysqli_num_rows($resultado) > 0) {
        return mysqli_fetch_assoc($resultado);
    }

    return array('publicar_todo_horario' => 1);
}

function dw_intervalos_web_usuario_dia($conex, $idUsuario, $diaSemana)
{
    dw_ensure_tables($conex);
    $idUsuario = intval($idUsuario);
    $diaSemana = intval($diaSemana);
    $sql = "SELECT hora_inicio, hora_fin
            FROM citas_web_disponibilidad
            WHERE id_usuario = '$idUsuario'
              AND dia_semana = '$diaSemana'
              AND activo = 1
            ORDER BY hora_inicio ASC";
    $resultado = mysqli_query($conex, $sql);
    $intervalos = array();
    while ($resultado && $row = mysqli_fetch_assoc($resultado)) {
        if (dw_valid_time($row['hora_inicio']) && dw_valid_time($row['hora_fin']) && dw_minutes($row['hora_fin']) > dw_minutes($row['hora_inicio'])) {
            $intervalos[] = array(dw_minutes($row['hora_inicio']), dw_minutes($row['hora_fin']));
        }
    }

    return $intervalos;
}

function dw_intervalos_publicables($conex, $idUsuario, $horario, $fecha)
{
    if (usuarioEnVacaciones($conex, $idUsuario, $fecha)) {
        return array();
    }
    $laborales = dw_horario_intervalos_por_fecha($horario, $fecha);
    $config = dw_config_usuario($conex, $idUsuario);
    if ((int)$config['publicar_todo_horario'] === 1) {
        return $laborales;
    }

    $diaSemana = (int)date('N', strtotime($fecha));
    $web = dw_intervalos_web_usuario_dia($conex, $idUsuario, $diaSemana);
    if (empty($web)) {
        return array();
    }

    return dw_intersecar_intervalos($laborales, $web);
}

