<?php
session_start();
include 'includes/head.html';
include 'includes/funciones.php';

$page = isset($_GET['page']) ? $_GET['page'] : '';
// Redirigir si no se ha especificado el parámetro 'page'
if (!$page) {
    header('Location: inicio.php?page=tareas/listado');
    exit();
}

// Incluir la verificación de sesión solo si no es 'modulo/fichajes'
if ($page != 'modulo/fichajes') {
    include 'verificar_sesion.php';
}

?>
<title>GESTIÓN INTEGRAL PARA EMPRESAS</title>
</head>
<body style="background-image: url('img/fondo_app.png'); background-size: cover; background-attachment: fixed;">
<div style="position: fixed; inset: 0; background: rgba(255, 255, 255, 0.26); pointer-events: none; z-index: -100;"></div>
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
    <?php $page = isset($_GET['page']) ? $_GET['page'] : 'home'; ?>
    <?php
    // if ($_GET['menu'] != 'no') {
    //     echo "<br>";
    // }
    include $page . '.php' ?>
</main>
</body>
<script>
if ("serviceWorker" in navigator) {
  navigator.serviceWorker.register("service-worker.js");
}
</script>
</html>
