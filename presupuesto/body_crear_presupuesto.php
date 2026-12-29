<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../includes/conex.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");
$idGeneral = (int)($_SESSION['id_general'] ?? 0);
$plantillas = $conex->query(
    "SELECT id_presupuesto, numero_presupuesto, titulo FROM presupuestos
     WHERE id_general = $idGeneral AND plantilla = 1 ORDER BY titulo, numero_presupuesto DESC"
);
?>
<form enctype="multipart/form-data" id="form_crear_presupuesto">
    <input type="hidden" name="menu" value="no">
    <input type="hidden" id="id_vendedor" value="<?php echo $_SESSION['login_id']; ?>">
    <div id="avisos"></div>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-1">
                    <label for="titulo" class="form-label">Título:</label>
                    <input type="text" class="form-control form-control-sm" name="titulo" id="titulo">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="select-plantilla" class="form-label">Usar plantilla</label>
                    <select class="form-select form-select-sm" id="select-plantilla" name="id_plantilla"
                            aria-describedby="ayuda-plantilla" onchange="actualizarSeleccionPlantilla()" disabled>
                        <option value="">Sin plantilla</option>
                        <?php while ($plantilla = $plantillas->fetch_assoc()): ?>
                            <?php $tituloPlantilla = trim($plantilla['titulo'] ?? '') ?: 'Presupuesto'; ?>
                            <option value="<?php echo (int)$plantilla['id_presupuesto']; ?>">
                                <?php echo htmlspecialchars($tituloPlantilla, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                                · Nº <?php echo (int)$plantilla['numero_presupuesto']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <div class="form-text" id="ayuda-plantilla">Selecciona primero el cliente.</div>
                </div>
                <div class="col-md-4 mb-1 d-flex align-items-center">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" name="plantilla" id="plantilla" value="1">
                        <label class="form-check-label" for="plantilla">Guardar como plantilla</label>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-1">
                    <label for="select-cliente" class="form-label">Cliente <span class="required">* </span>:</label>
                    <select class="form-select form-select-sm" name="codigo_cliente" id="select-cliente"
                            data-placeholder="Elija un cliente" onchange="autorellenarCamposCliente(this.value,true)">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="fecha" class="form-label">Fecha <span class="required">* </span>:</label>
                    <input type="date" class="form-control form-control-sm" name="fecha" id="fecha" size="10" maxlength="10"
                           value="<?php echo date('Y-m-d') ?>">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-iva" class="form-label">IVA:</label>
                    <div class="input-group">
                        <select class="form-select form-select-sm" id="select-iva" name="iva" data-placeholder="Elija IVA" onchange="">
                        </select>
                        <label class="input-group-text" for="inputGroupSelect02"><i
                                    class="fa-solid fa-percent"></i></label>
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="cif" class="form-label">CIF:</label>
                    <input type="text" class="form-control form-control-sm" name="cif" id="cif" size="10" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Telefono:</label>
                    <input type="text" class="form-control form-control-sm" name="telefono" id="telefono" size="12" readonly>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="select-vendedor" class="form-label">Vendedor:</label>
                    <select name="id_vendedor" class="form-select form-select-sm" id="select-vendedor"
                            data-placeholder="Elija un Vendedor">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="nombre_doctor" class="form-label">Doctor:</label>
                    <input type="text" name="nombre_doctor" id="nombre_doctor" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="estado" class="form-label">Estado presupuesto:</label>
                    <select name="estado" id="estado" class="form-select form-select-sm">
                        <option value="abierto" selected>Abierto</option>
                        <option value="cerrado">Cerrado</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label class="form-label">Valorar presupuesto:</label>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        SI<input type="radio" name="valorar" id="valorar" value="si" checked>
                        NO<input type="radio" name="valorar" id="valorar" value="no">
                    </div>
                </div>
                <div class="col mb-1">
                    <label for="notas" class="form-label">Notas:</label>
                    <textarea class="form-control" id="notas" name="notas" rows="2"></textarea>
                </div>
            </div>
            <!-- Tab panes -->
            <div class="tab-content" id="myTabContent">
                <input type="hidden" name="detalles" id="detalles">
                <div class="accordion" id="accordionExample">
                    <div class="alert alert-info" role="alert" style="font-size: 1.5em">
                        <i class="fa-solid fa-circle-info"></i>&nbsp;&nbsp;Rellene los campos obligatorios y clique en
                        'Guardar' para poder insertar líneas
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
                                <input type="hidden" name="valor_cobrado" id="valor_cobrado" size="10" value="0,00" style="text-align:right;" class="form-control form-control-sm" onchange="">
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
                            <td></td>
                            <td></td>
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
