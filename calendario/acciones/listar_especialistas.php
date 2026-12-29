<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/horarios_citas.php";

mysqli_set_charset($conex, "utf8");
asegurarTablaUsuariosHorariosRangos($conex);
//capturamos el ID del usuario
$idUsuario = isset($_SESSION['login_id']) ? $_SESSION['login_id'] : null;
//vemos que permiso tiene el usuario
$sqlPermiso = "SELECT u.id_rol, rp.permiso_id FROM usuarios u 
                JOIN roles_permisos rp ON u.id_rol = rp.rol_id 
                WHERE u.id_usuario = ?";
//SI TIENE EL PERMISO CON ID 1 ES ADMINISTRADOR, SI NO LO TIENE, SOLO PUEDE VER SU USUARIO
$stmtPermiso = $conex->prepare($sqlPermiso);
$stmtPermiso->bind_param("i", $idUsuario);
$stmtPermiso->execute();
$resultadoPermiso = $stmtPermiso->get_result();

$esAdmin = false;
if ($resultadoPermiso->num_rows > 0) {
    while ($row = $resultadoPermiso->fetch_assoc()) {
        if ($row['permiso_id'] == 1 || $row['permiso_id'] == 10) {
            $esAdmin = true;
            break;
        }
    }
}
if ($esAdmin) {
$sql = "SELECT u.*,
               e.nombre as especialidad,
               h.lu_m_e, h.lu_m_s, h.lu_t_e, h.lu_t_s,
               h.ma_m_e, h.ma_m_s, h.ma_t_e, h.ma_t_s,
               h.mi_m_e, h.mi_m_s, h.mi_t_e, h.mi_t_s,
               h.ju_m_e, h.ju_m_s, h.ju_t_e, h.ju_t_s,
               h.vi_m_e, h.vi_m_s, h.vi_t_e, h.vi_t_s,
               h.sa_m_e, h.sa_m_s, h.sa_t_e, h.sa_t_s,
               h.do_m_e, h.do_m_s, h.do_t_e, h.do_t_s
        FROM usuarios u
        JOIN especialidades e ON u.id_especialidad = e.id
        LEFT JOIN horarios h ON u.id_horario = h.id
        ORDER BY u.nombre ASC";

$resultado = $conex->query($sql);
} else {
    $sql = "SELECT u.*,
                   e.nombre as especialidad,
                   h.lu_m_e, h.lu_m_s, h.lu_t_e, h.lu_t_s,
                   h.ma_m_e, h.ma_m_s, h.ma_t_e, h.ma_t_s,
                   h.mi_m_e, h.mi_m_s, h.mi_t_e, h.mi_t_s,
                   h.ju_m_e, h.ju_m_s, h.ju_t_e, h.ju_t_s,
                   h.vi_m_e, h.vi_m_s, h.vi_t_e, h.vi_t_s,
                   h.sa_m_e, h.sa_m_s, h.sa_t_e, h.sa_t_s,
                   h.do_m_e, h.do_m_s, h.do_t_e, h.do_t_s
            FROM usuarios u
            JOIN especialidades e ON u.id_especialidad = e.id
            LEFT JOIN horarios h ON u.id_horario = h.id
            WHERE u.id_especialidad = (
                SELECT id_especialidad
                FROM usuarios
                WHERE id_usuario = ?
            )
            ORDER BY u.nombre ASC";

    $stmt = $conex->prepare($sql);
    $stmt->bind_param("i", $idUsuario);
    $stmt->execute();
    $resultado = $stmt->get_result();
}

$data = array();

if ($resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        $row['horarios_rangos'] = array();
        $row['vacaciones'] = array();
        $data[] = $row;
    }
}

if (!empty($data)) {
    $idsUsuarios = array_values(array_unique(array_map(function ($row) {
        return intval($row['id_usuario']);
    }, $data)));
    $placeholders = implode(',', array_fill(0, count($idsUsuarios), '?'));
    $tipos = str_repeat('i', count($idsUsuarios));

    $sqlVacaciones = "SELECT id_usuario, fecha_inicio, fecha_fin
                       FROM vacaciones
                       WHERE estado IN ('confirmada', 'pendiente_a')
                         AND id_usuario IN ($placeholders)
                       ORDER BY fecha_inicio ASC, fecha_fin ASC";
    $stmtVacaciones = $conex->prepare($sqlVacaciones);
    if ($stmtVacaciones) {
        $stmtVacaciones->bind_param($tipos, ...$idsUsuarios);
        $stmtVacaciones->execute();
        $resultadoVacaciones = $stmtVacaciones->get_result();

        $vacacionesPorUsuario = array();
        while ($vacacion = $resultadoVacaciones->fetch_assoc()) {
            $idUsuarioVacacion = (int) $vacacion['id_usuario'];
            unset($vacacion['id_usuario']);
            $vacacionesPorUsuario[$idUsuarioVacacion][] = $vacacion;
        }
        $stmtVacaciones->close();

        foreach ($data as &$usuario) {
            $idUsuarioFila = (int) $usuario['id_usuario'];
            $usuario['vacaciones'] = isset($vacacionesPorUsuario[$idUsuarioFila]) ? $vacacionesPorUsuario[$idUsuarioFila] : array();
        }
        unset($usuario);
    }

    $sqlRangos = "SELECT uhr.id, uhr.id_usuario, uhr.id_horario, uhr.fecha_inicio, uhr.fecha_fin,
                         h.lu_m_e, h.lu_m_s, h.lu_t_e, h.lu_t_s,
                         h.ma_m_e, h.ma_m_s, h.ma_t_e, h.ma_t_s,
                         h.mi_m_e, h.mi_m_s, h.mi_t_e, h.mi_t_s,
                         h.ju_m_e, h.ju_m_s, h.ju_t_e, h.ju_t_s,
                         h.vi_m_e, h.vi_m_s, h.vi_t_e, h.vi_t_s,
                         h.sa_m_e, h.sa_m_s, h.sa_t_e, h.sa_t_s,
                         h.do_m_e, h.do_m_s, h.do_t_e, h.do_t_s
                  FROM usuarios_horarios_rangos uhr
                  INNER JOIN horarios h ON h.id = uhr.id_horario
                  WHERE uhr.activo = 1 AND uhr.id_usuario IN ($placeholders)
                  ORDER BY uhr.fecha_inicio ASC, uhr.fecha_fin ASC, uhr.id ASC";
    $stmtRangos = $conex->prepare($sqlRangos);
    if ($stmtRangos) {
        $stmtRangos->bind_param($tipos, ...$idsUsuarios);
        $stmtRangos->execute();
        $resultadoRangos = $stmtRangos->get_result();

        $rangosPorUsuario = array();
        while ($rango = $resultadoRangos->fetch_assoc()) {
            $rangosPorUsuario[(int) $rango['id_usuario']][] = $rango;
        }
        $stmtRangos->close();

        foreach ($data as &$usuario) {
            $idUsuarioFila = (int) $usuario['id_usuario'];
            $usuario['horarios_rangos'] = isset($rangosPorUsuario[$idUsuarioFila]) ? $rangosPorUsuario[$idUsuarioFila] : array();
        }
        unset($usuario);
    }
}

$conex->close();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($data);
?>
