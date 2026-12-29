<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="row mb-3">
    <div class="col-md-6 mb-1">
        <label for="descripcion" class="form-label">Descripcion <span class="required">* </span>:</label>
        <input type="text" class="form-control form-control-sm" id="descripcion" name="descripcion">
    </div>
    <div class="col-md-3 mb-1">
        <label for="codigo" class="form-label">Codigo <span class="required">* </span>:</label>
        <input type="text" class="form-control form-control-sm" id="codigo" name="codigo">
    </div>
    <div class="col-md-2 mb-1">
        <label for="duracion" class="form-label">Duración (min) <span class="required">* </span>:</label>
        <input type="number" class="form-control form-control-sm" id="duracion" name="duracion">
    </div>
    <div class="col-md-2 mb-1">
        <label for="pvp" class="form-label">PVP <span class="required">* </span>:</label>
        <input type="number" class="form-control form-control-sm" id="pvp" name="pvp" step="0.01">
    </div>
    <div class="col-md-4 mb-1">
        <label for="select-especialidad" class="form-label">Especialidad <span class="required">* </span>:</label>
        <select class="form-select form-select-sm" id="select-especialidad" name="especialidad"
                data-placeholder="Seleccione especialidad">
        </select>
    </div>
    <div class="col-md-1 mb-1">
        <label for="color" class="form-label">Color:</label>
        <input type="color" class="form-control form-control-sm" id="color" name="color" value="#ff0000">
    </div>
    <div class="col-md-4 mb-1">
        <label for="imagen" class="form-label">Imagen:</label>
        <input type="file" class="form-control form-control-sm" id="imagen_tratamiento" name="imagen" accept="image/*"
               oninput="renderImagenEnDiv('imagen_tratamiento', 'preview_tratamiento')">
    </div>
    <div class="col-md-1 mb-1">
        <label for="web" class="form-label">Web:</label>
        <input type="checkbox" class="form-check-input" id="web" name="web">
    </div>
    <div class="col-md-2 mb-1">
        <label for="unico_web" class="form-label">Recurso unico web:</label>
        <input type="checkbox" class="form-check-input" id="unico_web" name="unico_web">
    </div>
    <img id="preview_tratamiento" src="#" alt="Vista previa" style="max-width: 300px; display: none;">
</div>
