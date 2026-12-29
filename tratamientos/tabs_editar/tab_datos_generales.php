<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="row mb-3">
    <div class="col-md-6 mb-1">
        <label for="descripcion" class="form-label">Descripcion <span class="required">* </span>:</label>
        <input type="text" class="form-control form-control-sm" id="descripcion_e" name="descripcion"
               value="<?php echo $tratamiento['descripcion1']; ?>">
    </div>
    <div class="col-md-3 mb-1">
        <label for="codigo" class="form-label">Codigo <span class="required">* </span>:</label>
        <input type="text" class="form-control form-control-sm" id="codigo_e" name="codigo"
               value="<?php echo $tratamiento['codigo_articulo']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="duracion" class="form-label">Duración (min) <span class="required">* </span>:</label>
        <input type="number" class="form-control form-control-sm" id="duracion_e" name="duracion"
               value="<?php echo $tratamiento['duracion']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="pvp" class="form-label">PVP <span class="required">* </span>:</label>
        <!-- dos decimales -->
        <input type="number" class="form-control form-control-sm" id="pvp_e" name="pvp" step="0.01"
               value="<?php echo number_format($tratamiento['pvp1'], 2, '.', ''); ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="select-especialidad" class="form-label">Especialidad <span class="required">* </span>:</label>
        <select class="form-select" id="select-especialidad_e" name="especialidad"
                data-placeholder="Seleccione especialidad">
        </select>
    </div>
    <div class="col-md-1 mb-1">
        <label for="color" class="form-label">Color:</label>
        <input type="color" class="form-control form-control-sm" id="color" name="color"
               value="<?php echo $tratamiento['color']; ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="imagen" class="form-label">Imagen:</label>
        <input type="file" class="form-control form-control-sm" id="imagen_tratamiento_e" name="imagen" accept="image/*"
               oninput="renderImagenEnDiv('imagen_tratamiento_e', 'preview_tratamiento_e')">
    </div>
    <div class="col-md-1 mb-1">
        <label for="web" class="form-label">Web:</label>
        <input type="checkbox" class="form-check-input" id="web_e"
               name="web" <?php echo $tratamiento['web'] === '1' ? 'checked' : ''; ?>>
    </div>
    <div class="col-md-2 mb-1">
        <label for="unico_web_e" class="form-label">Recurso unico web:</label>
        <input type="checkbox" class="form-check-input" id="unico_web_e"
               name="unico_web" <?php echo (int)($tratamiento['unico_web'] ?? 0) === 1 ? 'checked' : ''; ?>>
    </div>
    <?php
    $urlImagen = "img_tratamientos/" . $tratamiento['id_articulo'] . ".jpg";
    if (file_exists($urlImagen)) {
        $urlImagen = 'tratamientos/' . $urlImagen . "?t=" . time();// Agrega un timestamp para evitar caché
        $display = 'block';
    } else {
        $urlImagen = ""; // Imagen por defecto si no existe
        $display = 'none';
    }

    ?>
    <div id="contenedor_imagen_tratamiento" style="display: <?php echo $display; ?>;">
        <img id="preview_tratamiento_e" src="<?php echo $urlImagen; ?>" alt="Vista previa" style="max-width: 300px;">
        <?php if (comprobarPermiso('borrar_foto-tratamiento')): ?>
            <div class="mt-2">
                <button type="button" class="btn btn-danger btn-sm"
                        onclick="borrarFotoTratamiento(<?php echo (int)$tratamiento['id_articulo']; ?>)">
                    <i class="fa-solid fa-trash-can"></i>&nbsp;Borrar foto
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>
