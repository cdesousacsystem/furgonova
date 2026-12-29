<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><!-- listamos todas las carpetas de la carpeta documentacion cuyo nombre sea igual que el id_proveedor -->
<form enctype="multipart/form-data" id="form_crear_directorio_proveedor">
    <div class="row">
        <?php if (comprobarPermiso('crear_directorio')):?>
            <div class="col-md-3 mb-1" style="padding-right: 0;">
                <input type="text" id="nuevo_directorio_proveedor" name="nuevo_directorio" class="form-control form-control-sm" placeholder="Nombre del nuevo directorio" required />
            </div>
            <div class="col-md-1 mb-1" style="padding-left: 0;">
                <button type="button" class="btn btn-primary btn-sm" onclick="crearDirectorioProveedor()"><i class="fa fa-folder-plus" aria-hidden="true"></i></button>
            </div>
        <?php endif;?>
        <?php if (comprobarPermiso('crear_archivo')):?>
            <div class="col-md-3 mb-1" style="padding-right: 0;">
                <input type="file" id="nuevo_archivo_proveedor" name="nuevo_archivo" class="form-control form-control-sm" placeholder="Arrastre o seleccione el archivo" required />
            </div>
            <div class="col-md-1 mb-1" style="padding-left: 0;">
                <button type="button" class="btn btn-primary btn-sm" onclick="crearArchivoProveedor()"><i class="fa-solid fa-file-circle-plus"></i></button>
            </div>
        <?php endif;?>
    </div>
</form>

<hr>
<div id="lista_directorios_proveedor"></div>
