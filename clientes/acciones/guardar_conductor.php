<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/validaciones.php";

header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensaje, array $extra = []): void
{
    echo json_encode(['success' => $ok, 'message' => $mensaje] + $extra);
    exit;
}

$idConductor = (int)($_POST['id_conductor'] ?? 0);
$idCliente = (int)($_POST['id_cliente'] ?? 0);
requerirPermiso($idConductor > 0 ? 'editar_conductor-cliente' : 'crear_conductor-cliente');

// --- El cliente existe y, al editar, el conductor es suyo -------------------
$stmt = $conex->prepare("SELECT codigo_cliente FROM clientes WHERE codigo_cliente = ?");
$stmt->bind_param('i', $idCliente);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    responder(false, 'El cliente no existe.');
}
if ($idConductor > 0) {
    $stmt = $conex->prepare("SELECT 1 FROM clientes_conductores WHERE id_conductor = ? AND codigo_cliente = ?");
    $stmt->bind_param('ii', $idConductor, $idCliente);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        responder(false, 'El conductor no pertenece a este cliente.');
    }
}

// --- Datos ------------------------------------------------------------------
$texto = function (string $campo, int $max) {
    return mb_substr(trim((string)($_POST[$campo] ?? '')), 0, $max, 'UTF-8');
};
$nombre = $texto('nombre', 100);
$apellidos = $texto('apellidos', 100);
$tipoDocumento = strtoupper($texto('tipo_documento', 10));
$documento = mb_substr(normalizarDocumento($_POST['documento'] ?? ''), 0, 20, 'UTF-8');
$nacionalidad = $texto('nacionalidad', 60);
$fechaNacimiento = fechaYmdONull($_POST['fecha_nacimiento'] ?? '');
$telefono = $texto('telefono', 30);
$email = $texto('email', 150);
$carnetNumero = mb_substr(normalizarDocumento($_POST['carnet_numero'] ?? ''), 0, 30, 'UTF-8');
$carnetExpedicion = fechaYmdONull($_POST['carnet_fecha_expedicion'] ?? '');
$carnetCaducidad = fechaYmdONull($_POST['carnet_fecha_caducidad'] ?? '');
$principal = !empty($_POST['principal']) ? 1 : 0;
$activo = !empty($_POST['activo']) ? 1 : 0;
$obs = trim((string)($_POST['obs'] ?? ''));

$tiposCarnet = $_POST['carnet_tipo'] ?? [];
if (!is_array($tiposCarnet)) {
    $tiposCarnet = explode(',', (string)$tiposCarnet);
}
$tiposCarnet = array_values(array_intersect(TIPOS_CARNET, array_map('strtoupper', array_map('trim', $tiposCarnet))));
$carnetTipo = implode(',', $tiposCarnet);

// --- Validación -------------------------------------------------------------
if ($nombre === '' || $apellidos === '') {
    responder(false, 'El nombre y los apellidos del conductor son obligatorios.');
}
if (!in_array($tipoDocumento, TIPOS_DOCUMENTO_CONDUCTOR, true)) {
    responder(false, 'Tipo de documento no válido.');
}
if ($documento === '') {
    responder(false, 'El número de documento del conductor es obligatorio.');
}
if (!documentoIdentidadValido($tipoDocumento, $documento)) {
    responder(false, "El $tipoDocumento $documento no es válido: revise los números y la letra.");
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responder(false, 'El email del conductor no es válido.');
}
if ($fechaNacimiento !== null && $fechaNacimiento > date('Y-m-d')) {
    responder(false, 'La fecha de nacimiento no puede ser futura.');
}
if ($carnetExpedicion !== null && $carnetExpedicion > date('Y-m-d')) {
    responder(false, 'La fecha de expedición del carné no puede ser futura.');
}
if ($carnetExpedicion !== null && $fechaNacimiento !== null && $carnetExpedicion <= $fechaNacimiento) {
    responder(false, 'La fecha de expedición del carné debe ser posterior a la de nacimiento.');
}
if ($carnetExpedicion !== null && $carnetCaducidad !== null && $carnetCaducidad <= $carnetExpedicion) {
    responder(false, 'La fecha de caducidad del carné debe ser posterior a la de expedición.');
}

// Mismo documento dos veces en el mismo cliente.
$stmt = $conex->prepare(
    "SELECT 1 FROM clientes_conductores WHERE codigo_cliente = ? AND documento = ? AND id_conductor <> ?"
);
$stmt->bind_param('isi', $idCliente, $documento, $idConductor);
$stmt->execute();
if ($stmt->get_result()->fetch_row()) {
    responder(false, "Este cliente ya tiene un conductor con el documento $documento.");
}

// El primer conductor activo del cliente es el principal aunque no se marque.
if (!$principal && $activo) {
    $stmt = $conex->prepare(
        "SELECT 1 FROM clientes_conductores WHERE codigo_cliente = ? AND principal = 1 AND id_conductor <> ?"
    );
    $stmt->bind_param('ii', $idCliente, $idConductor);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        $principal = 1;
    }
}
if (!$activo) {
    $principal = 0; // un conductor dado de baja no puede ser el principal
}

// --- Guardar ----------------------------------------------------------------
$conex->begin_transaction();
try {
    if ($principal) {
        $stmt = $conex->prepare("UPDATE clientes_conductores SET principal = 0 WHERE codigo_cliente = ? AND id_conductor <> ?");
        $stmt->bind_param('ii', $idCliente, $idConductor);
        $stmt->execute();
    }

    if ($idConductor > 0) {
        $stmt = $conex->prepare(
            "UPDATE clientes_conductores SET
                nombre = ?, apellidos = ?, tipo_documento = ?, documento = ?, nacionalidad = ?,
                fecha_nacimiento = ?, telefono = ?, email = ?, carnet_numero = ?, carnet_tipo = ?,
                carnet_fecha_expedicion = ?, carnet_fecha_caducidad = ?, principal = ?, activo = ?, obs = ?
              WHERE id_conductor = ? AND codigo_cliente = ?"
        );
        $stmt->bind_param(
            'ssssssssssssiisii',
            $nombre, $apellidos, $tipoDocumento, $documento, $nacionalidad,
            $fechaNacimiento, $telefono, $email, $carnetNumero, $carnetTipo,
            $carnetExpedicion, $carnetCaducidad, $principal, $activo, $obs,
            $idConductor, $idCliente
        );
        $stmt->execute();
        $mensaje = 'Conductor actualizado correctamente.';
    } else {
        $stmt = $conex->prepare(
            "INSERT INTO clientes_conductores
                (codigo_cliente, nombre, apellidos, tipo_documento, documento, nacionalidad, fecha_nacimiento,
                 telefono, email, carnet_numero, carnet_tipo, carnet_fecha_expedicion, carnet_fecha_caducidad,
                 principal, activo, obs)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'issssssssssssiis',
            $idCliente, $nombre, $apellidos, $tipoDocumento, $documento, $nacionalidad, $fechaNacimiento,
            $telefono, $email, $carnetNumero, $carnetTipo, $carnetExpedicion, $carnetCaducidad,
            $principal, $activo, $obs
        );
        $stmt->execute();
        $idConductor = (int)$conex->insert_id;
        $mensaje = 'Conductor añadido correctamente.';
    }
    $conex->commit();
} catch (mysqli_sql_exception $e) {
    $conex->rollback();
    error_log('guardar_conductor: ' . $e->getMessage());
    responder(false, 'No se pudo guardar el conductor.');
}

responder(true, $mensaje, ['id_conductor' => $idConductor]);
