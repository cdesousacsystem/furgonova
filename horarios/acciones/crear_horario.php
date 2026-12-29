<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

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

$sqlInsertar = "INSERT INTO horarios (
                    nombre,
                    horas_totales,
                    horas_lunes,
                    lu_m_e,
                    lu_m_s,
                    lu_t_e,
                    lu_t_s,
                    horas_martes,
                    ma_m_e,
                    ma_m_s,
                    ma_t_e,
                    ma_t_s,
                    horas_miercoles,
                    mi_m_e,
                    mi_m_s,
                    mi_t_e,
                    mi_t_s,
                    horas_jueves,
                    ju_m_e,
                    ju_m_s,
                    ju_t_e,
                    ju_t_s,
                    horas_viernes,
                    vi_m_e,
                    vi_m_s,
                    vi_t_e,
                    vi_t_s,
                    horas_sabado,
                    sa_m_e,
                    sa_m_s,
                    sa_t_e,
                    sa_t_s,
                    horas_domingo,
                    do_m_e,
                    do_m_s,
                    do_t_e,
                    do_t_s
                ) VALUES (
                    '$nombre',
                    '$horas_totales',
                    " . ($horas_lunes ? "'$horas_lunes'" : "'0'") . ",
                    " . ($lunes_m_e ? "'$lunes_m_e'" : "'00:00:00'") . ",
                    " . ($lunes_m_s ? "'$lunes_m_s'" : "'00:00:00'") . ",
                    " . ($lunes_t_e ? "'$lunes_t_e'" : "'00:00:00'") . ",
                    " . ($lunes_t_s ? "'$lunes_t_s'" : "'00:00:00'") . ",
                    " . ($horas_martes ? "'$horas_martes'" : "'0'") . ",
                    " . ($martes_m_e ? "'$martes_m_e'" : "'00:00:00'") . ",
                    " . ($martes_m_s ? "'$martes_m_s'" : "'00:00:00'") . ",
                    " . ($martes_t_e ? "'$martes_t_e'" : "'00:00:00'") . ",
                    " . ($martes_t_s ? "'$martes_t_s'" : "'00:00:00'") . ",
                    " . ($horas_miercoles ? "'$horas_miercoles'" : "'0'") . ",
                    " . ($miercoles_m_e ? "'$miercoles_m_e'" : "'00:00:00'") . ",
                    " . ($miercoles_m_s ? "'$miercoles_m_s'" : "'00:00:00'") . ",
                    " . ($miercoles_t_e ? "'$miercoles_t_e'" : "'00:00:00'") . ",
                    " . ($miercoles_t_s ? "'$miercoles_t_s'" : "'00:00:00'") . ",
                    " . ($horas_jueves ? "'$horas_jueves'" : "'0'") . ",
                    " . ($jueves_m_e ? "'$jueves_m_e'" : "'00:00:00'") . ",
                    " . ($jueves_m_s ? "'$jueves_m_s'" : "'00:00:00'") . ",
                    " . ($jueves_t_e ? "'$jueves_t_e'" : "'00:00:00'") . ",
                    " . ($jueves_t_s ? "'$jueves_t_s'" : "'00:00:00'") . ",
                    " . ($horas_viernes ? "'$horas_viernes'" : "'0'") . ",
                    " . ($viernes_m_e ? "'$viernes_m_e'" : "'00:00:00'") . ",
                    " . ($viernes_m_s ? "'$viernes_m_s'" : "'00:00:00'") . ",
                    " . ($viernes_t_e ? "'$viernes_t_e'" : "'00:00:00'") . ",
                    " . ($viernes_t_s ? "'$viernes_t_s'" : "'00:00:00'") . ",
                    " . ($horas_sabado ? "'$horas_sabado'" : "'0'") . ",
                    " . ($sabado_m_e ? "'$sabado_m_e'" : "'00:00:00'") . ",
                    " . ($sabado_m_s ? "'$sabado_m_s'" : "'00:00:00'") . ",
                    " . ($sabado_t_e ? "'$sabado_t_e'" : "'00:00:00'") . ",
                    " . ($sabado_t_s ? "'$sabado_t_s'" : "'00:00:00'") . ",
                    " . ($horas_domingo ? "'$horas_domingo'" : "'0'") . ",
                    " . ($domingo_m_e ? "'$domingo_m_e'" : "'00:00:00'") . ",
                    " . ($domingo_m_s ? "'$domingo_m_s'" : "'00:00:00'") . ",
                    " . ($domingo_t_e ? "'$domingo_t_e'" : "'00:00:00'") . ",
                    " . ($domingo_t_s ? "'$domingo_t_s'" : "'00:00:00'") . "
                )";

$resultInsertar = mysqli_query($conexion, $sqlInsertar);

if ($resultInsertar) {
    // Obtener el ID del último registro insertado
    $ultimoId = mysqli_insert_id($conexion);
}


echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);