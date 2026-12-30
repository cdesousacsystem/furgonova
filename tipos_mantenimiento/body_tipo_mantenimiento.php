<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
requerirPermiso('ver_submenu_flota_tipos-de-mantenimiento');

$id = (int)($_POST['id_tipo_mantenimiento'] ?? 0);
$tipo = ['id_tipo_mantenimiento' => 0, 'nombre' => '', 'descripcion' => '', 'intervalo_km' => '', 'intervalo_meses' => '', 'es_itv' => 0];
if ($id > 0) {
    $stmt = $conex->prepare("SELECT * FROM tipos_mantenimiento WHERE id_tipo_mantenimiento = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $tipo = $stmt->get_result()->fetch_assoc() ?: $tipo;
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<form id="form_tipo_mantenimiento" onsubmit="return false;">
    <input type="hidden" name="id_tipo_mantenimiento" value="<?= (int)$tipo['id_tipo_mantenimiento'] ?>">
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
                <label for="tipo_intervalo_km" class="form-label">Se repite cada (km):</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_intervalo_km" name="intervalo_km" value="<?= $h($tipo['intervalo_km']) ?>" placeholder="No se repite por km">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_intervalo_meses" class="form-label">Se repite cada (meses):</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_intervalo_meses" name="intervalo_meses" value="<?= $h($tipo['intervalo_meses']) ?>" placeholder="No se repite por tiempo">
            </div>
            <div class="col-md-12 mb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="tipo_es_itv" name="es_itv" value="1" <?= $tipo['es_itv'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="tipo_es_itv">Es la ITV: al realizarlo, su próxima fecha pasa a ser la fecha de ITV del vehículo.</label>
                </div>
            </div>
            <div class="col-12 small text-muted">
                Al marcar un mantenimiento de este tipo como realizado se calcula cuándo toca el siguiente (lo que llegue antes: los km o la fecha).
            </div>
        </div>
    </div>
</form>
