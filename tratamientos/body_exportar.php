<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$sql_especialidades = "SELECT * FROM especialidades";
$resultado_especialidades = $conex->query($sql_especialidades);
?>

<form id="form_exportar" method="POST" action="tratamientos/acciones/exportar_datos.php">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <h6>Filtros:</h6>
            </div>
            <div class="col-md-6">
                <label for="descripcion" class="form-label">Descripción:</label>
                <input type="text" class="form-control form-control-sm" id="descripcion" name="descripcion">
            </div>
            <div class="col-md-6">
                <label for="select-especialidad_exportar" class="form-label">Especialidad:</label>
                <select class="form-select form-select-sm" id="select-especialidad_exportar" name="especialidad"
                        data-placeholder="Seleccione especialidad">
                </select>
            </div>
        </div>
        <div class="card p-3 mt-3" style="background-color: #0dcaf01c">
            <h6>Información de referencia (IDs):</h6>

            <div class="row">
                <!-- Fuentes de captación -->
                <div class="col-md-12">
                    <h6 class="mt-2">Especialidades</h6>
                    <ul class="list-group list-group-sm">
                        <?php while ($especialidad = $resultado_especialidades->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $especialidad['nombre'] ?></span>
                                <span class="badge bg-primary"><?= $especialidad['id'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>