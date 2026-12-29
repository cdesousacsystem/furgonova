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

<form enctype="multipart/form-data" id="form_importar">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <label for="archivo" class="form-label">Archivo:</label>
                <input type="file" class="form-control form-control-sm" id="archivo" name="archivo" accept="text/csv">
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