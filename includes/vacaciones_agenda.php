<?php

// Fechas inclusivas; una anulacion pendiente conserva el bloqueo.
function usuarioEnVacaciones($conex, $idUsuario, $fecha)
{
    $idUsuario = (int) $idUsuario;
    $stmt = $conex->prepare("SELECT id FROM vacaciones
        WHERE id_usuario = ? AND estado IN ('confirmada', 'pendiente_a')
        AND fecha_inicio <= ? AND fecha_fin >= ? LIMIT 1");
    if (!$stmt) {
        throw new RuntimeException('No se han podido comprobar las vacaciones.');
    }
    $stmt->bind_param('iss', $idUsuario, $fecha, $fecha);
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('No se han podido comprobar las vacaciones.');
    }
    $resultado = $stmt->get_result();
    $bloqueado = $resultado->num_rows > 0;
    $stmt->close();
    return $bloqueado;
}