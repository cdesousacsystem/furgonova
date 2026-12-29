<?php
define("BD_HOST","localhost");
define("BD_USER","root");
define("BD_PSW","printer2010");
define("BD_NAME","clinica_alejandro");

//define("BD_HOST","localhost");
//define("BD_USER","admin_clinica_alejandro");
//define("BD_PSW","QJ2t@Rykyo@3fdg2");
//define("BD_NAME","clinica_alejandro");

$conex = mysqli_connect(BD_HOST, BD_USER, BD_PSW, BD_NAME);

if (!$conex) {
    die("Error de conexión: " . mysqli_connect_error());
}
mysqli_set_charset($conex, "utf8");