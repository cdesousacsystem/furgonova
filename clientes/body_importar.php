<?php require_once __DIR__ . '/../includes/auth_ajax.php';
requerirPermiso('crear_cliente');
require_once "../includes/conex.php";

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$sql_fuentes = "SELECT * FROM fuentes_captacion";
$resultado_fuentes = $conex->query($sql_fuentes);

$sql_preferencias = "SELECT * FROM preferencias_contacto";
$resultado_preferencias = $conex->query($sql_preferencias);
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
                <div class="col-md-6">
                    <h6 class="mt-2">Fuentes de captación</h6>
                    <ul class="list-group list-group-sm">
                        <?php while($fuente = $resultado_fuentes->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $fuente['descripcion'] ?></span>
                                <span class="badge bg-primary"><?= $fuente['id'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>

                <!-- Preferencias de contacto -->
                <div class="col-md-6">
                    <h6 class="mt-2">Preferencias de contacto</h6>
                    <ul class="list-group list-group-sm">
                        <?php while($pref = $resultado_preferencias->fetch_assoc()): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= $pref['descripcion'] ?></span>
                                <span class="badge bg-success"><?= $pref['id'] ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>