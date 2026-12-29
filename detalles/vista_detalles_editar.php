<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><div class="modal" id="modal_insertar_detalle_e" tabindex="-1" aria-labelledby="exampleModalLabel"
     aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false"
     style="background-color: rgba(255,255,255,0.8)">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Detalles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"
                        onclick="renderDetalles2(false, '<?php echo $tabla ?>', '<?php echo $columna ?>', '<?php echo $columna2 ?>', '<?php echo $id_actualizar ?>')"></button>
            </div>
            <div class="modal-body" id="body_modal_insertar_detalle_e">
            </div>
        </div>
    </div>
</div>
<div class="container_contactos p-3">
    <?php if ($cerrado == 'si' || (isset($estado) && $estado != 'abierto')) { ?><!-- esta condicion es por si es  aviso o otro tipo de detalle-->
    <div class="col-md-12">
        <table class="table">
            <thead>
            <tr>
                <th scope="col">Código</th>
                <th scope="col">Desc.</th>
                <th scope="col">Cant.</th>
                <th scope="col">Coste</th>
                <th scope="col">Precio</th>
                <th scope="col">% dto.</th>
                <th scope="col">Importe</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($arrayDetalles as $detalle) {
                echo "<tr>";
                echo "<td>" . $detalle['codigo_articulo'] . "</td>";
                echo "<td>" . $detalle['descripcion'] . "</td>";
                echo "<td>" . $detalle['cantidad'] . "</td>";
                echo "<td>" . $detalle['coste'] . "</td>";
                echo "<td>" . $detalle['precio'] . "</td>";
                echo "<td>" . $detalle['dto'] . "</td>";
                echo "<td>" . $detalle['importe'] . "</td>";
                echo "<tr>";
            } ?>
            </tbody>
        </table>
    </div>
    <?php } else { ?>
        <div class="row">
            <div class="col-md-12">
                <label for="select-articulo_e" class="form-label">Artículo</label>
                <div class="row align-items-end mb-2">
                    <div class="col-md-11">
                        <select class="form-select" id="select-articulo_e" onchange="completarDetalle(false)" data-placeholder="Elija un articulo"></select>
                    </div>
                    <!-- <div class="col-md-1">
                        <button type="button" class="btn btn-info w-100" id="btn-ver-articulo-e" onclick="verPrecioAnterior()"><i class="fa-solid fa-eye"></i></button>
                    </div> -->
                </div>
            </div>
            <div class="row g-3 align-items-end" style="padding: 0 !important;margin: 0 !important;">
                <input type="hidden" id="id_articulo_e">
                <div class="col-md-2 mb-3">
                    <label for="codigo_articulo_e" class="form-label">Código</label>
                    <input type="text" class="form-control form-control-sm" id="codigo_articulo_e"
                        oninput="if(this.value != 0)sugerirArticuloPorCodigo(false); if(this.value === '') sugerirArticuloPorCodigo(false);">
                </div>
                <div id="suggestions_e" class="suggestions-box" style="display: none; max-height: 200px; overflow-y: auto;">
                    <table class="table table-hover">
                        <tbody id="suggestions-list_e" class="suggestions-list"></tbody>
                    </table>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="descripcion_articulo_e" class="form-label">Descripción</label>
                    <input type="text" class="form-control form-control-sm" id="descripcion_articulo_e" maxlength="255">
                </div>
                <div class="col-md-2 mb-3" style="display: none;">
                    <label for="unidad_venta_e" class="form-label">U.Venta:</label>
                    <select class="form-select form-select-sm" id="unidad_venta_e">
                        <option value="vunidad">Unidad</option>
                    </select>
                </div>
                <div class="col-md-1 mb-3">
                    <label for="cantidad_articulo_e" class="form-label">Cantidad</label>
                    <input type="text" class="form-control form-control-sm" id="cantidad_articulo_e"
                        onkeyup="calcimp('cantidad_articulo_e','precio_articulo_e','dto_articulo_e','importe_articulo_e');">
                </div>
                <div class="col-md-1 mb-3">
                    <label for="coste_articulo_e" class="form-label">Coste</label>
                    <input type="text" class="form-control form-control-sm" id="coste_articulo_e" value="0"
                        onchange="calcimp('cantidad_articulo_e','precio_articulo_e','dto_articulo_e','importe_articulo_e');">
                </div>
                <div class="col-md-1 mb-3">
                    <label for="precio_articulo_e" class="form-label">Precio</label>
                    <input type="text" class="form-control form-control-sm" id="precio_articulo_e">
                </div>
                <div class="col-md-1 mb-3">
                    <label for="dto_articulo_e" class="form-label">Descuento(%):</label>
                    <div class="input-group">
                        <input type="text" class="form-control form-control-sm" id="dto_articulo_e" aria-describedby="basic-addon2"
                            onChange="suma2(false);" value="0">
                    </div>
                </div>
                <div class="col-md-2 mb-3">
                    <label for="importe_articulo_e" class="form-label">Importe</label>
                    <input type="text" class="form-control form-control-sm" id="importe_articulo_e"
                        onfocus="calcimp('cantidad_articulo_e','precio_articulo_e','dto_articulo_e','importe_articulo_e');"
                        readonly>
                </div>
                <div class="col-md-1 mb-3" style="margin-top: 2.0rem !important;">
                    <button class="btn btn-primary"
                            onclick="addDetalle(event, false)"><i
                                class="fa fa-plus"></i>
                    </button>
                </div>
            </div>
            <div class="col-md-12">
                <div style="overflow: auto;max-height: 300px;border: 1px solid #000000ff;">
                    <table class="table" >
                        <!-- ponemos el head flotante para que siga con el scrooll -->
                        <thead style="position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;">
                        <tr>
                            <th scope="col" style="background-color: #bdbdbdce;">Código</th>
                            <th scope="col" style="background-color: #bdbdbdce;">Desc.</th>
                            <th scope="col" style="background-color: #bdbdbdce;">Cant.</th>
                            <?php if (isset($tabla) && in_array($tabla, ['planes_tratamiento_det', 'presupuestos_det'], true)) { ?>
                                <th scope="col" style="background-color: #bdbdbdce;">Pieza</th>
                            <?php } ?>
                            <th scope="col" style="background-color: #bdbdbdce;text-align:right">Coste</th>
                            <th scope="col" style="background-color: #bdbdbdce;text-align:right">Precio</th>
                            <th scope="col" style="background-color: #bdbdbdce;text-align:right">% dto.</th>
                            <th scope="col" style="background-color: #bdbdbdce;text-align:right">Importe</th>
                            <th scope="col" style="background-color: #bdbdbdce;"></th>
                        </tr>
                        </thead>
                        <tbody id="div_detalle_e" style="border: 1px solid #afafafff;"></tbody>
                    </table>
                    <!--calculo automatico de total de costo , total del valor, total de beneficio y desglose iva -->
                    
                </div>
                <!-- <div class="row">
                        <div class="col-md-2 offset-md-6">
                            <label for="total_costo_e" class="form-label">Total Costo</label>
                            <input type="text" class="form-control form-control-sm" id="total_costo_e" readonly>
                        </div>
                        <div class="col-md-2">
                            <label for="total_valor_e" class="form-label">Total Valor</label>
                            <input type="text" class="form-control form-control-sm" id="total_valor_e" readonly>
                        </div>
                        <div class="col-md-2">
                            <label for="total_beneficio_e" class="form-label">Total Beneficio</label>
                            <input type="text" class="form-control form-control-sm" id="total_beneficio_e" readonly>
                        </div>
                        <div class="col-md-2" style="display: none;">
                            <label for="total_iva_e" class="form-label">Total IVA</label>
                            <input type="hidden" name="total_iva_detalle" class="form-control form-control-sm" id="total_iva_e" readonly>
                        </div>
                    </div>
            </div> -->
        </div>
    <?php } ?>
</div>
