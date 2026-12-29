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

<form id="form_exportar_factura_proveedor" method="POST" action="facturas_proveedor/acciones/exportar_datos.php">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <h6>Filtros:</h6>
            </div>
            <div class="col-md-4 mb-2">
                <label for="numero_documento" class="form-label">Número de documento:</label>
                <input type="text" class="form-control form-control-sm" id="numero_documento" name="numero_documento">
            </div>
            <div class="col-md-4 mb-2">
                <label for="select_proveedor_exportar" class="form-label">Proveedor:</label>
                <select class="form-select form-select-sm" id="select_proveedor_exportar" name="proveedor" data-placeholder="Seleccione un proveedor"></select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="select_especialidad_exportar" class="form-label">Especialidad:</label>
                <select class="form-select form-select-sm" id="select_especialidad_exportar" name="especialidad" data-placeholder="Seleccione una especialidad"></select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="select_forma_pago_exportar" class="form-label">Método de pago:</label>
                <select class="form-select form-select-sm" id="select_forma_pago_exportar" name="metodo_pago" data-placeholder="Seleccione un método de pago"></select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="estado" class="form-label">Estado:</label>
                <select class="form-select form-select-sm" id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="pagada">Pagada</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="gasto_inversion" class="form-label">Gasto / Inversión:</label>
                <select class="form-select form-select-sm" id="gasto_inversion" name="gasto_inversion">
                    <option value="">Todos</option>
                    <option value="gasto">Gasto</option>
                    <option value="inversion">Inversión</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="fijo_variable" class="form-label">Fijo / Variable:</label>
                <select class="form-select form-select-sm" id="fijo_variable" name="fijo_variable">
                    <option value="">Todos</option>
                    <option value="fijo">Fijo</option>
                    <option value="variable">Variable</option>
                    <option value="extraordinario">Extraordinario</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label for="fecha_inicio" class="form-label">Fecha inicio:</label>
                <input type="date" class="form-control form-control-sm" id="fecha_inicio" name="fecha_inicio">
            </div>
            <div class="col-md-4 mb-2">
                <label for="fecha_fin" class="form-label">Fecha fin:</label>
                <input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin">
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
