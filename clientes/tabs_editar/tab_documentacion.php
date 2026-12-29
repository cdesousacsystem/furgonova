<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php. Carpetas de clientes/documentacion/<id>/
// (al abrirla por primera vez se crean DNI, CARNET y CONTRATOS).
// Los campos no llevan "name": están dentro de #form_editar_cliente.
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
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaCliente('documentacion', this)" title="Actualizar">
        <i class="fa-solid fa-rotate"></i>
    </button>
</div>
<hr class="my-2">
<div id="lista_directorios"></div>
