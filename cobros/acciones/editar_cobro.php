<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
//alerta de errores
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
function swapCommasAndDots($value)
{
    $value = str_replace(',', '', $value);
    return $value;
}

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";
require_once __DIR__ . "/../../includes/deudas_clientes.php";
//control de errores

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");
$values = [
    'id_cobro' => $_POST['id_cobro'] ?? '',
    'numeroCobro' => $_POST['numero_cobro'] ?? '',
    'cliente' => $_POST['nombre_cliente'] ?? '',
    'codigoCliente' => $_POST['codigo_cliente'] ?? '',
    'fecha' => $_POST['fecha'] ?? '',
    'iva' => $_POST['iva'] ?? '',
    'cif' => $_POST['cif'] ?? '',
    'telefono' => $_POST['telefono'] ?? '',
    'vendedor' => $_POST['id_vendedor'] ?? '',
    'forma_pago' => $_POST['forma_pago'] ?? '',
    'estado' => $_POST['estado'] ?? '',
    'valorar_presupuesto' => $_POST['valorar'] ?? '',
    'confirmar_pedido' => $_POST['codigo_contratante'] ?? '',
    'materiales' => $_POST['materiales'] ?? '',
    'total_recargos' => $_POST['total_recargos'] ?? '',
    'valor_cobrado' => $_POST['valor_cobrado'] ?? '',
    'descuento' => $_POST['descuento'] ?? '',
    'base_imponible' => $_POST['base_imponible_e'] ?? '',
    'total_iva' => $_POST['total_iva'] ?? '',
    'total_pagar' => $_POST['total_pagar'] ?? '',
    'valorar' => $_POST['valorar'] ?? '',
    'fecha_acuerdo' => $_POST['fecha_acuerdo'] ?? '0000-00-00',
    'fecha_acuerdo2' => $_POST['fecha_acuerdo2'] ?? '0000-00-00',
    'texto_legal' => $_POST['texto_legal'] ?? ''
];

// Aplica la función a los valores necesarios
$values['total_pagar'] = swapCommasAndDots($_POST['total_pagar']);
$values['base_imponible'] = swapCommasAndDots($_POST['base_imponible_e']);
$values['total_iva'] = swapCommasAndDots($_POST['total_iva']);
$values['descuento'] = swapCommasAndDots($_POST['descuento']);
$values['valor_cobrado'] = swapCommasAndDots($_POST['valor_cobrado']);
$values['total_recargos'] = swapCommasAndDots($_POST['total_recargos']);
$values['materiales'] = swapCommasAndDots($_POST['materiales']);


$detalles = json_decode($_REQUEST["detalles"]);
if ($values['codigoCliente'] === "" || $values['iva'] === "" || $values['cif'] === "") {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios']);
} else {
    $sql = "UPDATE cobros SET
                numero_cobro = '{$values['numeroCobro']}',
                estado = '{$values['estado']}',
                fecha = '{$values['fecha']}',
                codigo_cliente = '{$values['codigoCliente']}',
                forma_pago = '{$values['forma_pago']}',
                id_vendedor = '{$values['vendedor']}',
                iva = '{$values['iva']}',
                id_general = '" . $_SESSION['id_general'] . "',
                vmat = '{$values['materiales']}',
                valor_cobrado = '{$values['valor_cobrado']}',
                vdto = '{$values['descuento']}',
                vbase = '{$values['base_imponible']}',
                viva = '{$values['total_iva']}',
                total = '{$values['total_pagar']}',
                valorar = '{$values['valorar']}',
                recargos_valor = '{$values['total_recargos']}',
                codigo_contratante = '{$values['confirmar_pedido']}',
                fecha_acuerdo = '{$values['fecha_acuerdo']}',
                fecha_acuerdo2 = '{$values['fecha_acuerdo2']}',
                texto_legal = '{$values['texto_legal']}',
                codigo_organo_gestor = '{$_POST['codigo_organo_gestor']}',
                codigo_unidad_tramitadora = '{$_POST['codigo_unidad_tramitadora']}',
                codigo_oficina_contable = '{$_POST['codigo_oficina_contable']}',
                nombre_organo_gestor = '{$_POST['nombre_organo_gestor']}',
                nombre_unidad_tramitadora = '{$_POST['nombre_unidad_tramitadora']}',
                nombre_oficina_contable = '{$_POST['nombre_oficina_contable']}'
            WHERE id_cobro = '{$values['id_cobro']}'";
    $resultActualizar = $conex->query($sql);

    if ($resultActualizar) {
        recalcularDeudaPaciente($conex, $values['codigoCliente']);
        echo json_encode(['success' => true, 'estado' => $values['estado'], 'id_cobro' => $values['id_cobro']]);
    } else {
        echo json_encode(['success' => false, 'error' => $conex->error]);
    }
}

