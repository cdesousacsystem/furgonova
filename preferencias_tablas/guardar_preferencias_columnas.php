<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";

// Sin cabecera JSON: hay llamadas antiguas que hacen JSON.parse() de la respuesta.

$idUsuario = (int)$_SESSION['login_id'];
$tabla = mb_substr((string)($_POST['tabla'] ?? ''), 0, 50, 'UTF-8');
$orden = json_decode((string)($_POST['orden'] ?? ''), true);
$visibilidad = json_decode((string)($_POST['visibilidad'] ?? ''), true);

// Solo se guardan listas: orden = índices de columna, visibilidad = booleanos.
if ($tabla === '' || !is_array($orden) || !is_array($visibilidad)) {
    echo json_encode(['success' => false, 'message' => 'Preferencias no válidas.']);
    exit;
}
$orden = json_encode(array_map('intval', array_values($orden)));
$visibilidad = json_encode(array_map('boolval', array_values($visibilidad)));

$stmt = $conex->prepare(
    "INSERT INTO preferencias_datatable (id_usuario, tabla, orden_columnas, visibilidad_columnas)
     VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE orden_columnas = VALUES(orden_columnas), visibilidad_columnas = VALUES(visibilidad_columnas)"
);
$stmt->bind_param('isss', $idUsuario, $tabla, $orden, $visibilidad);
$ok = $stmt->execute();
echo json_encode(['success' => $ok, 'message' => $ok ? 'Preferencias actualizadas correctamente.' : 'Error al actualizar las preferencias.']);
