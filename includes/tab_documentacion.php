<?php
// Pestaña de documentación de una ficha (la incluye el body_editar_* de cada módulo).
// Los campos no llevan "name": están dentro del formulario de la ficha y no deben
// enviarse al guardarla. El JS es assets/js/documentacion.js.
// Variable opcional: $ayudaDocumentacion (texto bajo los controles).
require_once __DIR__ . '/documentacion.php';
if (!function_exists('comprobarPermiso')) {
    require_once __DIR__ . '/funciones.php';
}
?>
<div class="d-flex justify-content-between align-items-start mb-2 gap-2 flex-wrap">
    <div class="row g-1 flex-grow-1">
        <?php if (comprobarPermiso('crear_directorio')): ?>
            <div class="col-md-4 d-flex">
                <input type="text" id="nuevo_directorio" class="form-control form-control-sm" placeholder="Nombre de la nueva carpeta">
                <button type="button" class="btn btn-primary btn-sm ms-1" onclick="crearDirectorio()" title="Crear carpeta">
                    <i class="fa fa-folder-plus" aria-hidden="true"></i>
                </button>
            </div>
        <?php endif; ?>
        <?php if (comprobarPermiso('crear_archivo')): ?>
            <div class="col-md-5 d-flex">
                <input type="file" id="nuevo_archivo" class="form-control form-control-sm"
                       accept="<?= '.' . implode(',.', DOCUMENTACION_EXTENSIONES) ?>">
                <button type="button" class="btn btn-primary btn-sm ms-1" onclick="crearArchivo()" title="Subir archivo">
                    <i class="fa-solid fa-file-circle-plus"></i>
                </button>
            </div>
        <?php endif; ?>
    </div>
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="refrescarDocumentacion(this)" title="Actualizar">
        <i class="fa-solid fa-rotate"></i>
    </button>
</div>
<?php if (!empty($ayudaDocumentacion)): ?>
    <div class="small text-muted mb-1"><?= htmlspecialchars($ayudaDocumentacion) ?></div>
<?php endif; ?>
<hr class="my-2">
<div id="lista_directorios"></div>
