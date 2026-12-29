<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../includes/conex.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

// //obtenemos el ultimo numero de factura
$sqlUltimoNumero = "SELECT numero_factura FROM facturas_rect ORDER BY numero_factura DESC LIMIT 1";
$resultadoUltimoNumero = $conex->query($sqlUltimoNumero);
$re = $resultadoUltimoNumero->fetch_assoc();

if ($re == null || $re['numero_factura'] == null) {
    $re1 = 1;
} else {
    $re1 = $re['numero_factura'] + 1;
}?>
<form enctype="multipart/form-data" id="form_crear_factura">
    <input type="hidden" name="id_factura" value="<?php echo $re1 ?>">
    <input type="hidden" id="numero_factura" name="numero_factura" value="<?php echo $re1 ?>">
    <input type="hidden" name="menu" value="no">
    <input type="hidden" id="id_vendedor" value="<?php echo $_SESSION['login_id'];?>">
    <input type="hidden" name="detalles" id="detalles">

    <div id="avisos"></div>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-1">
                    <label for="select-cliente" class="form-label">Cliente <span class="required">* </span>:</label>
                    <select class="form-select" name="codigo_cliente" id="select-cliente"
                            data-placeholder="Elija un cliente" onchange="autorellenarCamposCliente(this.value,true)">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="fecha" class="form-label">Fecha <span class="required">* </span>:</label>
                    <input type="date" class="form-control" name="fecha" id="fecha" size="10" maxlength="10"
                           value="<?php echo date('Y-m-d') ?>">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-iva" class="form-label">IVA <span class="required">* </span> :</label>
                    <div class="input-group">
                        <select class="form-select" id="select-iva" name="iva" data-placeholder="Elija IVA" onchange="">
                        </select>
                        <label class="input-group-text" for="inputGroupSelect02"><i
                                    class="fa-solid fa-percent"></i></label>
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="cif" class="form-label">CIF:</label>
                    <input type="text" class="form-control" name="cif" id="cif" size="10" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Telefono:</label>
                    <input type="text" class="form-control" name="telefono" id="telefono" size="12" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-vendedor" class="form-label">Vendedor:</label>
                    <select name="id_vendedor" class="form-select" id="select-vendedor"
                            data-placeholder="Elija un Vendedor">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-forma-pago" class="form-label">Forma pago:</label>
                    <select name="forma_pago" id="select-forma-pago" class="form-select">
                        <option value="" selected>SIN ASIGNAR</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="estado" class="form-label">Estado:</label>
                    <select name="estado" id="estado" class="form-select">
                        <option value="abierto" selected>Abierto</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <b>Valorar factura:</b>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        SI<input type="radio" name="valorar" id="valorar" value="si" checked>
                        NO<input type="radio" name="valorar" id="valorar" value="no">
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="numero_factura_rectificada" class="form-label">Factura rectificada:<span class="required">* </span>:</label>
                    <input type="text" name="numero_factura_rectificada" class="form-control" id="numero_factura_rectificada">
                </div>
            </div>
            <div class="tab-content" id="myTabContent">
                <div class="tab-pane fade active show" id="detalles_acordeon" role="tabpanel"
                     aria-labelledby="detalles-tab">
                    <div>
                        <div class="accordion" id="accordionExample" onclick="calcularTotales(true)">
                            <div class="alert alert-info" role="alert" style="font-size: 1.5em">
                                <i class="fa-solid fa-circle-info"></i>&nbsp;&nbsp;Rellene los campos obligatorios y clique en
                                'Guardar' para poder insertar lineas
                            </div>
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade show active" id="totales-presupuesto" role="tabpanel"
                     aria-labelledby="totales-presupuestos">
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
                            <td><input name="materiales" id="ma10" size="10" style="text-align:right;" class="form-control form-control-sm" readonly></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td>
                                <input type="hidden" name="recargos_texto" id="recargos_texto" size="25" value="" class="form-control">
                                <input type="hidden" name="recargos_valor" id="recargos_valor" size="6" value="0.000000" style="text-align:right;" class="form-control">
                                <input type="hidden" name="bruto10" id="bruto10" size="10" style="text-align:right;" class="form-control form-control-sm">
                                <input type="hidden" name="dto" id="dto" size="5" value="0.00" style="text-align:right;" class="form-control form-control-sm">
                            </td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>Descuento</td>
                            <td>
                                <input name="descuento" id="dto10" size="10" style="text-align:right;" class="form-control form-control-sm" onchange="" readonly>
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
                                <input name="base_imponible" size="10" id="base10" style="text-align:right;" class="form-control form-control-sm" onchange="" readonly>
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
                                <input name="total_iva" align="left" size="10" id="tiva10" style="text-align:right;" class="form-control form-control-sm" onchange="" readonly></td>
                            <td>
                        </tr>
                        <tr>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>Valor cobrado</td>
                            <td>
                                <input type="text" name="valor_cobrado" id="valor_cobrado" size="10" value="0,00" style="text-align:right;" class="form-control form-control-sm" onchange="">
                            </td>
                            <td></td>
                            <td style="font-weight:1000">TOTAL</td>
                            <td align="left">
                                <input name="total_pagar" id="tot10" align="left" size="10" style="text-align:right;" class="form-control" onchange="" readonly>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>
