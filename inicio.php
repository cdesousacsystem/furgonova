<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'includes/head.php';
include 'includes/funciones.php';

$page = isset($_GET['page']) ? $_GET['page'] : '';
// Redirigir si no se ha especificado el parámetro 'page'
if (!$page) {
    header('Location: inicio.php?page=tareas/listado');
    exit();
}

include 'verificar_sesion.php';

// Solo se permiten páginas "modulo/archivo" que existan dentro de la aplicación.
$archivoPagina = __DIR__ . '/' . $page . '.php';
if (!preg_match('#^[a-z0-9_]+/[a-z0-9_]+$#', $page) || !is_file($archivoPagina)) {
    http_response_code(404);
    $page = 'includes/pagina_no_encontrada';
}

?>
<title><?php echo htmlspecialchars(APP_NOMBRE); ?> - Gestión</title>
</head>
<body style="background: linear-gradient(160deg, #eef2f8 0%, #dfe6f1 100%); background-attachment: fixed;">
<style>
    body, input, select, textarea, button,a,select, option,span,ul,li {
        font-size: 12px !important;
        font-family: Arial, sans-serif !important;
    }
</style>
<?php
if (!isset($_GET['menu'])) {
    $_GET['menu']='si';
}
if ($_GET['menu'] != 'no') {
    include 'includes/topbar.php';
} ?>
<main id="view-panel">
    <?php include __DIR__ . '/' . $page . '.php'; ?>
</main>
</body>
</html>
