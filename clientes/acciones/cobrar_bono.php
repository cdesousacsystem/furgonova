<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

$id_bono_cliente = isset($_POST["id_bono"]) ? (int)$_POST["id_bono"] : 0;
$id_cliente = isset($_POST["id_cliente"]) ? (int)$_POST["id_cliente"] : 0;

if ($id_bono_cliente <= 0 || $id_cliente <= 0) {
    echo json_encode(["success" => false, "message" => "Datos del bono incompletos."]);
    exit;
}

$sqlBonoCliente = "
    SELECT cb.*, b.nombre AS nombre_bono, b.pvp, a.codigo_articulo, a.descripcion1
    FROM clientes_bonos cb
    INNER JOIN bonos b ON b.id = cb.id_bono
    LEFT JOIN articulos a ON a.id_articulo = cb.id_tratamiento
    WHERE cb.id = '$id_bono_cliente'
      AND (cb.codigo_cliente = '$id_cliente' OR cb.compartido_con = '$id_cliente')
    LIMIT 1
";
$resultadoBonoCliente = mysqli_query($conex, $sqlBonoCliente);
$filaBonoCliente = $resultadoBonoCliente ? mysqli_fetch_array($resultadoBonoCliente) : null;

if (!$filaBonoCliente) {
    echo json_encode(["success" => false, "message" => "No se ha encontrado el bono del cliente."]);
    exit;
}

$id_bono = (int)$filaBonoCliente["id_bono"];
$codigo_cliente_cobro = (int)$filaBonoCliente["codigo_cliente"];
$pvp_bono = (float)$filaBonoCliente["pvp"];

if (($filaBonoCliente["cobrado"] ?? 'n') == 's' && (int)($filaBonoCliente["id_cobro"] ?? 0) > 0) {
    echo json_encode([
        "success" => true,
        "message" => "El bono ya tiene un cobro generado.",
        "id_cobro" => (int)$filaBonoCliente["id_cobro"],
        "id_cliente" => $codigo_cliente_cobro
    ]);
    exit;
}

$sqlLineasBono = "SELECT COUNT(*) AS total_lineas FROM bonos_det WHERE id_bono = '$id_bono'";
$resultadoLineasBono = mysqli_query($conex, $sqlLineasBono);
$filaLineasBono = $resultadoLineasBono ? mysqli_fetch_array($resultadoLineasBono) : null;
$total_lineas_bono = max(1, (int)($filaLineasBono["total_lineas"] ?? 1));
$importe_bono = round($pvp_bono, 2);

$sqlIdsBonoCliente = "SELECT id FROM clientes_bonos WHERE codigo_cliente = '$codigo_cliente_cobro' AND id_bono = '$id_bono' ORDER BY id ASC";
$resultadoIdsBonoCliente = mysqli_query($conex, $sqlIdsBonoCliente);
$ids_bono_cliente = [];
while ($filaIdBonoCliente = $resultadoIdsBonoCliente ? mysqli_fetch_array($resultadoIdsBonoCliente) : null) {
    $ids_bono_cliente[] = (int)$filaIdBonoCliente["id"];
}

$posicion_bono_cliente = array_search($id_bono_cliente, $ids_bono_cliente);
$indice_grupo_bono = $posicion_bono_cliente === false ? 0 : (int)floor($posicion_bono_cliente / $total_lineas_bono);
$id_origen_bono = $ids_bono_cliente[$indice_grupo_bono * $total_lineas_bono] ?? $id_bono_cliente;
$ids_grupo_bono = array_slice($ids_bono_cliente, $indice_grupo_bono * $total_lineas_bono, $total_lineas_bono);
if (count($ids_grupo_bono) === 0) {
    $ids_grupo_bono = [$id_bono_cliente];
}
$ids_grupo_bono_sql = implode(",", array_map("intval", $ids_grupo_bono));
$origen = "b_" . $id_origen_bono;

$sqlCobroExistente = "SELECT id_cobro FROM cobros WHERE origen = '$origen' LIMIT 1";
$resultadoCobroExistente = mysqli_query($conex, $sqlCobroExistente);
$filaCobroExistente = $resultadoCobroExistente ? mysqli_fetch_array($resultadoCobroExistente) : null;
if ($filaCobroExistente && !empty($filaCobroExistente["id_cobro"])) {
    $id_cobro_existente = (int)$filaCobroExistente["id_cobro"];
    mysqli_query($conex, "UPDATE clientes_bonos SET cobrado = 's', id_cobro = '$id_cobro_existente' WHERE id IN ($ids_grupo_bono_sql)");

    echo json_encode([
        "success" => true,
        "message" => "El bono ya tiene un cobro generado.",
        "id_cobro" => $id_cobro_existente,
        "id_cliente" => $codigo_cliente_cobro
    ]);
    exit;
}

if ($importe_bono <= 0) {
    echo json_encode(["success" => false, "message" => "El bono no tiene PVP configurado."]);
    exit;
}

$fecha = date("Y-m-d");
$id_general = isset($_SESSION["id_general"]) ? (int)$_SESSION["id_general"] : 1;
$id_vendedor = isset($_SESSION["login_id"]) ? (int)$_SESSION["login_id"] : 0;

$sqlNumero = mysqli_query($conex, "SELECT numero_cobro FROM cobros WHERE id_general='$id_general' ORDER BY numero_cobro DESC LIMIT 1");
$filaNumero = $sqlNumero ? mysqli_fetch_array($sqlNumero) : null;
$numero_cobro = (int)($filaNumero["numero_cobro"] ?? 0) + 1;

mysqli_begin_transaction($conex);

$sqlInsertCobro = "
    INSERT INTO cobros (
        origen,
        numero_cobro,
        codigo_cliente,
        tipo_dato_fact,
        id_general,
        iva,
        fecha,
        estado,
        total,
        id_vendedor,
        valorar,
        vmat,
        vbase
    ) VALUES (
        '$origen',
        '$numero_cobro',
        '$codigo_cliente_cobro',
        'c',
        '$id_general',
        '0.00',
        '$fecha',
        'abierto',
        '$importe_bono',
        '$id_vendedor',
        'si',
        '$importe_bono',
        '$importe_bono'
    )
";
$resultadoInsertCobro = mysqli_query($conex, $sqlInsertCobro);
$id_cobro = mysqli_insert_id($conex);

$descripcion = mysqli_real_escape_string($conex, "Bono: " . $filaBonoCliente["nombre_bono"]);
$id_articulo = (int)$filaBonoCliente["id_tratamiento"];
$codigo_articulo = mysqli_real_escape_string($conex, $filaBonoCliente["codigo_articulo"] ?? "");

$sqlInsertDetalle = "
    INSERT INTO cobros_det (
        id_cobro,
        id_articulo,
        codigo_articulo,
        descripcion,
        univen,
        cantidad,
        precio_uni,
        dto,
        importe,
        iva
    ) VALUES (
        '$id_cobro',
        '$id_articulo',
        '$codigo_articulo',
        '$descripcion',
        '1',
        '1',
        '$importe_bono',
        '0',
        '$importe_bono',
        '0.00'
    )
";
$resultadoInsertDetalle = $resultadoInsertCobro ? mysqli_query($conex, $sqlInsertDetalle) : false;
$resultadoUpdateBono = $resultadoInsertDetalle ? mysqli_query($conex, "UPDATE clientes_bonos SET cobrado = 's', id_cobro = '$id_cobro' WHERE id IN ($ids_grupo_bono_sql)") : false;

if ($resultadoInsertCobro && $resultadoInsertDetalle && $resultadoUpdateBono) {
    recalcularDeudaPaciente($conex, $codigo_cliente_cobro);
    mysqli_commit($conex);

    echo json_encode([
        "success" => true,
        "message" => "Cobro generado correctamente.",
        "id_cobro" => $id_cobro,
        "id_cliente" => $codigo_cliente_cobro
    ]);
} else {
    mysqli_rollback($conex);
    echo json_encode([
        "success" => false,
        "message" => "Error al generar el cobro del bono: " . mysqli_error($conex)
    ]);
}
?>
