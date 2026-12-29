<?php
if (!isset($_SESSION['username'])) {
    if (!empty($_SERVER['REQUEST_URI'])) {
        $_SESSION['url_despues_login'] = $_SERVER['REQUEST_URI'];
    }

    header("Location: index.php?mensaje=Debes iniciar sesión primero");
    exit();
}
?>
