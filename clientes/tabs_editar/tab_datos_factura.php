<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php: usa $row y h().
?>
<div class="row">
    <div class="col-md-12 mb-3">
        <button type="button" class="btn btn-primary btn-sm" onclick="cargarDatosCliente(event)">
            <i class="fa-solid fa-copy"></i> Copiar los datos generales del cliente
        </button>
    </div>
    <div class="col-md-6 mb-3">
        <label for="nom_factura" class="form-label">Nombre:</label>
        <input type="text" class="form-control form-control-sm" id="nom_factura" name="nom_factura" value="<?= h($row['nom_factura']) ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="cif_factura" class="form-label">NIF/CIF:</label>
        <input type="text" class="form-control form-control-sm" id="cif_factura" name="cif_factura" value="<?= h($row['cif_factura']) ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="tel_factura" class="form-label">Teléfono:</label>
        <input type="text" class="form-control form-control-sm" id="tel_factura" name="tel_factura" value="<?= h($row['tel_factura']) ?>">
    </div>
    <div class="col-md-5 mb-3">
        <label for="direccion_factura" class="form-label">Dirección:</label>
        <input type="text" class="form-control form-control-sm" id="direccion_factura" name="direccion_factura" value="<?= h($row['dir_factura']) ?>">
    </div>
    <div class="col-md-1 mb-3">
        <label for="cp_factura" class="form-label">CP:</label>
        <input type="text" class="form-control form-control-sm" id="cp_factura" name="cp_factura" value="<?= h($row['cp_factura']) ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="poblacion_factura" class="form-label">Población:</label>
        <input type="text" class="form-control form-control-sm" id="poblacion_factura" name="poblacion_factura" value="<?= h($row['pob_factura']) ?>">
    </div>
    <div class="col-md-3 mb-3">
        <label for="provincia_factura" class="form-label">Provincia:</label>
        <input type="text" class="form-control form-control-sm" id="provincia_factura" name="provincia_factura" value="<?= h($row['prov_factura']) ?>">
    </div>
</div>
