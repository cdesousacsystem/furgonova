<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
session_unset(); // Eliminar todas las variables de sesión
session_destroy(); // Destruir la sesión
header("Location: index.php"); // Redirigir al index.php
exit(); // Asegurar que el script se detenga aquí
?>
