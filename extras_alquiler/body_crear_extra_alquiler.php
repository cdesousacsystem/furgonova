<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/extras_alquiler.php";
requerirPermiso('crear_extra-alquiler');
?>
<form id="form_crear_extra_alquiler" onsubmit="return false;">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="extra_nombre" class="form-label">Nombre<span class="required">*</span>:</label>
                <input type="text" class="form-control" id="extra_nombre" name="nombre" maxlength="100">
            </div>
            <div class="col-md-12 mb-3">
                <label for="extra_descripcion" class="form-label">Descripción:</label>
                <textarea class="form-control" id="extra_descripcion" name="descripcion" rows="2" maxlength="255"></textarea>
            </div>
            <div class="col-md-4 mb-3">
                <label for="extra_precio" class="form-label">Precio (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="extra_precio" name="precio">
            </div>
            <div class="col-md-4 mb-3">
                <label for="extra_modo" class="form-label">Se cobra<span class="required">*</span>:</label>
                <select class="form-select" id="extra_modo" name="modo">
                    <?php foreach (MODOS_EXTRA_ALQUILER as $valor => $texto): ?>
                        <option value="<?= $valor ?>"><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-3 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="extra_activo" name="activo" value="1" checked>
                    <label class="form-check-label" for="extra_activo">Se ofrece en reservas nuevas</label>
                </div>
            </div>
            <div class="col-12 small text-muted">
                Por día: precio × cantidad × días de la reserva. Por reserva: precio × cantidad, una sola vez.
            </div>
        </div>
    </div>
</form>
