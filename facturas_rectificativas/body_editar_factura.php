<?php require_once __DIR__ . '/../includes/auth_ajax.php';

require_once "../includes/conex.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$idFactura = $_REQUEST['idFactura'];
//traemos toda la informacion de facturas
$sqlFactura = "SELECT * FROM facturas_rect WHERE id_factura = '$idFactura'";
$resultadoFactura = $conex->query($sqlFactura);
$row = $resultadoFactura->fetch_array();
//estado
$estado = $row['estado'];
//traemos nombre cliente

$sqlCliente = "SELECT nombre, apellidos FROM clientes WHERE codigo_cliente = '{$row['codigo_cliente']}'";
$resultCliente = $conex->query($sqlCliente);
$rowCliente = $resultCliente->fetch_array();
$nombreCliente = $rowCliente['nombre'] . ' ' . $rowCliente['apellidos'];


$arrayDetalles = array();
$sqlDetalles = "SELECT * FROM facturas_rect_det WHERE id_factura = '$idFactura' AND linea != 1";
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

        "id" => $rowDetalles['id_factura_det'],
        "id_factura" => $idFactura,
        "id_articulo" => $rowDetalles['id_articulo'],
        "codigo_articulo" => $rowDetalles['codigo_articulo'],
        "descripcion" => $rowDetalles['descripcion'],
        "coste" => $rowDetalles['coste'],
        "univen" => $rowDetalles['univen'],
        "cantidad" => $rowDetalles['cantidad'],
        "precio" => $rowDetalles['precio_uni'],
        "dto" => $rowDetalles['dto'],
        "importe" => $rowDetalles['importe'],
    ];
    if ($rowDetalles['tipoa'] != 'm') {
        $totalPrecioCantidad = $rowDetalles['precio_uni'] * $rowDetalles['cantidad'];
        $totalMateriales += $totalPrecioCantidad;
    }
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
$tabla = "facturas_rect_det";
$columna = "id_factura";
$columna2 = "id_factura_det";
$id_actualizar = $idFactura;

$fecha_hoy = date('d-m-Y H:i:s') . ' : ';
$fecha_hoy = "'$fecha_hoy'";
ob_start(); // Inicia el almacenamiento en buffer
include "../detalles/vista_detalles_editar.php"; // Incluye el archivo
$detallesContenido = ob_get_clean(); // Obtiene el contenido y limpia el buffer
$html_content = '
    <form enctype="multipart/form-data" id="form_editar_factura">
    <input type="hidden" name="id_factura" value="' . $row['id_factura'] . '">
    <input type="hidden" id="id_factura_e" name="id_factura_e" value="' . $row['id_factura'] . '">
    <label for="numero_factura" class="form-label">Nº Factura:</label>
    <input type="text" id="numero_factura" name="numero_factura" value="' . $row['numero_factura'] . '" readonly>
    <input type="hidden" name="menu" value="no">
    <input type="hidden" name="codigo_cliente" id="codigo_cliente" value="' . $row['codigo_cliente'] . '">
    <input type="hidden" id="iva" value="' . $row['iva'] . '">
    <input type="hidden" id="vendedor" value="' . $row['id_vendedor'] . '">
    <input type="hidden" id="nombre_cliente" name="nombre_cliente" value="' . $nombreCliente . '">
    <input type="hidden" id="tabla-detalles" name="tabla_detalles" value="facturas_rect_det">
    <input type="hidden" id="tipo_documento" value="factura_r">
    <input type="hidden" id="id_documento" value="' . $row['id_factura'] . '">


    <div id="avisos"></div>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <button type="button" class="btn btn-sm btn" style="padding: 0;" id="abrir_ficha_cliente_e" onclick="abrirFichaCliente('.$row['codigo_cliente'].')">
                        <i class="fa fa-user"></i>
                    </button>
                    <label for="select-cliente" class="form-label">Cliente <span class="required">* </span>:</label>
                    <select class="form-select" name="codigo_cliente" id="select-cliente_e" data-placeholder="Elija un cliente" onchange="autorellenarCamposCliente(this.value,false)">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-fecha" class="form-label">Fecha <span class="required">* </span>:</label>
                    <input type="date" class="form-control" name="fecha" id="fecha" size="10" maxlength="10" class="hasDatepicker" value="' . $row['fecha'] . '">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="iva" class="form-label">IVA <span class="required">* </span> :</label>
                    <div class="input-group">
                        <select class="form-select" id="select-iva_e" name="iva" data-placeholder="Elija IVA" onchange="calcularTotalDocumento(),calcularTotales(false)">
                        </select>
                        <label class="input-group-text" for="inputGroupSelect02"><i class="fa-solid fa-percent"></i></label>
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="cif" class="form-label">CIF:</label>
                    <input type="text" class="form-control" name="cif" id="cif_e" size="10" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Telefono:</label>
                    <input type="text" class="form-control" name="telefono" id="telefono_e" size="12" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="id_vendedor" class="form-label">Vendedor:</label>
                    <select name="id_vendedor" class="form-select" id="select-vendedor_e" data-placeholder="Elija un Vendedor">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="forma_pago" class="form-label">Forma pago:</label>
                    <select name="forma_pago" id="select-forma-pago_e" class="form-select">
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
                <div class="col-md-2 mb-1" style="display:none">
                    <b>Valorar factura:</b>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <label for="valorar_si">SI</label>
                        <input type="radio" name="valorar" id="valorar_si" value="si" ' . ($row['valorar'] == 'si' ? 'checked' : '') . '>
                        <label for="valorar_no">NO</label>
                        <input type="radio" name="valorar" id="valorar_no" value="no" ' . ($row['valorar'] == 'no' ? 'checked' : '') . '>
                    </div>
                </div>
                  <div class="col-md-2 mb-1">
                    <label for="numero_factura_rectificada" class="form-label">Factura rectificada:<span class="required">* </span>:</label>
                    <input type="text" name="numero_factura_rectificada" class="form-control" id="numero_factura_rectificada" value="' . $row['numero_factura_rectificada'] . '">
                </div>
            </div>
        </div>
    </div>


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
    <div class="tab-pane fade show active p-3" id="totales-factura" role="tabpanel" aria-labelledby="totales-facturas">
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
echo json_encode(['htmlContent' => $html_content, 'estado' => $estado]);
