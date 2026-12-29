<?php
// Plantilla de configuración. Copiar a includes/config.php (no versionado) y rellenar.

// Base de datos
define('BD_HOST', 'localhost');
define('BD_USER', 'root');
define('BD_PSW', '');
define('BD_NAME', 'furgonova');

// Correo saliente (SMTP). Si SMTP_HOST está vacío no se envían correos.
define('SMTP_HOST', '');
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'ssl');   // 'ssl' o 'tls'
define('SMTP_PORT', 465);
define('SMTP_FROM', '');
define('SMTP_FROM_NOMBRE', 'Furgonova');

// Marca de la aplicación
define('APP_NOMBRE', 'FURGONOVA');
define('APP_VERSION', '1.0');
define('APP_LEMA', 'Alquiler de furgonetas');
define('APP_LICENCIA_TITULAR', '');  // Razón social que aparece en la barra superior
define('APP_LICENCIA_CIF', '');
define('APP_URL_SOPORTE', '');
