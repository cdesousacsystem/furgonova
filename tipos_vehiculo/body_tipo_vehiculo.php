<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
requerirPermiso('ver_submenu_flota_tipos-de-vehiculo');

$id = (int)($_POST['id_tipo_vehiculo'] ?? 0);
$tipo = ['id_tipo_vehiculo' => 0, 'nombre' => '', 'descripcion' => '', 'precio_dia_base' => '', 'fianza_base' => ''];
if ($id > 0) {
    $stmt = $conex->prepare("SELECT * FROM tipos_vehiculo WHERE id_tipo_vehiculo = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $tipo = $stmt->get_result()->fetch_assoc() ?: $tipo;
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<form id="form_tipo_vehiculo" onsubmit="return false;">
    <input type="hidden" name="id_tipo_vehiculo" value="<?= (int)$tipo['id_tipo_vehiculo'] ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="tipo_nombre" class="form-label">Nombre<span class="required">*</span>:</label>
                <input type="text" class="form-control" id="tipo_nombre" name="nombre" maxlength="100" value="<?= $h($tipo['nombre']) ?>">
            </div>
            <div class="col-md-12 mb-3">
                <label for="tipo_descripcion" class="form-label">Descripción:</label>
                <textarea class="form-control" id="tipo_descripcion" name="descripcion" rows="2" maxlength="255"><?= $h($tipo['descripcion']) ?></textarea>
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio" class="form-label">Precio por día base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio" name="precio_dia_base" value="<?= $h($tipo['precio_dia_base']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_fianza" class="form-label">Fianza base (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_fianza" name="fianza_base" value="<?= $h($tipo['fianza_base']) ?>">
            </div>
            <div class="col-12 small text-muted">
                Se aplican a los vehículos de este tipo que no tengan tarifa o fianza propias.
            </div>
        </div>
    </div>
</form>
