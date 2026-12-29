<?php require_once __DIR__ . '/../includes/auth_ajax.php';
//alerta de errores

require_once "../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$idFactura = $_REQUEST['idFactura'];
//traemos toda la informacion de facturas
$sqlFactura = "SELECT * FROM facturas WHERE id_factura = '$idFactura'";
$resultadoFactura = $conex->query($sqlFactura);
$row = $resultadoFactura->fetch_array();
//estado
$estado = $row['estado'];
$numeroFactura = $row['numero_factura'];
//traemos nombre cliente

$sqlCliente = "SELECT nombre, apellidos FROM clientes WHERE codigo_cliente = '{$row['codigo_cliente']}'";
$resultCliente = $conex->query($sqlCliente);
$rowCliente = $resultCliente->fetch_array();
$nombreCliente = $rowCliente['nombre'] . ' ' . $rowCliente['apellidos'];

//select para cobros
$sqlCobros = "SELECT * FROM cobros_facturas WHERE id_factura = '$idFactura'";
$resultCobros = $conex->query($sqlCobros);
$rowCobros = $resultCobros->fetch_array();
$accionGuardarCobros = htmlspecialchars(
    'guardarCobro('
        . (int) $row['id_factura'] . ','
        . json_encode((string) $row['numero_factura']) . ','
        . (int) $row['codigo_cliente']
        . ')',
    ENT_QUOTES,
    'UTF-8'
);
$botonGuardarCobros = comprobarPermiso('editar_cobro')
    ? '<input type="button" name="" value="Guardar datos de cobros" class="btn btn-primary" onclick="' . $accionGuardarCobros . '">'
    : '';
//si viene vacio poner ""
if (empty($rowCobros)) {
    $rowCobros = [
        'fecha_cobro_1' => '',
        'valor_cobro_1' => '',
        'recibido1' => '',
        'fecha_cobro_2' => '',
        'valor_cobro_2' => '',
        'recibido2' => '',
        'fecha_cobro_3' => '',
        'valor_cobro_3' => '',
        'recibido3' => '',
        'fecha_cobro_4' => '',
        'valor_cobro_4' => '',
        'recibido4' => '',
        'fecha_cobro_5' => '',
        'valor_cobro_5' => '',
        'recibido5' => '',
        'fecha_cobro_6' => '',
        'valor_cobro_6' => '',
        'recibido6' => ''
    ];
}

$arrayDetalles = array();
$sqlDetalles = "SELECT * FROM facturas_det WHERE id_factura = '$idFactura' AND linea != 1";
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
$tabla = "facturas_det";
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
    <input type="hidden" id="id_factura_e" name="id_factura_e" value="' . $row['id_factura'] . '">';
    if ($estado == 'abierto') {
        $textoDocumento = 'Borrador';
        $html_content .= '
            <input type="hidden" id="numero_factura" name="numero_factura" value="' . $numeroFactura . '">
            <label for="numero_borrador" class="form-label">Nº Borrador:</label>
            <input type="text" id="numero_borrador" name="numero_borrador" value="' . $row['numero_borrador'] . '">
        ';

    }else{
        $textoDocumento = 'Factura';
        $html_content .= '
        <label for="numero_factura" class="form-label">Nº Factura:</label>
        <input type="text" id="numero_factura" name="numero_factura" value="' . $numeroFactura . '" readonly>
        ';
    }
   $html_content .= '
    <input type="hidden" name="menu" value="no">
    <input type="hidden" name="codigo_cliente" id="codigo_cliente" value="' . $row['codigo_cliente'] . '">
    <input type="hidden" id="iva" value="' . $row['iva'] . '">
    <input type="hidden" id="vendedor" value="' . $row['id_vendedor'] . '">
    <input type="hidden" id="nombre_cliente" name="nombre_cliente" value="' . $nombreCliente . '">
    <input type="hidden" id="tabla-detalles" name="tabla_detalles" value="facturas_det">
    <input type="hidden" id="tipo_documento" value="factura">
    <input type="hidden" id="id_documento" value="' . $row['id_factura'] . '">


<ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="factura-tab" data-bs-toggle="tab" data-bs-target="#factura_body_e" type="button" role="tab" aria-controls="factura" aria-selected="true">' . $textoDocumento . '</button>
    </li>
</ul>
    <div class="tab-content" id="myTabContent">
    <div class="tab-pane fade active show" id="factura_body_e" role="tabpanel" aria-labelledby="factura-tab">
        <div class="card" id="factura_body_e">
            <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-1">
                    <button type="button" class="btn btn-sm btn" style="padding: 0;" id="abrir_ficha_cliente_e" onclick="abrirFichaCliente('.$row['codigo_cliente'].')">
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
                        <option value="abierto" ' . ($row['estado'] == 'abierto' ? 'selected' : '') . '>Borrador</option>
                        <option value="cerrado" ' . ($row['estado'] == 'cerrado' ? 'selected' : '') . '>Factura</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1" style="display: none;">
                    <b>Valorar factura:</b>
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
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="cobros-tab" data-bs-toggle="tab" data-bs-target="#cobros_e" type="button" role="tab" aria-controls="cobros" aria-selected="false">Cobros</button>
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
<div class="tab-pane fade" id="cobros_e" role="tabpanel" aria-labelledby="cobros-tab">
        <!-- Aquí puedes agregar el contenido para la sección de Cobros -->
        <div style="padding: 10px;">
            <h3>Sección de Cobros</h3>
            <!-- Agrega aquí los campos y la lógica necesaria para la sección de Cobros -->
            <div class="table-responsive" style="border: 1px solid black; border-radius: 10px;">
                <table class="table table-bordered">
                    <tbody>
                        <tr class="table-primary">
                            <td colspan="5">
                                <font size="3">Previsiones de cobro para la factura: <?php echo $re1; ?> &nbsp;&nbsp;&nbsp;TOTAL:<input type="text" name="total" id="total" value="' . number_format($row['total'], 2) . '€" class="form-control d-inline-block w-auto"></font>
                            </td>

                        </tr>
                        <tr id="cobro-row-1">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_1" value="' . $rowCobros['fecha_cobro_1'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_1" value="' . $rowCobros['valor_cobro_1'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido1" value="' . $rowCobros['recibido1'] . '" class="form-control" ">
        </div>
    </td>
</tr>
<tr id="cobro-row-2">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_2" value="' . $rowCobros['fecha_cobro_2'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_2" value="' . $rowCobros['valor_cobro_2'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido2" value="' . $rowCobros['recibido2'] . '" class="form-control" ">
        </div>
    </td>
</tr>
<tr id="cobro-row-3">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_3" value="' . $rowCobros['fecha_cobro_3'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_3" value="' . $rowCobros['valor_cobro_3'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido3" value="' . $rowCobros['recibido3'] . '" class="form-control" ">
        </div>
    </td>
</tr>
<tr id="cobro-row-4">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_4" value="' . $rowCobros['fecha_cobro_4'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_4" value="' . $rowCobros['valor_cobro_4'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido4" value="' . $rowCobros['recibido4'] . '" class="form-control" ">
        </div>
    </td>
</tr>
<tr id="cobro-row-5">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_5" value="' . $rowCobros['fecha_cobro_5'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_5" value="' . $rowCobros['valor_cobro_5'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido5" value="' . $rowCobros['recibido5'] . '" class="form-control" ">
        </div>
    </td>
</tr>
<tr id="cobro-row-6">
    <td>Fecha:</td>
    <td>
        <div class="input-group">
            <input type="date" size="8" name="fecha_cobro_6" value="' . $rowCobros['fecha_cobro_6'] . '" class="form-control" ">
        </div>
    </td>
    <td>Valor (€):</td>
    <td><input type="text" size="8" name="valor_cobro_6" value="' . $rowCobros['valor_cobro_6'] . '" class="form-control" "></td>
    <td>
        <div class="input-group">
            Recibido (€): <input type="date" size="8" name="recibido6" value="' . $rowCobros['recibido6'] . '" class="form-control" ">
        </div>
    </td>
</tr>
            
                        <tr>
                            <td colspan="5" align="center">
                                <input type="hidden" name="oper" value="guardar">
                                <br>
                                ' . $botonGuardarCobros . '
                            </td>
                        </tr>
                    </tbody>
                </table>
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
