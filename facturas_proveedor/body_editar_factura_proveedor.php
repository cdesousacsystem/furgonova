<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
$idFacturaProveedor = $_REQUEST['idFacturaProveedor'];
//traemos toda la informacion de facturas
$sqlFactura = "SELECT * FROM facturas_proveedor WHERE id = '$idFacturaProveedor'";
$resultadoFactura = $conex->query($sqlFactura);
$row = $resultadoFactura->fetch_array();
$fechaValue = !empty($row['fecha']) ? date('Y-m-d\TH:i', strtotime($row['fecha'])) : '';
$fechaPagoValue = !empty($row['fecha_pago']) ? date('Y-m-d', strtotime($row['fecha_pago'])) : '';
?>
<form enctype="multipart/form-data" id="form_editar_factura_proveedor">
    <input type="hidden" name="id_factura_proveedor" id="id_factura_proveedor_e" value="<?php echo $row['id']; ?>">
    <input type="hidden" name="id_proveedor" id="id_proveedor_e" value="<?php echo $row['proveedor']; ?>">
    <input type="hidden" name="id_especialidad" id="id_especialidad_e" value="<?php echo $row['especialidad']; ?>">
    <input type="hidden" name="id_forma_pago" id="id_forma_pago_e" value="<?php echo $row['metodo_pago']; ?>">
    <div class="card p-3">
        <!-- Identificación y fechas -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="numero_documento_e" class="form-label">Número de documento</label>
                <input type="text" class="form-control" id="numero_documento_e" name="numero_documento" value="<?php echo $row['numero_documento']; ?>">
            </div>
            <div class="col-md-3">
                <label for="fecha_e" class="form-label">Fecha</label>
                <input type="datetime-local" class="form-control" id="fecha_e" name="fecha" value="<?php echo $fechaValue; ?>" >
            </div>
            <div class="col-md-3">
                <label for="fecha_pago_e" class="form-label">Fecha de pago</label>
                <input type="date" class="form-control" id="fecha_pago_e" name="fecha_pago" value="<?php echo $fechaPagoValue; ?>" >
            </div>
            <div class="col-md-3">
                <label for="estado_e" class="form-label">Estado</label>
                <select class="form-control" id="estado_e" name="estado">
                    <option value="pendiente" <?php echo $row['estado'] === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="pagada" <?php echo $row['estado'] === 'pagada' ? 'selected' : ''; ?>>Pagada</option>
                </select>
            </div>
        </div>
        <!-- Proveedor y especialidad -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="proveedor_e" class="form-label">Proveedor (ID)</label>
                <select class="form-control" id="proveedor_e" name="proveedor" data-placeholder="Selecciona un proveedor" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="especialidad_e" class="form-label">Especialidad (ID)</label>
                <select class="form-control" id="especialidad_e" name="especialidad" data-placeholder="Selecciona una especialidad" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="nif_cif_e" class="form-label">NIF/CIF</label>
                <input type="text" class="form-control" id="nif_cif_e" name="nif_cif" value="<?php echo htmlspecialchars($row['nif_cif']); ?>" >
            </div>
        </div>
        <!-- Concepto -->
        <div class="row mb-2">
            <div class="col-md-9">
                <label for="concepto_e" class="form-label">Concepto</label>
                <textarea class="form-control" id="concepto_e" name="concepto" rows="2" ><?php echo htmlspecialchars($row['concepto']); ?></textarea>
            </div>
        </div>
        <!-- Clasificación -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="gasto_inversion_e" class="form-label">Gasto/Inversión</label>
                <select class="form-control" id="gasto_inversion_e" name="gasto_inversion">
                    <option value="gasto" <?php echo $row['gasto_inversion'] === 'gasto' ? 'selected' : ''; ?>>Gasto</option>
                    <option value="inversion" <?php echo $row['gasto_inversion'] === 'inversion' ? 'selected' : ''; ?>>Inversión</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="fijo_variable_e" class="form-label">Fijo/Variable</label>
                <select class="form-control" id="fijo_variable_e" name="fijo_variable">
                    <option value="fijo" <?php echo $row['fijo_variable'] === 'fijo' ? 'selected' : ''; ?>>Fijo</option>
                    <option value="variable" <?php echo $row['fijo_variable'] === 'variable' ? 'selected' : ''; ?>>Variable</option>
                    <option value="extraordinario" <?php echo $row['fijo_variable'] === 'extraordinario' ? 'selected' : ''; ?>>Extraordinario</option>
                </select>
            </div>
        </div>
        <!-- Importes -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="base_imponible_e" class="form-label">Base imponible</label>
                <input type="number" step="0.01" class="form-control" id="base_imponible_e" name="base_imponible" value="<?php echo $row['base_imponible']; ?>" onchange="realizarCalculos(false)">
            </div>
            <div class="col-md-3">
                <label for="iva_porcentaje_e" class="form-label">IVA %</label>
                <input type="number" class="form-control" id="iva_porcentaje_e" name="iva_porcentaje" value="<?php echo $row['iva_porcentaje']; ?>" onchange="realizarCalculos(false)">
            </div>
            <div class="col-md-3">
                <label for="iva_valor_e" class="form-label">IVA valor</label>
                <input type="number" step="0.01" class="form-control" id="iva_valor_e" name="iva_valor" value="<?php echo $row['iva_valor']; ?>" readonly >
            </div>
        </div>
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="ret_irpf_porcentaje_e" class="form-label">Ret. IRPF %</label>
                <input type="number" step="0.01" class="form-control" id="ret_irpf_porcentaje_e" name="ret_irpf_porcentaje" value="<?php echo $row['ret_irpf_porcentaje']; ?>" onchange="realizarCalculos(false)">
            </div>
            <div class="col-md-3">
                <label for="ret_irpf_valor_e" class="form-label">Ret. IRPF valor</label>
                <input type="number" step="0.01" class="form-control" id="ret_irpf_valor_e" name="ret_irpf_valor" value="<?php echo $row['ret_irpf_valor']; ?>" readonly >
            </div>
            <div class="col-md-3">
                <label for="total_factura_e" class="form-label">Total factura</label>
                <input type="number" step="0.01" class="form-control" id="total_factura_e" name="total_factura" value="<?php echo $row['total_factura']; ?>" readonly >
            </div>
            <div class="col-md-3">
                <label for="total_irpf_e" class="form-label">Total - IRPF</label>
                <input type="number" step="0.01" class="form-control" id="total_irpf_e" name="total_irpf" value="<?php echo $row['total_irpf']; ?>" readonly >
            </div>
        </div>
        <!-- Métodos de pago -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="metodo_pago_e" class="form-label">Método de pago (ID)</label>
                <select type="number" class="form-control" id="metodo_pago_e" name="metodo_pago" data-placeholder="Selecciona un método de pago" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="pagado_por_e" class="form-label">Pagado por</label>
                <input type="text" class="form-control" id="pagado_por_e" name="pagado_por" value="<?php echo htmlspecialchars($row['pagado_por']); ?>" >
            </div>
        </div>
    </div>
</form>