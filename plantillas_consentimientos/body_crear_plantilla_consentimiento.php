<?php
require_once __DIR__ . "/documentos_consentimientos.php";
require_once __DIR__ . "/asegurar_campos_plantillas_consentimientos.php";
require_once __DIR__ . "/../includes/conex.php";
asegurarCamposPlantillasConsentimientos($conex);
?>
<form enctype="multipart/form-data" id="form_crear_plantilla_consentimiento">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-6 mb-2">
                <label for="nombre" class="form-label">Nombre: <span class="required">*</span></label>
                <input type="text" class="form-control form-control-sm" id="nombre" name="nombre">
            </div>
            <div class="col-md-6 mb-2">
                <label for="select_especialidad" class="form-label">Especialidad: <span class="required">*</span></label>
                <select class="form-select" id="select_especialidad" name="id_especialidad" data-placeholder="Seleccione una especialidad">
                </select>
            </div>
            <div class="col-md-6 mb-2">
                <label for="nombre_html" class="form-label">Documento HTML:</label>
                <select class="form-select form-select-sm" id="nombre_html" name="nombre_html" data-placeholder="Seleccione un documento">
                    <?php pintarOpcionesDocumentosConsentimiento(); ?>
                </select>
            </div>
            <div class="col-md-12 mt-2">
                <label class="form-label">Campos a solicitar en la firma:</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="nombre_paciente" name="nombre_paciente" value="1">
                <label class="form-check-label" for="nombre_paciente">Nombre paciente</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="cif" name="cif" value="1">
                <label class="form-check-label" for="cif">CIF / DNI</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="firma" name="firma" value="1">
                <label class="form-check-label" for="firma">Firma</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="fecha_actual" name="fecha_actual" value="1">
                <label class="form-check-label" for="fecha_actual">Fecha actual</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="nombre_tecnico" name="nombre_tecnico" value="1">
                <label class="form-check-label" for="nombre_tecnico">Nombre tecnico</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="lopd" name="lopd" value="1">
                <label class="form-check-label" for="lopd">LOPD</label>
            </div>
        </div>
    </div>
</form>
