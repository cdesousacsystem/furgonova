<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/validaciones.php";
require_once __DIR__ . "/../includes/fotos_identidad.php";
requerirPermiso('crear_cliente');
// Alta de cliente, con las fotos del DNI y del carné. Los datos financieros, de factura, conductores y documentación
// se completan en la ficha, que se abre al guardar.
?>
<form enctype="multipart/form-data" id="form_crear_cliente" onsubmit="return false;">
    <datalist id="lista_nacionalidades_alta">
        <option value="Española"><option value="Portuguesa"><option value="Francesa"><option value="Italiana">
        <option value="Alemana"><option value="Británica"><option value="Rumana"><option value="Marroquí">
    </datalist>
    <div class="row mb-3 p-3">
        <div class="col-md-4 mb-1">
            <label for="nombre" class="form-label">Nombre o razón social<span class="required">*</span>:</label>
            <input type="text" class="form-control form-control-sm" id="nombre" name="nombre" maxlength="100">
        </div>
        <div class="col-md-4 mb-1">
            <label for="apellidos" class="form-label">Apellidos:</label>
            <input type="text" class="form-control form-control-sm" id="apellidos" name="apellidos" maxlength="100">
        </div>
        <div class="col-md-2 mb-1">
            <label for="select-tipo" class="form-label">Tipo:</label>
            <select class="form-select form-select-sm" id="select-tipo" name="tipo_cliente" data-placeholder="Elija un tipo">
            </select>
        </div>
        <div class="col-md-2 mb-1">
            <label for="fecha_alta" class="form-label">Fecha alta:</label>
            <input type="date" class="form-control form-control-sm" id="fecha_alta" name="fecha_alta" value="<?= date('Y-m-d') ?>">
        </div>

        <div class="col-md-2 mb-1">
            <label for="tipo_documento" class="form-label">Tipo documento:</label>
            <select class="form-select form-select-sm" id="tipo_documento" name="tipo_documento"
                    onchange="actualizarFotosIdentidad('#fotos_identidad_alta', this.value)">
                <?php foreach (TIPOS_DOCUMENTO_CLIENTE as $tipoDocumento): ?>
                    <option value="<?= $tipoDocumento ?>"><?= $tipoDocumento ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-1">
            <label for="nif" class="form-label">Nº documento:</label>
            <input type="text" class="form-control form-control-sm" id="nif" name="nif" maxlength="15">
        </div>
        <div class="col-md-2 mb-1">
            <label for="nacionalidad" class="form-label">Nacionalidad:</label>
            <input type="text" class="form-control form-control-sm" id="nacionalidad" name="nacionalidad" maxlength="60"
                   list="lista_nacionalidades_alta" placeholder="Española">
        </div>
        <div class="col-md-2 mb-1">
            <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento:</label>
            <input type="date" class="form-control form-control-sm" id="fecha_nacimiento" name="fecha_nacimiento"
                   onchange="calcularEdad(this.value, true)">
        </div>
        <div class="col-md-1 mb-1">
            <label for="edad" class="form-label">Edad:</label>
            <input type="text" class="form-control form-control-sm" id="edad" readonly>
        </div>
        <div class="col-md-3 mb-1 mt-4">
            <input class="form-check-input" type="checkbox" id="bloquear_ventas" name="bloquear_ventas" value="s">
            <label class="form-check-label" for="bloquear_ventas">Bloquear reservas</label>
        </div>

        <div class="col-md-4 mb-1">
            <label for="direccion" class="form-label">Dirección:</label>
            <input type="text" class="form-control form-control-sm" id="direccion" name="direccion" maxlength="100">
        </div>
        <div class="col-md-1 mb-1">
            <label for="cp" class="form-label">CP:</label>
            <input type="text" class="form-control form-control-sm" id="cp" name="cp" maxlength="6">
        </div>
        <div class="col-md-4 mb-1">
            <label for="poblacion" class="form-label">Población:</label>
            <input type="text" class="form-control form-control-sm" id="poblacion" name="poblacion" maxlength="100">
        </div>
        <div class="col-md-3 mb-1">
            <label for="provincia" class="form-label">Provincia:</label>
            <input type="text" class="form-control form-control-sm" id="provincia" name="provincia" maxlength="100">
        </div>

        <div class="col-md-2 mb-1">
            <label for="telefono" class="form-label">Teléfono:</label>
            <input type="text" class="form-control form-control-sm" id="telefono" name="telefono">
        </div>
        <div class="col-md-2 mb-1">
            <label for="movil" class="form-label">Móvil:</label>
            <input type="text" class="form-control form-control-sm" id="movil" name="movil">
        </div>
        <div class="col-md-4 mb-1">
            <label for="email" class="form-label">Email:</label>
            <input type="email" class="form-control form-control-sm" id="email" name="email">
        </div>
        <div class="col-md-2 mb-1">
            <label for="select_preferencia_contacto" class="form-label">Preferencia de contacto:</label>
            <select class="form-select form-select-sm" id="select_preferencia_contacto" name="preferencia_contacto" data-placeholder="Seleccione una preferencia">
            </select>
        </div>
        <div class="col-md-2 mb-1">
            <label for="select_fuente_captacion" class="form-label">Fuente de captación:</label>
            <select class="form-select form-select-sm" id="select_fuente_captacion" name="fuente_captacion" data-placeholder="Seleccione una fuente">
            </select>
        </div>

        <div class="col-md-6 mb-1">
            <label for="avisos" class="form-label">Aviso (se muestra al abrir la ficha):</label>
            <textarea class="form-control form-control-sm" id="avisos" name="avisos" rows="3" maxlength="255"></textarea>
        </div>
        <div class="col-md-6 mb-1">
            <label for="obs" class="form-label">Observaciones:</label>
            <textarea class="form-control form-control-sm" id="obs" name="obs" rows="3"></textarea>
        </div>

        <div class="col-md-12 mt-2" id="fotos_identidad_alta">
            <div class="border rounded p-2">
                <div class="fw-bold small mb-1"><i class="fa-solid fa-id-card"></i> Fotos del documento y del carné de conducir</div>
                <div class="small text-muted mb-2">Foto o PDF de cada cara. Si el cliente es una empresa (CIF), las fotos se piden a cada conductor.</div>
                <input type="hidden" name="con_fotos_identidad" value="1">
                <?= fotosIdentidadCampos('alta_foto_', 'foto_') ?>
            </div>
        </div>
    </div>
</form>
