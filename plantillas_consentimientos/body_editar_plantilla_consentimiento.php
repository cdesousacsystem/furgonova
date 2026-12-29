<?php
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/documentos_consentimientos.php";
require_once __DIR__ . "/asegurar_campos_plantillas_consentimientos.php";

asegurarCamposPlantillasConsentimientos($conex);

$idPlantilla = isset($_REQUEST["id_plantilla_consentimiento"]) ? (int)$_REQUEST["id_plantilla_consentimiento"] : 0;
$sql = "SELECT * FROM tipos_consentimiento WHERE id = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $idPlantilla);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    echo '<div class="alert alert-danger">No se encontro la plantilla.</div>';
    exit;
}
?>
<form enctype="multipart/form-data" id="form_editar_plantilla_consentimiento">
    <input type="hidden" id="id_plantilla_consentimiento" name="id_plantilla_consentimiento" value="<?php echo (int)$idPlantilla; ?>">
    <input type="hidden" id="id_especialidad_actual_e" name="id_especialidad_actual" value="<?php echo (int)($row['id_especialidad'] ?? 0); ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-6 mb-2">
                <label for="nombre_e" class="form-label">Nombre: <span class="required">*</span></label>
                <input type="text" class="form-control form-control-sm" id="nombre_e" name="nombre" value="<?php echo htmlspecialchars($row['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label for="select_especialidad_e" class="form-label">Especialidad: <span class="required">*</span></label>
                <select class="form-select form-select-sm" id="select_especialidad_e" name="id_especialidad" data-placeholder="Seleccione una especialidad">
                </select>
            </div>
            <div class="col-md-6 mb-2">
                <label for="nombre_html_e" class="form-label">Documento HTML:</label>
                <select class="form-select form-select-sm" id="nombre_html_e" name="nombre_html" data-placeholder="Seleccione un documento">
                    <?php pintarOpcionesDocumentosConsentimiento((string)($row['nombre_html'] ?? '')); ?>
                </select>
            </div>
            <div class="col-md-12 mt-2">
                <label class="form-label">Campos a solicitar en la firma:</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="nombre_paciente_e" name="nombre_paciente" value="1" <?php echo ((int)($row['nombre_paciente'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="nombre_paciente_e">Nombre paciente</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="cif_e" name="cif" value="1" <?php echo ((int)($row['dni_paciente'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="cif_e">CIF / DNI</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="firma_e" name="firma" value="1" <?php echo ((int)($row['firma'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="firma_e">Firma</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="fecha_actual_e" name="fecha_actual" value="1" <?php echo ((int)($row['fecha_actual'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="fecha_actual_e">Fecha actual</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="nombre_tecnico_e" name="nombre_tecnico" value="1" <?php echo ((int)($row['nombre_tecnico'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="nombre_tecnico_e">Nombre tecnico</label>
            </div>
            <div class="col-md-4 mb-2">
                <input class="form-check-input" type="checkbox" id="lopd_e" name="lopd" value="1" <?php echo ((int)($row['lopd'] ?? 0) === 1) ? 'checked' : ''; ?>>
                <label class="form-check-label" for="lopd_e">LOPD</label>
            </div>
        </div>
    </div>
</form>
