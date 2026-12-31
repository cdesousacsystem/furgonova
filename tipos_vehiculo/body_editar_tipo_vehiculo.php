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
            <div class="col-12 small text-muted mb-3">
                Se aplican a los vehículos de este tipo que no tengan tarifa o fianza propias.
            </div>
            <div class="col-12"><h6 class="border-bottom pb-1">Km y combustible</h6></div>
            <div class="col-md-6 mb-3">
                <label for="tipo_km_dia_e" class="form-label">Km incluidos por día:</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_km_dia_e" name="km_dia_incluidos" placeholder="Sin límite" value="<?= $h($tipo['km_dia_incluidos']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio_km_e" class="form-label">Precio por km de más (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio_km_e" name="precio_km_extra" value="<?= $h($tipo['precio_km_extra']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_deposito_e" class="form-label">Capacidad del depósito (litros):</label>
                <input type="text" inputmode="numeric" class="form-control" id="tipo_deposito_e" name="deposito_litros" value="<?= $h($tipo['deposito_litros']) ?>">
            </div>
            <div class="col-md-6 mb-3">
                <label for="tipo_precio_litro_e" class="form-label">Precio por litro de combustible que falte (€):</label>
                <input type="text" inputmode="decimal" class="form-control" id="tipo_precio_litro_e" name="precio_litro_combustible" value="<?= $h($tipo['precio_litro_combustible']) ?>">
            </div>
            <div class="col-12 small text-muted">
                Se copian a cada reserva al crearla, y en la reserva se pueden cambiar: las reservas ya hechas no cambian
                si se modifican aquí. Al devolver el vehículo se cobran los km por encima de los incluidos (km por día × días)
                y el combustible que falte respecto a la salida.
            </div>
        </div>
    </div>
</form>
