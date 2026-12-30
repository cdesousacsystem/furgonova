<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
requerirPermiso('ver_submenu_flota_tipos-de-vehiculo');

$id = (int)($_POST['id_tipo_vehiculo'] ?? 0);
$stmt = $conex->prepare("SELECT * FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$tipo = $stmt->get_result()->fetch_assoc();
if (!$tipo) {
    echo '<div class="alert alert-warning m-0">El tipo de vehículo no existe.</div>';
    exit;
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<form id="form_editar_tipo_vehiculo" onsubmit="return false;">
    <input type="hidden" id="id_tipo_vehiculo" name="id_tipo_vehiculo" value="<?= (int)$tipo['id_tipo_vehiculo'] ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="tipo_nombre_e" class="form-label">Nombre<span class="required">*</span>:</label>
                <input type="text" class="form-control" id="tipo_nombre_e" name="nombre" maxlength="100" value="<?= $h($tipo['nombre']) ?>">
            </div>
            <div class="col-md-12 mb-3">
                <label for="tipo_descripcion_e" class="form-label">Descripción:</label>
                <textarea class="form-control" id="tipo_descripcion_e" name="descripcion" rows="2" maxlength="255"><?= $h($tipo['descripcion']) ?></textarea>
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio_e" class="form-label">Precio por día base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio_e" name="precio_dia_base" value="<?= $h($tipo['precio_dia_base']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_fianza_e" class="form-label">Fianza base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_fianza_e" name="fianza_base" value="<?= $h($tipo['fianza_base']) ?>">
            </div>
            <div class="col-12 small text-muted">
                Se aplican a los vehículos de este tipo que no tengan tarifa o fianza propias.
            </div>
        </div>
    </div>
</form>
