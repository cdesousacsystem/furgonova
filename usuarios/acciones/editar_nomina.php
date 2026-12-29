<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "nominas_tabla.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

if (!asegurarTablaNominasUsuarios($conex)) {
    echo json_encode(['success' => false, 'message' => $conex->error]);
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
if (!$id || !$idUsuario) {
    echo json_encode(['success' => false, 'message' => 'Datos no validos.']);
    exit;
}

$fecha = $_POST['fecha'] ?? '';
$mes = $_POST['mes'] ?? '';
$nombre = trim($_POST['nombre'] ?? '');
$dni = trim($_POST['dni'] ?? '');
$salarioBaseExtras = (float)($_POST['salario_base_extras'] ?? 0);
$aportacionesSsTrabajador = (float)($_POST['aportaciones_ss_trabajador'] ?? 0);
$irpfPorcentaje = (float)($_POST['irpf_porcentaje'] ?? 0);
$irpfValor = (float)($_POST['irpf_valor'] ?? 0);
$totalDeducir = (float)($_POST['total_deducir'] ?? 0);
$liquidoPercibido = (float)($_POST['liquido_percibido'] ?? 0);
$aportacionSsEmpresa = (float)($_POST['aportacion_ss_empresa'] ?? 0);
$totalSs = (float)($_POST['total_ss'] ?? 0);
$totalCosteEmpresa = (float)($_POST['total_coste_empresa'] ?? 0);

$stmt = mysqli_prepare($conex, "UPDATE nominas_usuarios SET
        fecha = ?,
        mes = ?,
        nombre = ?,
        dni = ?,
        salario_base_extras = ?,
        aportaciones_ss_trabajador = ?,
        irpf_porcentaje = ?,
        irpf_valor = ?,
        total_deducir = ?,
        liquido_percibido = ?,
        aportacion_ss_empresa = ?,
        total_ss = ?,
        total_coste_empresa = ?
    WHERE id = ? AND id_usuario = ?
    LIMIT 1");
mysqli_stmt_bind_param(
    $stmt,
    'ssssdddddddddii',
    $fecha,
    $mes,
    $nombre,
    $dni,
    $salarioBaseExtras,
    $aportacionesSsTrabajador,
    $irpfPorcentaje,
    $irpfValor,
    $totalDeducir,
    $liquidoPercibido,
    $aportacionSsEmpresa,
    $totalSs,
    $totalCosteEmpresa,
    $id,
    $idUsuario
);
$ok = mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

echo json_encode(['success' => $ok, 'message' => $ok ? 'Liquidacion guardada correctamente.' : $conex->error]);
