<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = $_REQUEST['id_horario'];
$nombre = $_REQUEST["nombre"];
$horas_totales = $_REQUEST["horas_totales"];
$horas_lunes = $_REQUEST["horas_lunes"];
$horas_martes = $_REQUEST["horas_martes"];
$horas_miercoles = $_REQUEST["horas_miercoles"];
$horas_jueves = $_REQUEST["horas_jueves"];
$horas_viernes = $_REQUEST["horas_viernes"];
$horas_sabado = $_REQUEST["horas_sabado"];
$horas_domingo = $_REQUEST["horas_domingo"];

foreach ($_REQUEST['turno'] as $key => $value) {
    $dia = substr($key, 0, -2);
    $turno = (substr($key, -1) == '1') ? 'm' : 't';

    $inicio = isset($value['inicio']) ? $value['inicio'] : '00:00';
    $fin = isset($value['fin']) ? $value['fin'] : '00:00';

    ${$dia . '_' . $turno . '_e'} = $inicio . ':00';
    ${$dia . '_' . $turno . '_s'} = $fin . ':00';
}

$sqlUpdate = "UPDATE horarios SET
                    nombre = '$nombre',
                    horas_totales = '$horas_totales',
                    horas_lunes = " . ($horas_lunes ? "'$horas_lunes'" : "'0'") . ",
                    lu_m_e = " . ($lunes_m_e ? "'$lunes_m_e'" : "'00:00:00'") . ",
                    lu_m_s = " . ($lunes_m_s ? "'$lunes_m_s'" : "'00:00:00'") . ",
                    lu_t_e = " . ($lunes_t_e ? "'$lunes_t_e'" : "'00:00:00'") . ",
                    lu_t_s = " . ($lunes_t_s ? "'$lunes_t_s'" : "'00:00:00'") . ",
                    horas_martes = " . ($horas_martes ? "'$horas_martes'" : "'0'") . ",
                    ma_m_e = " . ($martes_m_e ? "'$martes_m_e'" : "'00:00:00'") . ",
                    ma_m_s = " . ($martes_m_s ? "'$martes_m_s'" : "'00:00:00'") . ",
                    ma_t_e = " . ($martes_t_e ? "'$martes_t_e'" : "'00:00:00'") . ",
                    ma_t_s = " . ($martes_t_s ? "'$martes_t_s'" : "'00:00:00'") . ",
                    horas_miercoles = " . ($horas_miercoles ? "'$horas_miercoles'" : "'0'") . ",
                    mi_m_e = " . ($miercoles_m_e ? "'$miercoles_m_e'" : "'00:00:00'") . ",
                    mi_m_s = " . ($miercoles_m_s ? "'$miercoles_m_s'" : "'00:00:00'") . ",
                    mi_t_e = " . ($miercoles_t_e ? "'$miercoles_t_e'" : "'00:00:00'") . ",
                    mi_t_s = " . ($miercoles_t_s ? "'$miercoles_t_s'" : "'00:00:00'") . ",
                    horas_jueves = " . ($horas_jueves ? "'$horas_jueves'" : "'0'") . ",
                    ju_m_e = " . ($jueves_m_e ? "'$jueves_m_e'" : "'00:00:00'") . ",
                    ju_m_s = " . ($jueves_m_s ? "'$jueves_m_s'" : "'00:00:00'") . ",
                    ju_t_e = " . ($jueves_t_e ? "'$jueves_t_e'" : "'00:00:00'") . ",
                    ju_t_s = " . ($jueves_t_s ? "'$jueves_t_s'" : "'00:00:00'") . ",
                    horas_viernes = " . ($horas_viernes ? "'$horas_viernes'" : "'0'") . ",
                    vi_m_e = " . ($viernes_m_e ? "'$viernes_m_e'" : "'00:00:00'") . ",
                    vi_m_s = " . ($viernes_m_s ? "'$viernes_m_s'" : "'00:00:00'") . ",
                    vi_t_e = " . ($viernes_t_e ? "'$viernes_t_e'" : "'00:00:00'") . ",
                    vi_t_s = " . ($viernes_t_s ? "'$viernes_t_s'" : "'00:00:00'") . ",
                    horas_sabado = " . ($horas_sabado ? "'$horas_sabado'" : "'0'") . ",
                    sa_m_e = " . ($sabado_m_e ? "'$sabado_m_e'" : "'00:00:00'") . ",
                    sa_m_s = " . ($sabado_m_s ? "'$sabado_m_s'" : "'00:00:00'") . ",
                    sa_t_e = " . ($sabado_t_e ? "'$sabado_t_e'" : "'00:00:00'") . ",
                    sa_t_s = " . ($sabado_t_s ? "'$sabado_t_s'" : "'00:00:00'") . ",
                    horas_domingo = " . ($horas_domingo ? "'$horas_domingo'" : "'0'") . ",
                    do_m_e = " . ($domingo_m_e ? "'$domingo_m_e'" : "'00:00:00'") . ",
                    do_m_s = " . ($domingo_m_s ? "'$domingo_m_s'" : "'00:00:00'") . ",
                    do_t_e = " . ($domingo_t_e ? "'$domingo_t_e'" : "'00:00:00'") . ",
                    do_t_s = " . ($domingo_t_s ? "'$domingo_t_s'" : "'00:00:00'") . "
                WHERE id = '$id'";

$resultUpdate = mysqli_query($conexion, $sqlUpdate);