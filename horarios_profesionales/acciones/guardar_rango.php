<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/horarios_citas.php";

header('Content-Type: application/json; charset=utf-8');
mysqli_set_charset($conex, "utf8");
asegurarTablaUsuariosHorariosRangos($conex);

function responderRango($success, $message, $extra = array())
{
    echo json_encode(array_merge(array("success" => $success, "message" => $message), $extra));
    exit;
}

function moverFechaRango($fecha, $dias)
{
    $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
    if (!$fechaObj) {
        return $fecha;
    }

    $fechaObj->modify(($dias > 0 ? '+' : '') . $dias . ' day');
    return $fechaObj->format('Y-m-d');
}

function diasSolapadosRango($fechaInicio, $fechaFin, $rango)
{
    $inicioSolape = max($fechaInicio, $rango['fecha_inicio']);
    $finSolape = min($fechaFin, $rango['fecha_fin']);
    if ($inicioSolape > $finSolape) {
        return 0;
    }

    $inicioObj = DateTime::createFromFormat('Y-m-d', $inicioSolape);
    $finObj = DateTime::createFromFormat('Y-m-d', $finSolape);
    return $inicioObj->diff($finObj)->days + 1;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$idUsuario = isset($_POST['id_usuario']) ? intval($_POST['id_usuario']) : 0;
$idHorario = isset($_POST['id_horario']) ? intval($_POST['id_horario']) : 0;
$fechaInicio = isset($_POST['fecha_inicio']) ? trim($_POST['fecha_inicio']) : '';
$fechaFin = isset($_POST['fecha_fin']) ? trim($_POST['fecha_fin']) : '';

if ($idUsuario <= 0 || $idHorario <= 0 || $fechaInicio === '' || $fechaFin === '') {
    responderRango(false, "Debe indicar profesional, horario, fecha de inicio y fecha de fin.");
}

if (!fechaHorarioRangoValida($fechaInicio) || !fechaHorarioRangoValida($fechaFin)) {
    responderRango(false, "Las fechas no tienen un formato valido.");
}

if ($fechaFin < $fechaInicio) {
    responderRango(false, "La fecha fin no puede ser menor que la fecha inicio.");
}

$stmtUsuario = $conex->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ? LIMIT 1");
$stmtUsuario->bind_param("i", $idUsuario);
$stmtUsuario->execute();
if ($stmtUsuario->get_result()->num_rows === 0) {
    responderRango(false, "El profesional seleccionado no existe.");
}
$stmtUsuario->close();

$stmtHorario = $conex->prepare("SELECT id FROM horarios WHERE id = ? LIMIT 1");
$stmtHorario->bind_param("i", $idHorario);
$stmtHorario->execute();
if ($stmtHorario->get_result()->num_rows === 0) {
    responderRango(false, "El horario seleccionado no existe.");
}
$stmtHorario->close();

$fechasAjustadas = false;
for ($i = 0; $i < 10; $i++) {
    $solapamientos = obtenerSolapamientosHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $id);
    if (empty($solapamientos)) {
        break;
    }

    $ajustadoEnIteracion = false;
    foreach ($solapamientos as $solapamiento) {
        $diasSolapados = diasSolapadosRango($fechaInicio, $fechaFin, $solapamiento);

        if ($diasSolapados === 1 && $fechaInicio === $solapamiento['fecha_fin']) {
            $fechaInicio = moverFechaRango($fechaInicio, 1);
            $fechasAjustadas = true;
            $ajustadoEnIteracion = true;
        } elseif ($diasSolapados === 1 && $fechaFin === $solapamiento['fecha_inicio']) {
            $fechaFin = moverFechaRango($fechaFin, -1);
            $fechasAjustadas = true;
            $ajustadoEnIteracion = true;
        } else {
            responderRango(false, "El rango se solapa con otro existente (" . $solapamiento['fecha_inicio'] . " - " . $solapamiento['fecha_fin'] . ").");
        }

        if ($fechaFin < $fechaInicio) {
            responderRango(false, "El ajuste automatico de fecha frontera deja el rango sin dias disponibles.");
        }

        break;
    }

    if (!$ajustadoEnIteracion) {
        break;
    }
}

$solapamiento = existeSolapamientoHorarioRango($conex, $idUsuario, $fechaInicio, $fechaFin, $id);
if ($solapamiento) {
    responderRango(false, "El rango se solapa con otro existente (" . $solapamiento['fecha_inicio'] . " - " . $solapamiento['fecha_fin'] . ").");
}

if ($id > 0) {
    $sql = "UPDATE usuarios_horarios_rangos
            SET id_usuario = ?, id_horario = ?, fecha_inicio = ?, fecha_fin = ?, updated_at = NOW()
            WHERE id = ? AND activo = 1";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("iissi", $idUsuario, $idHorario, $fechaInicio, $fechaFin, $id);
    $ok = $stmt->execute();
    $stmt->close();
    $mensaje = $ok ? "Rango actualizado correctamente." : "No se ha podido actualizar el rango.";
    if ($ok && $fechasAjustadas) {
        $mensaje .= " Se ajusto automaticamente a " . $fechaInicio . " - " . $fechaFin . " para evitar fecha frontera.";
    }
    responderRango($ok, $mensaje, array("fecha_inicio" => $fechaInicio, "fecha_fin" => $fechaFin));
}

$sql = "INSERT INTO usuarios_horarios_rangos (id_usuario, id_horario, fecha_inicio, fecha_fin, activo, created_at, updated_at)
        VALUES (?, ?, ?, ?, 1, NOW(), NOW())";
$stmt = $conex->prepare($sql);
$stmt->bind_param("iiss", $idUsuario, $idHorario, $fechaInicio, $fechaFin);
$ok = $stmt->execute();
$nuevoId = $ok ? $stmt->insert_id : 0;
$stmt->close();

$mensaje = $ok ? "Rango guardado correctamente." : "No se ha podido guardar el rango.";
if ($ok && $fechasAjustadas) {
    $mensaje .= " Se ajusto automaticamente a " . $fechaInicio . " - " . $fechaFin . " para evitar fecha frontera.";
}

responderRango($ok, $mensaje, array("id" => $nuevoId, "fecha_inicio" => $fechaInicio, "fecha_fin" => $fechaFin));
