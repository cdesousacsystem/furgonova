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

<form id="form_exportar" method="POST" action="clientes/acciones/exportar_datos.php">
    <div class="card p-3">
        <div class="row">
            <div class="col-12">
                <h6>Filtros:</h6>
            </div>
            <div class="col-md-6 mb-1">
                <label for="nombre" class="form-label">Nombre:</label>
                <input type="text" class="form-control form-control-sm" id="nombre" name="nombre">
            </div>
            <div class="col-md-6 mb-1">
                <label for="apellidos" class="form-label">Apellidos:</label>
                <input type="text" class="form-control form-control-sm" id="apellidos" name="apellidos">
            </div>
            <div class="col-md-6 mb-1">
                <label for="provincia" class="form-label">Provincia:</label>
                <input type="text" class="form-control form-control-sm" id="provincia" name="provincia">
            </div>
            <div class="col-md-6 mb-1">
                <label for="poblacion" class="form-label">Población:</label>
                <input type="text" class="form-control form-control-sm" id="poblacion" name="poblacion">
            </div>
            <div class="col-md-6">
                <label for="select_fuente_captacion_exportar" class="form-label">Fuente de captación:</label>
                <select class="form-select form-select-sm" id="select_fuente_captacion_exportar" name="fuente_captacion" data-placeholder="Seleccione una fuente de captación">
                </select>
            </div>
            <div class="col-md-6">
                <label for="select_preferencia_contacto_exportar" class="form-label">Preferencia de contacto:</label>
                <select class="form-select form-select-sm" id="select_preferencia_contacto_exportar" name="preferencia_contacto" data-placeholder="Seleccione una preferencia de contacto">
                </select>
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