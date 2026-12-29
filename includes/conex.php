<?php
// La configuración (BD, SMTP, marca) vive en includes/config.php, que no se versiona.
require_once __DIR__ . '/config_loader.php';

$conex = mysqli_connect(BD_HOST, BD_USER, BD_PSW, BD_NAME);

if (!$conex) {
    die("Error de conexión: " . mysqli_connect_error());
}
mysqli_set_charset($conex, "utf8");
