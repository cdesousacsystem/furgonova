<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";

mysqli_set_charset($conex, "utf8");
//si viene vacio id_vendedor poner ""
if (empty($_POST['id_vendedor'])) {
    $_POST['id_vendedor'] = "";
}
$values = [
    'numeroBorrador' => $_POST['numero_borrador'],
    'cliente' => $_POST['nombreCliente'],
    'codigoCliente' => $_POST['codigo_cliente'],
    'fecha' => $_POST['fecha'],
    'iva' => $_POST['iva'],
    'cif' => $_POST['cif'],
    'telefono' => $_POST['telefono'],
    'vendedor' => $_POST['id_vendedor'],
    'forma_pago' => $_POST['forma_pago'],
    'estado' => $_POST['estado'],
    'confirmar_pedido' => $_POST['codigo_contratante'],
    'materiales' => $_POST['materiales'],
    'total_recargos' => $_POST['total_recargos'],
    'valor_cobrado' => $_POST['valor_cobrado'],
    'descuento' => $_POST['descuento'],
    'base_imponible' => $_POST['base_imponible'],
    'total_iva' => $_POST['total_iva'],
    'total_pagar' => $_POST['total_pagar'],
    'valorar' => $_POST['valorar'],
];

//COMPROBAMOS SI EL ULTIMO NUMERO SIGUE SIENDO EL MISMO ANTES DE INSERTAR
$sqlUltimoNumero = "SELECT numero_borrador FROM facturas ORDER BY numero_borrador DESC LIMIT 1";
$resultadoUltimoNumero = $conex->query($sqlUltimoNumero);
$filaUltimoNumero = $resultadoUltimoNumero->fetch_assoc();
$ultimoNumero = $filaUltimoNumero['numero_borrador'] + 1;

if ($ultimoNumero != $values['numeroBorrador']) {
    $values['numeroBorrador'] = $ultimoNumero;
}
//si cliente o iva vienen vacios, no se puede crear el presupuesto
if (empty($values['cliente']) || !isset($values['iva'])) {
    echo json_encode(['success' => false]);
} else {
    // Construimos la consulta SQL
    $sql = "INSERT INTO facturas (
        numero_factura,
        numero_borrador,
        estado,
        fecha,
        codigo_cliente,
        forma_pago,
        id_vendedor,
        iva,
        id_general,
        vmat,
        valor_cobrado,
        dto,
        vbase,
        viva,
        total,
        valorar,
        codigo_contratante
    ) VALUES (
        '0',
        '{$values['numeroBorrador']}',
        '{$values['estado']}',
        '{$values['fecha']}',
        '{$values['codigoCliente']}',
        '{$values['forma_pago']}',
        '{$values['vendedor']}',
        '{$values['iva']}',
        '" . $_SESSION['id_general'] . "',
        '{$values['materiales']}',
        '{$values['valor_cobrado']}',
        '{$values['descuento']}',
        '{$values['base_imponible']}',
        '{$values['total_iva']}',
        '{$values['total_pagar']}',
        '{$values['valorar']}',
        '{$values['confirmar_pedido']}'
    )";
    $resultInsertar = $conex->query($sql);
    if ($resultInsertar) {
        // Obtener el ID del último registro insertado
        $ultimoId = strval(mysqli_insert_id($conex));
    }else{
        $ultimoId = 0;
    }

	if ($resultInsertar) {
	    recalcularDeudaPaciente($conex, $values['codigoCliente']);
	    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
    } else {
        echo json_encode(['success' => false, 'error' => $conex->error]);
    }
} 
