<?php
// Carga includes/config.php una sola vez. Usar en lugar de conex.php
// cuando solo se necesitan las constantes (marca, SMTP) y no la BD.
if (!defined('BD_HOST')) {
    $rutaConfig = __DIR__ . '/config.php';
    if (!file_exists($rutaConfig)) {
        die('Falta includes/config.php. Copie includes/config.example.php y rellénelo.');
    }
    require_once $rutaConfig;
}
