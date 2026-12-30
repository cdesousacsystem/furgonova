<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/validaciones.php";
requerirAlgunPermiso(['ver_submenu_clientes_listado-de-clientes', 'crear_reserva', 'editar_reserva']);

header('Content-Type: application/json; charset=utf-8');

/** Días antes de la caducidad del carné en los que se avisa. */
const DIAS_AVISO_CADUCIDAD_CARNET = 60;

// ?id_cliente=N  [&activos=1: solo los activos, para elegir el conductor de una reserva]
$idCliente = (int)($_REQUEST['id_cliente'] ?? 0);
$soloActivos = !empty($_REQUEST['activos']) ? 'AND activo = 1' : '';
if ($idCliente <= 0) {
    echo json_encode(['success' => false, 'message' => 'Cliente no válido.']);
    exit;
}

$stmt = $conex->prepare(
    "SELECT id_conductor, codigo_cliente, nombre, apellidos, tipo_documento, documento, nacionalidad,
            fecha_nacimiento, telefono, email, carnet_numero, carnet_tipo, carnet_fecha_expedicion,
            carnet_fecha_caducidad, principal, activo, obs
       FROM clientes_conductores
      WHERE codigo_cliente = ? $soloActivos
   ORDER BY principal DESC, activo DESC, nombre, apellidos"
);
$stmt->bind_param('i', $idCliente);
$stmt->execute();
$resultado = $stmt->get_result();

$hoy = new DateTime('today');
$conductores = [];
while ($fila = $resultado->fetch_assoc()) {
    $fila['id_conductor'] = (int)$fila['id_conductor'];
    $fila['principal'] = (int)$fila['principal'];
    $fila['activo'] = (int)$fila['activo'];
    $fila['edad'] = aniosDesde($fila['fecha_nacimiento']);
    $fila['antiguedad_carnet'] = aniosDesde($fila['carnet_fecha_expedicion']);

    // Estado del carné: sin_datos | caducado | caduca_pronto | vigente
    $estado = 'sin_datos';
    $diasParaCaducar = null;
    if ($fila['carnet_fecha_caducidad'] !== null) {
        $caducidad = new DateTime($fila['carnet_fecha_caducidad']);
        $diasParaCaducar = (int)$hoy->diff($caducidad)->format('%r%a');
        if ($diasParaCaducar < 0) {
            $estado = 'caducado';
        } elseif ($diasParaCaducar <= DIAS_AVISO_CADUCIDAD_CARNET) {
            $estado = 'caduca_pronto';
        } else {
            $estado = 'vigente';
        }
    }
    $fila['estado_carnet'] = $estado;
    $fila['dias_para_caducar'] = $diasParaCaducar;
    $conductores[] = $fila;
}

echo json_encode(['success' => true, 'data' => $conductores]);
