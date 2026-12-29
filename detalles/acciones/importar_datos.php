<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$tipo = $_POST['tipo'];
$id_documento = $_POST['id_documento'];
$documento_importar = $_POST['documento_importar'];
$numero_importar = $_POST['numero_importar'];
$total_nuevo = 0;

switch ($documento_importar) {
    case 'albaran':
        $bd_origen = "albaranes";
        $bdet_origen = "albaranes_det";
        $idbd_origen = "id_albaran";
        $numbd_origen = "numero_albaran";
        $idbdet_origen = "id_albaran_det";
        break;
    case 'factura':
        $bd_origen = "facturas";
        $bdet_origen = "facturas_det";
        $idbd_origen = "id_factura";
        $numbd_origen = "numero_factura";
        $idbdet_origen = "id_factura_det";
        break;
    case 'presupuesto':
        $bd_origen = "presupuestos";
        $bdet_origen = "presupuestos_det";
        $idbd_origen = "id_presupuesto";
        $numbd_origen = "numero_presupuesto";
        $idbdet_origen = "id_presupuesto_det";
        break;
}

switch ($tipo) {
    case 'albaran':
        $bd_destino = "albaranes";
        $bdet_destino = "albaranes_det";
        $idbd_destino = "id_albaran";
        $numbd_destino = "numero_albaran";
        $idbdet_destino = "id_albaran_det";
        $sql_ultimo_numero = "SELECT numero_albaran FROM albaranes WHERE albaranes.numero_albaran < 200000 AND antiguedad != 's' AND id_general = '1' ORDER BY numero_albaran DESC LIMIT 1";
        break;
    case 'factura':
        $bd_destino = "facturas";
        $bdet_destino = "facturas_det";
        $idbd_destino = "id_factura";
        $numbd_destino = "numero_borrador";
        $idbdet_destino = "id_factura_det";
        $sql_ultimo_numero = "SELECT numero_borrador FROM facturas ORDER BY numero_borrador DESC LIMIT 1";
        break;
    case 'presupuesto':
        $bd_destino = "presupuestos";
        $bdet_destino = "presupuestos_det";
        $idbd_destino = "id_presupuesto";
        $numbd_destino = "numero_presupuesto";
        $idbdet_destino = "id_presupuesto_det";
        $sql_ultimo_numero = "SELECT numero_presupuesto FROM presupuestos ORDER BY numero_presupuesto DESC LIMIT 1";
        break;
    case 'propuestas_tratamiento':
        $bd_destino = "propuestas_tratamiento";
        $bdet_destino = "propuestas_tratamiento_det";
        $idbd_destino = "id_plan_tratamiento";
        $numbd_destino = "numero_plan_tratamiento";
        $idbdet_destino = "id_plan_tratamiento_det";
        $sql_ultimo_numero = "SELECT numero_plan_tratamiento FROM propuestas_tratamiento ORDER BY numero_plan_tratamiento DESC LIMIT 1";
        break;
}

$sql_origen = "SELECT * FROM $bd_origen WHERE $numbd_origen = '$numero_importar'";
$result_origen = mysqli_query($conex, $sql_origen);
if (mysqli_num_rows($result_origen) > 0) {
    $fila = mysqli_fetch_array($result_origen);
    $fecha = date('Y-m-d');
    $id = $fila[$idbd_origen];
    $codigo_cliente = $fila['codigo_cliente'];
    $forma_pago = $fila['forma_pago'];
    $id_vendedor = $_SESSION['login_id'];
    $iva = $fila['iva'];
    $ejercicio_contable = date('Y');
    $estado = "abierto";
    $notas = $fila['notas'];
    $valorar = $fila['valorar'];
    $despla = $fila['despla'];
    $total = $fila['total'];
    $id_general = $fila['id_general'];
    $cdespla = $fila['cdespla'];
    $vdespla = $fila['vdespla'];
    $nada = $fila['nada'];
    $recargos_texto = $fila['recargos_texto'];
    $recargos_valor = $fila['recargos_valor'];
    $valor_cobrado = $fila['valor_cobrado'];
    $vmat = $fila['vmat'];
    $vdto = $fila['vdto'];
    $viva = $fila['viva'];
    $vbase = $fila['vbase'];

    $resultadoUltimoNumero = mysqli_query($conex, $sql_ultimo_numero);
    $filaUltimoNumero = $resultadoUltimoNumero->fetch_assoc();
    $ultimoNumero = $filaUltimoNumero[$numbd_destino] + 1;

    if ($id_documento == 0) {
        $sql_insertar = "
        INSERT INTO $bd_destino (
                           $numbd_destino,
                           fecha,
                           codigo_cliente,
                           forma_pago,
                           id_vendedor,
                           iva,
                           ejercicio_contable,
                           estado,
                           notas,
                           valorar,
                           despla,
                           total,
                           id_general,
                           cdespla,
                           vdespla,
                           nada,
                           recargos_texto,
                           recargos_valor,
                           valor_cobrado,
                           vmat,
                           vdto,
                           viva,
                           vbase
        ) VALUES (
                  '$ultimoNumero',
                  '$fecha',
                  '$codigo_cliente',
                  '$forma_pago',
                  '$id_vendedor',
                  '$iva',
                  '$ejercicio_contable',
                  '$estado',
                  '$notas',
                  '$valorar',
                  '$despla',
                  '$total',
                  '$id_general',
                  '$cdespla',
                  '$vdespla',
                  '$nada',
                  '$recargos_texto',
                  '$recargos_valor',
                  '$valor_cobrado',
                  '$vmat',
                  '$vdto',
                  '$viva',
                  '$vbase'
        )";
        $resultado_insertar = mysqli_query($conex, $sql_insertar);
    } else {
        $resultado_insertar = true;
    }
    if ($resultado_insertar) {
        if ($id_documento == 0) {
            $id_nuevo = mysqli_insert_id($conex);
            $nueva_ventana = true;
        } else {
            $id_nuevo = $id_documento;
            $nueva_ventana = false;
        }

        $sql_detalles = "SELECT * FROM $bdet_origen WHERE $idbd_origen = '$id' ORDER BY $idbdet_origen ASC";
        $result_detalles = mysqli_query($conex, $sql_detalles);
        while ($fila_detalles = mysqli_fetch_array($result_detalles)) {
            $pvp1 = $fila_detalles['precio_uni'];
            $dto = $fila_detalles['dto'];
            $precio_con_dto = $pvp1 * (1 - ($dto / 100));

            $importe = $precio_con_dto * $fila_detalles['cantidad'];
            $total_nuevo += $importe;

            $sql_insertar_detalle = "INSERT INTO $bdet_destino (
                   $idbd_destino,
                   id_articulo,
                   codigo_articulo,
                   lote,
                   descripcion,
                   coste,
                   univen,
                   cantidad,
                   precio_uni,
                   dto,
                   importe,
                   iva,
                   fabricante,
                   codigo_fabricante,
                   quitar,
                   linea,
                   lorigen,
                   idorigen
                ) VALUES (
                          '$id_nuevo',
                          '" . $fila_detalles['id_articulo'] . "',
                          '" . $fila_detalles['codigo_articulo'] . "',
                          '" . $fila_detalles['lote'] . "',
                          '" . $fila_detalles['descripcion'] . "',
                          '" . $fila_detalles['coste'] . "',
                          '" . $fila_detalles['univen'] . "',
                          '" . $fila_detalles['cantidad'] . "',
                          '$pvp1',
                          '$dto',
                          '$importe',
                          '$iva',
                          '" . $fila_detalles['fabricante'] . "',
                          '" . $fila_detalles['codigo_fabricante'] . "',
                          '" . $fila_detalles['quitar'] . "',
                          '" . $fila_detalles['linea'] . "',
                          '" . $fila_detalles['lorigen'] . "',
                          '" . $fila_detalles['idorigen'] . "'
                )";
            $resultado_insertar_detalle = mysqli_query($conex, $sql_insertar_detalle);

        }

        $total_con_iva = $total_nuevo * (1 + ($iva / 100));

        $sqlTotal = "UPDATE $bd_destino SET total='$total_con_iva' WHERE $idbd_destino='$id_nuevo'";
        $resTotal = mysqli_query($conex, $sqlTotal);

        if ($resultado_insertar_detalle && $resTotal) {
            echo json_encode(['success' => true, 'id' => $id_nuevo, 'tipo' => $tipo, 'nueva_ventana' => $nueva_ventana]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Algo ha salido mal.']);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No existe un documento con ese número.']);
}
