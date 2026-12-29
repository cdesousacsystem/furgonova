<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><form enctype="multipart/form-data" id="form_crear_factura_proveedor">
    <input type="hidden" name="id_factura_proveedor" id="id_factura_proveedor">
    <div class="card p-3">
        <!-- Identificación y fechas -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="numero_documento" class="form-label">Número de documento</label>
                <input type="text" class="form-control" id="numero_documento" name="numero_documento">
            </div>
            <div class="col-md-3">
                <label for="fecha" class="form-label">Fecha</label>
                <input type="datetime-local" class="form-control" id="fecha" name="fecha" value="<?php echo date('Y-m-d\TH:i'); ?>">
            </div>
            <div class="col-md-3">
                <label for="fecha_pago" class="form-label">Fecha de pago</label>
                <input type="date" class="form-control" id="fecha_pago" name="fecha_pago" >
            </div>
             <div class="col-md-3">
                <label for="estado" class="form-label">Estado</label>
                <select class="form-control" id="estado" name="estado">
                    <option value="pendiente">Pendiente</option>
                    <option value="pagada">Pagada</option>
                </select>
            </div>
        </div>
        <!-- Proveedor y especialidad -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="proveedor" class="form-label">Proveedor (ID)</label>
                <select class="form-control" id="proveedor" name="proveedor" data-placeholder="Selecciona un proveedor" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="especialidad" class="form-label">Especialidad (ID)</label>
                <select class="form-control" id="especialidad" name="especialidad" data-placeholder="Selecciona una especialidad" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="nif_cif" class="form-label">NIF/CIF</label>
                <input type="text" class="form-control" id="nif_cif" name="nif_cif" >
            </div>
        </div>
        <!-- Concepto -->
        <div class="row mb-2">
            <div class="col-md-9">
                <label for="concepto" class="form-label">Concepto</label>
                <textarea class="form-control" id="concepto" name="concepto" rows="2" ></textarea>
            </div>
        </div>
        <!-- Clasificación -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="gasto_inversion" class="form-label">Gasto/Inversión</label>
                <select class="form-control" id="gasto_inversion" name="gasto_inversion">
                    <option value="gasto">Gasto</option>
                    <option value="inversion">Inversión</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="fijo_variable" class="form-label">Fijo/Variable</label>
                <select class="form-control" id="fijo_variable" name="fijo_variable">
                    <option value="fijo">Fijo</option>
                    <option value="variable">Variable</option>
                    <option value="extraordinario">Extraordinario</option>
                </select>
            </div>
        </div>
        <!-- Importes -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="base_imponible" class="form-label">Base imponible</label>
                <input type="number" step="0.01" class="form-control" id="base_imponible" name="base_imponible" onchange="realizarCalculos(true)">
            </div>
            <div class="col-md-3">
                <label for="iva_porcentaje" class="form-label">IVA %</label>
                <input type="number" class="form-control" id="iva_porcentaje" name="iva_porcentaje" onchange="realizarCalculos(true)">
            </div>
            <div class="col-md-3">
                <label for="iva_valor" class="form-label">IVA valor</label>
                <input type="number" step="0.01" class="form-control" id="iva_valor" name="iva_valor" readonly >
            </div>
        </div>
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="ret_irpf_porcentaje" class="form-label">Ret. IRPF %</label>
                <input type="number" step="0.01" class="form-control" id="ret_irpf_porcentaje" name="ret_irpf_porcentaje" onchange="realizarCalculos(true)">
            </div>
            <div class="col-md-3">
                <label for="ret_irpf_valor" class="form-label">Ret. IRPF valor</label>
                <input type="number" step="0.01" class="form-control" id="ret_irpf_valor" name="ret_irpf_valor" readonly >
            </div>
            <div class="col-md-3">
                <label for="total_factura" class="form-label">Total factura</label>
                <input type="number" step="0.01" class="form-control" id="total_factura" name="total_factura" readonly>
            </div>
            <div class="col-md-3">
                <label for="total_irpf" class="form-label">Total - IRPF</label>
                <input type="number" step="0.01" class="form-control" id="total_irpf" name="total_irpf" readonly>
            </div>
        </div>
        <!-- Métodos de pago -->
        <div class="row mb-2">
            <div class="col-md-3">
                <label for="metodo_pago" class="form-label">Método de pago (ID)</label>
                <select type="number" class="form-control" id="metodo_pago" name="metodo_pago" data-placeholder="Selecciona un método de pago" >
                </select>
            </div>
            <div class="col-md-3">
                <label for="pagado_por" class="form-label">Pagado por</label>
                <input type="text" class="form-control" id="pagado_por" name="pagado_por" >
            </div>
        </div>
    </div>
</form>