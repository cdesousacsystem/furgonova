<?php require_once __DIR__ . '/../includes/auth_ajax.php';
//alerta de errores

require_once "../includes/conex.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$idCobro = $_REQUEST['idCobro'];
//traemos toda la informacion de facturas
$sqlCobro = "SELECT * FROM cobros WHERE id_cobro = '$idCobro'";
$resultadoCobro = $conex->query($sqlCobro);
$row = $resultadoCobro->fetch_array();
//estado
$estado = $row['estado'];
$numeroCobro = $row['numero_cobro'];

$origenFactura = 'cobro_' . $row['id_cobro'];
$stmtFactura = $conex->prepare(
    'SELECT id_factura, numero_borrador, numero_factura, estado
     FROM facturas
     WHERE origen = ?
     ORDER BY id_factura DESC
     LIMIT 1'
);
$stmtFactura->bind_param('s', $origenFactura);
$stmtFactura->execute();
$resultadoFactura = $stmtFactura->get_result();
$facturaAsociada = $resultadoFactura ? $resultadoFactura->fetch_assoc() : null;
$stmtFactura->close();

//traemos nombre cliente

$sqlCliente = "SELECT nombre, apellidos FROM clientes WHERE codigo_cliente = '{$row['codigo_cliente']}'";
$resultCliente = $conex->query($sqlCliente);
$rowCliente = $resultCliente->fetch_array();
$nombreCliente = $rowCliente['nombre'] . ' ' . $rowCliente['apellidos'];

$arrayDetalles = array();
$sqlDetalles = "SELECT * FROM cobros_det WHERE id_cobro = '$idCobro' AND linea != 1";
$resultDetalles = $conex->query($sqlDetalles);
//selet forma pagos
if (!empty($row['forma_pago'])) {
    $sqlFormaPagos = "SELECT nombre FROM formas_pago WHERE forma_pago = {$row['forma_pago']}";
    $resultFormaPagos = $conex->query($sqlFormaPagos);
    $rowFormaPagos = $resultFormaPagos->fetch_array();
    $resultFormaPagos = $rowFormaPagos['nombre'];
} else {
    $resultFormaPagos = 'SIN ASIGNAR';
    $row['forma_pago'] = '';

}
$totalMateriales = 0;
$sumaImportes = 0;
$sumaDescuentos = 0;
while ($rowDetalles = $resultDetalles->fetch_array()) {
    $itemDetalle = [

        "id" => $rowDetalles['id_cobro_det'],
        "id_cobro" => $idCobro,
        "id_articulo" => $rowDetalles['id_articulo'],
        "codigo_articulo" => $rowDetalles['codigo_articulo'],
        "descripcion" => $rowDetalles['descripcion'],
        "coste" => $rowDetalles['coste'],
        "cantidad" => $rowDetalles['cantidad'],
        "precio" => $rowDetalles['precio_uni'],
        "dto" => $rowDetalles['dto'],
        "importe" => $rowDetalles['importe']
    ];

    $totalPrecioCantidad = $rowDetalles['precio_uni'] * $rowDetalles['cantidad'];
    $totalMateriales += $totalPrecioCantidad;
    $arrayDetalles[] = $itemDetalle;
    //suma todos los importes
    $sumaImportes += $rowDetalles['importe'];
    //importe / cantidad - precio
    $precioConDescuento = $rowDetalles['importe'] / $rowDetalles['cantidad'];
    $descuento = $precioConDescuento - $rowDetalles['precio_uni'];
    $descuento = $descuento * $rowDetalles['cantidad'];
    //poner el descuento en positivo
    $descuento = abs($descuento);

    // Sumar el descuento de todos los detalles
    $sumaDescuentos += $descuento;
}

//variables necesarias
$tabla = "cobros_det";
$columna = "id_cobro";
$columna2 = "id_cobro_det";
$id_actualizar = $idCobro;

$boton = "";
if ($row['origen'] != "") {
    list($documento, $id_documento) = explode('_', $row['origen']);

    switch ($documento) {
        case 'pt':
            $sqlDoc = "SELECT numero_plan_tratamiento FROM planes_tratamiento WHERE id_plan_tratamiento = '$id_documento'";
            $resultDoc = $conex->query($sqlDoc);
            $rowDoc = $resultDoc->fetch_array();
            $numero_plan_tratamiento = $rowDoc['numero_plan_tratamiento'];

            $texto = "Plan Tratamiento nº" . $numero_plan_tratamiento;
            break;
        case 'c':
            $texto = "Cita nº" . $id_documento;
            break;
        case 'b':
            $sqlDoc = "SELECT b.nombre FROM clientes_bonos cb INNER JOIN bonos b ON b.id = cb.id_bono WHERE cb.id = '$id_documento'";
            $resultDoc = $conex->query($sqlDoc);
            $rowDoc = $resultDoc ? $resultDoc->fetch_array() : null;
            $texto = "Bono " . ($rowDoc['nombre'] ?? $id_documento);
            break;
    }

    if (isset($texto)) {
        $boton = "<div class='col-md-2 mb-1' style='margin-top: 1.6rem !important;'>
                    <button type='button' class='btn btn-info' onclick='verOrigen(\"$documento\", $id_documento)'>$texto</button>
                  </div>";
    }
}

$fecha_hoy = date('d-m-Y H:i:s') . ' : ';
$fecha_hoy = "'$fecha_hoy'";
ob_start(); // Inicia el almacenamiento en buffer
include "../detalles/vista_detalles_editar.php"; // Incluye el archivo
$detallesContenido = ob_get_clean(); // Obtiene el contenido y limpia el buffer
$html_content = '
    <form enctype="multipart/form-data" id="form_editar_cobro">
    <input type="hidden" name="id_cobro" value="' . $row['id_cobro'] . '">
    <input type="hidden" id="id_cobro_e" name="id_cobro_e" value="' . $row['id_cobro'] . '">';
if ($estado == 'abierto') {
    $textoDocumento = 'Cobro';
    $html_content .= '
            <input type="hidden" id="numero_cobro" name="numero_cobro" value="' . $numeroCobro . '">
            <label for="numero_cobro" class="form-label">Nº Cobro:</label>
            <input type="text" id="numero_cobro" name="numero_cobro" value="' . $row['numero_cobro'] . '">
        ';

} else {
    $textoDocumento = 'Cobro';
    $html_content .= '
        <label for="numero_cobro" class="form-label">Nº Cobro:</label>
        <input type="text" id="numero_cobro" name="numero_cobro" value="' . $numeroCobro . '" readonly>
        ';
}
$html_content .= '
    <input type="hidden" name="menu" value="no">
    <input type="hidden" name="codigo_cliente" id="codigo_cliente" value="' . $row['codigo_cliente'] . '">
    <input type="hidden" id="iva" value="' . $row['iva'] . '">
    <input type="hidden" id="vendedor" value="' . $row['id_vendedor'] . '">
    <input type="hidden" id="nombre_cliente" name="nombre_cliente" value="' . $nombreCliente . '">
    <input type="hidden" id="tabla-detalles" name="tabla_detalles" value="cobros_det">
    <input type="hidden" id="tipo_documento" value="cobro">
    <input type="hidden" id="id_documento" value="' . $row['id_cobro'] . '">


<ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="cobro-tab" data-bs-toggle="tab" data-bs-target="#cobro_body_e" type="button" role="tab" aria-controls="cobro" aria-selected="true">' . $textoDocumento . '</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="centros-tab" data-bs-toggle="tab" data-bs-target="#centros_body_e" type="button" role="tab" aria-controls="centros" aria-selected="false">Otros</button>
    </li>
</ul>
    <div class="tab-content" id="myTabContent">
    <div class="tab-pane fade active show" id="cobro_body_e" role="tabpanel" aria-labelledby="cobro-tab">
        <div class="card" id="cobro_body_e">
            <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-1">
                    <button type="button" class="btn btn-sm btn" style="padding: 0;" id="abrir_ficha_cliente_e" onclick="abrirFichaCliente(' . $row['codigo_cliente'] . ')">
                        <i class="fa fa-user"></i>
                    </button>
                    <label for="select-cliente" class="form-label">Cliente <span class="required">* </span>:</label>
                    <select class="form-select form-select-sm" name="codigo_cliente" id="select-cliente_e" data-placeholder="Elija un cliente" onchange="autorellenarCamposCliente(this.value,false)">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-fecha" class="form-label">Fecha <span class="required">* </span>:</label>
                    <input type="date" class="form-control form-control-sm" name="fecha" id="fecha" size="10" maxlength="10" class="hasDatepicker" value="' . $row['fecha'] . '">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="iva" class="form-label">IVA <span class="required">* </span> :</label>
                    <div class="input-group">
                        <select class="form-select form-select-sm" id="select-iva_e" name="iva" data-placeholder="Elija IVA" onchange="calcularTotalDocumento(),calcularTotales(false)">
                        </select>
                        <label class="input-group-text" for="inputGroupSelect02"><i class="fa-solid fa-percent"></i></label>
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="cif" class="form-label">CIF:</label>
                    <input type="text" class="form-control form-control-sm" name="cif" id="cif_e" size="10" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Telefono:</label>
                    <input type="text" class="form-control form-control-sm" name="telefono" id="telefono_e" size="12" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="id_vendedor" class="form-label">Vendedor:</label>
                    <select name="id_vendedor" class="form-select form-select-sm" id="select-vendedor_e" data-placeholder="Elija un Vendedor">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="forma_pago" class="form-label">Forma pago:</label>
                    <select name="forma_pago" id="select-forma-pago_e" class="form-select form-select-sm">
                        <option value="' . $row['forma_pago'] . '" selected>' . $resultFormaPagos . '</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="estado_e" class="form-label">Estado:</label>
                    <select name="estado" id="estado_e" class="form-select">
                        <option value="abierto" ' . ($row['estado'] == 'abierto' ? 'selected' : '') . '>Abierto</option>
                        <option value="cerrado" ' . ($row['estado'] == 'cerrado' ? 'selected' : '') . '>Cerrado</option>
                    </select>
                </div>
                '. $boton .'
                <div class="col-md-2 mb-1" style="display: none;">
                    <b>Valorar cobro:</b>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <label for="valorar_si">SI</label>
                        <input type="radio" name="valorar" id="valorar_si" value="si" ' . ($row['valorar'] == 'si' ? 'checked' : '') . '>
                        <label for="valorar_no">NO</label>
                        <input type="radio" name="valorar" id="valorar_no" value="no" ' . ($row['valorar'] == 'no' ? 'checked' : '') . '>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
            <div class="tab-pane fade" id="centros_body_e" role="tabpanel" aria-labelledby="centros-tab">
            <div class="card" id="centros_card_e">
                <div class="card-body">
                    <div class="row" style="display:none;">
                    <div class="col-md-2 mb-3">
                        <label for="fecha_acuerdo" class="form-label">Inicio Acuerdo:</label>
                        <input type="date" class="form-control" name="fecha_acuerdo" id="fecha_acuerdo" value="' . $row['fecha_acuerdo'] . '">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label for="fecha_acuerdo2" class="form-label">Fin Acuerdo:</label>
                        <input type="date" class="form-control" name="fecha_acuerdo2" id="fecha_acuerdo2" value="' . $row['fecha_acuerdo2'] . '">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="texto_legal" class="form-label">Texto Legal:</label>
                        <textarea class="form-control" name="texto_legal" id="texto_legal">' . $row['texto_legal'] . '</textarea>
                    </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nombre_organo_gestor" class="form-label">Nombre Órgano Gestor:</label>
                            <input type="text" class="form-control" name="nombre_organo_gestor" id="nombre_organo_gestor_e" size="30" value="' . $row['nombre_organo_gestor'] . '">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="codigo_organo_gestor" class="form-label">Código Órgano Gestor:</label>
                            <input type="text" class="form-control" name="codigo_organo_gestor" id="codigo_organo_gestor_e" size="30" value="' . $row['codigo_organo_gestor'] . '">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nombre_unidad_tramitadora" class="form-label">Nombre Unidad Tramitadora:</label>
                            <input type="text" class="form-control" name="nombre_unidad_tramitadora" id="nombre_unidad_tramitadora_dup" size="30" value="' . $row['nombre_unidad_tramitadora'] . '">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="codigo_unidad_tramitadora_dup" class="form-label">Código Unidad Tramitadora:</label>
                            <input type="text" class="form-control" name="codigo_unidad_tramitadora" id="codigo_unidad_tramitadora_dup" size="30" value="' . $row['codigo_unidad_tramitadora'] . '">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nombre_oficina_contable" class="form-label">Nombre Oficina Contable:</label>
                            <input type="text" class="form-control" name="nombre_oficina_contable" id="nombre_oficina_contable_dup" size="30" value="' . $row['nombre_oficina_contable'] . '">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="codigo_oficina_contable_dup" class="form-label">Código Oficina Contable:</label>
                            <input type="text" class="form-control" name="codigo_oficina_contable" id="codigo_oficina_contable_dup" size="30" value="' . $row['codigo_oficina_contable'] . '">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<br>
<!-- Tab panes -->
<ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="detalles-tab" data-bs-toggle="tab" data-bs-target="#detalles_acordeon_e" type="button" role="tab" aria-controls="detalles" aria-selected="true">Detalles</button>
    </li>
</ul>
<div class="tab-content" id="myTabContent">
    <div class="tab-pane fade active show" id="detalles_acordeon_e" role="tabpanel" aria-labelledby="detalles-tab">
        <div style="padding: 10px;">
            <div class="accordion" id="accordionExample" onclick="calcularTotales(false)">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingOne">

                    </h2>
                        <div class="accordion-body">
                            ' . $detallesContenido . '
                        </div>
                </div>
            </div>
        </div>
    </div>
</div>
    <div class="tab-pane fade show active p-3" id="totales-cobro" role="tabpanel" aria-labelledby="totales-cobros">
        <table class="table">
            <tbody>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Subtotal</td>
                    <td>
                        <input name="materiales" id="ma10_e" size="10" style="text-align:right;" class="form-control form-control-sm" value="' . number_format($totalMateriales, 2) . '" readonly>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td>
                        <input type="hidden" name="recargos_texto" id="recargos_texto" size="25" value="" class="form-control">
                        <input type="hidden" name="recargos_valor" id="recargos_valor" size="6" value="' . number_format($row['recargos_valor'], 2) . '" style="text-align:right;" class="form-control">
                        <input type="hidden" name="bruto10" id="bruto10" size="10" style="text-align:right;" class="form-control">
                        <input type="hidden" name="dto" id="dto" size="5" value="0.00" style="text-align:right; " class="form-control">
                    </td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>
                    </td>
                    <td>Descuento</td>
                    <td>
                        <input name="descuento" id="dto10_e" size="10" style="text-align:right;" class="form-control form-control-sm" value="' . number_format($sumaDescuentos, 2) . '" readonly>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Base imponible</td>
                    <td>
                        <input name="base_imponible_e" size="10" id="base10_e" style="text-align:right;" class="form-control form-control-sm" readonly value="' . number_format($row['vbase'], 2) . '">
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>
                        IVA
                    </td>
                    <td>
                        <input type="hidden" name="iva33" id="iva33" size="5" value="21.00" style="text-align:right;" class="form-control">
                        <input name="total_iva" align="left" size="10" id="tiva10_e" style="text-align:right;" class="form-control form-control-sm" readonly >
                    </td>
                </tr>
                <tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Valor cobrado</td>
                    <td>
                        <input name="valor_cobrado" id="valor_cobrado_e"  size="10" style="text-align:right;" value="' . number_format($row['valor_cobrado'], 2) . '" class="form-control form-control-sm">
                    </td>
                    <td></td>
                    <td style="font-weight:1000">TOTAL</td>
                    <td align="left"><input name="total_pagar" id="tot10_e" align="left" size="10" style="text-align:right;font-weight:1000" class="form-control" readonly></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
    </div>
</div>
</form>';
echo json_encode([
    'htmlContent' => $html_content,
    'estado' => $estado,
    'factura' => $facturaAsociada,
]);
