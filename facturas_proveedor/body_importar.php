<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Aseguramos una conexión explícita para listar los IDs de referencia.
$conex = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$sql_proveedores = "SELECT id, nombre_fiscal FROM proveedores ORDER BY nombre_fiscal";
$resultado_proveedores = $conex->query($sql_proveedores);

$sql_formas_pago = "SELECT forma_pago, nombre FROM formas_pago ORDER BY nombre";
$resultado_formas_pago = $conex->query($sql_formas_pago);

$sql_especialidades = "SELECT id, nombre FROM especialidades ORDER BY nombre";
$resultado_especialidades = $conex->query($sql_especialidades);
?>

<form enctype="multipart/form-data" id="form_importar_factura_proveedor">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <label for="archivo" class="form-label">Archivo:</label>
                <input type="file" class="form-control form-control-sm" id="archivo" name="archivo" accept="text/csv,.csv">
            </div>
            <div class="col-12 mt-3">
                <div class="alert alert-info mb-0">
                    El CSV debe incluir los IDs de <strong>proveedor</strong> y <strong>método de pago</strong>.
                </div>
            </div>
        </div>
        <div class="card p-3 mt-3" style="background-color: #0dcaf01c">
            <h6>Información de referencia (IDs):</h6>

            <div class="row">
                <div class="col-md-4">
                    <h6 class="mt-2">Proveedores</h6>
                    <ul class="list-group list-group-sm">
                        <?php while ($proveedor = $resultado_proveedores->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $proveedor['nombre_fiscal'] ?></span>
                                <span class="badge bg-primary"><?= $proveedor['id'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="mt-2">Formas de pago</h6>
                    <ul class="list-group list-group-sm">
                        <?php while ($formaPago = $resultado_formas_pago->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $formaPago['nombre'] ?></span>
                                <span class="badge bg-success"><?= $formaPago['forma_pago'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="mt-2">Especialidades</h6>
                    <ul class="list-group list-group-sm">
                        <?php while ($especialidad = $resultado_especialidades->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $especialidad['nombre'] ?></span>
                                <span class="badge bg-secondary"><?= $especialidad['id'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>
