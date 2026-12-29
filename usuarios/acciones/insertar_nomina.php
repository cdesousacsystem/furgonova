<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "nominas_tabla.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

if (!asegurarTablaNominasUsuarios($conex)) {
    echo json_encode(['success' => false, 'message' => $conex->error]);
    exit;
}

$idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
if (!$idUsuario) {
    echo json_encode(['success' => false, 'message' => 'Usuario no valido.']);
    exit;
}

$fecha = $_POST['fecha'] ?? date('Y-m-d');
$mes = $_POST['mes'] ?? date('Y-m');
$nombre = trim($_POST['nombre'] ?? '');
$dni = trim($_POST['dni'] ?? '');

$stmt = mysqli_prepare($conex, "INSERT INTO nominas_usuarios
    (id_usuario, fecha, mes, nombre, dni)
    VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'issss', $idUsuario, $fecha, $mes, $nombre, $dni);
$ok = mysqli_stmt_execute($stmt);
$id = mysqli_insert_id($conex);
mysqli_stmt_close($stmt);

echo json_encode(['success' => $ok, 'id' => $id, 'message' => $ok ? 'Liquidacion creada correctamente.' : $conex->error]);
