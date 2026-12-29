<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";

// Sin cabecera JSON: hay llamadas antiguas que hacen JSON.parse() de la respuesta.

$idUsuario = (int)$_SESSION['login_id'];
$tabla = mb_substr((string)($_POST['tabla'] ?? ''), 0, 50, 'UTF-8');

$stmt = $conex->prepare("DELETE FROM preferencias_datatable WHERE id_usuario = ? AND tabla = ?");
$stmt->bind_param('is', $idUsuario, $tabla);
$stmt->execute();
echo json_encode($stmt->affected_rows > 0
    ? ['success' => true, 'message' => 'Preferencias reiniciadas correctamente.']
    : ['success' => false, 'message' => 'No tiene preferencias guardadas.']);
