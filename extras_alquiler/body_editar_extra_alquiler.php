<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/extras_alquiler.php";
requerirPermiso('ver_submenu_reservas_extras-de-alquiler');

$id = (int)($_POST['id_extra'] ?? 0);
$stmt = $conex->prepare("SELECT * FROM extras_alquiler WHERE id_extra = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$extra = $stmt->get_result()->fetch_assoc();
if (!$extra) {
    echo '<div class="alert alert-warning m-0">El extra no existe.</div>';
    exit;
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<form id="form_editar_extra_alquiler" onsubmit="return false;">
    <input type="hidden" id="id_extra" name="id_extra" value="<?= (int)$extra['id_extra'] ?>">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12 mb-3">
                <label for="extra_nombre_e" class="form-label">Nombre<span class="required">*</span>:</label>
                <input type="text" class="form-control" id="extra_nombre_e" name="nombre" maxlength="100" value="<?= $h($extra['nombre']) ?>">
            </div>
            <div class="col-md-12 mb-3">
                <label for="extra_descripcion_e" class="form-label">Descripción:</label>
                <textarea class="form-control" id="extra_descripcion_e" name="descripcion" rows="2" maxlength="255"><?= $h($extra['descripcion']) ?></textarea>
            </div>
            <div class="col-md-4 mb-3">
                <label for="extra_precio_e" class="form-label">Precio (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="extra_precio_e" name="precio" value="<?= $h($extra['precio']) ?>">
            </div>
            <div class="col-md-4 mb-3">
                <label for="extra_modo_e" class="form-label">Se cobra<span class="required">*</span>:</label>
                <select class="form-select" id="extra_modo_e" name="modo">
                    <?php foreach (MODOS_EXTRA_ALQUILER as $valor => $texto): ?>
                        <option value="<?= $valor ?>" <?= $extra['modo'] === $valor ? 'selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-3 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="extra_activo_e" name="activo" value="1" <?= (int)$extra['activo'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="extra_activo_e">Se ofrece en reservas nuevas</label>
                </div>
            </div>
            <div class="col-12 small text-muted">
                Por día: precio × cantidad × días de la reserva. Por reserva: precio × cantidad, una sola vez.
                Las reservas que ya tienen este extra conservan el precio y la forma de cobro con que se añadió.
            </div>
        </div>
    </div>
</form>
