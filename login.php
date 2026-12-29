<?php
require_once "includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }

function obtenerUrlDespuesLogin()
{
    $url = isset($_SESSION['url_despues_login']) ? $_SESSION['url_despues_login'] : '';
    unset($_SESSION['url_despues_login']);

    if ($url === '' || strpos($url, "\n") !== false || strpos($url, "\r") !== false) {
        return 'inicio.php';
    }

    $partes = parse_url($url);
    if ($partes === false || isset($partes['scheme']) || isset($partes['host'])) {
        return 'inicio.php';
    }

    $path = isset($partes['path']) ? $partes['path'] : '';
    $pathBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $archivo = basename($path);
    $archivosNoDestino = array('index.php', 'login.php', 'logout.php');

    if (in_array($archivo, $archivosNoDestino, true)) {
        return 'inicio.php';
    }

    if ($pathBase === '' || $path === $pathBase || strpos($path, $pathBase . '/') === 0) {
        return $url;
    }

    return 'inicio.php';
}
// Procesar el formulario de inicio de sesión
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST["username"];
    $password = $_POST["pass"];

    // Consulta preparada para buscar el usuario en la base de datos
    $sql = "SELECT * FROM usuarios WHERE user=?";
    $stmt = $conex->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        // Usuario encontrado, verificar la contraseña
        $row = $result->fetch_assoc();

        if (password_verify($password, $row["clave"])) {
            // Contraseña válida, iniciar sesión
            $_SESSION["username"] = $username;
            $_SESSION["login_id"] = $row['id_usuario'];
            $_SESSION['id_general'] = '1';
            header("Location:" . obtenerUrlDespuesLogin());
            exit();
        } else {
            header("Location:index.php?mensaje=Nombre de usuario o contraseña incorrectos");
            exit();
        }
    } else {
        header("Location:index.php?mensaje=Nombre de usuario o contraseña incorrectos");
        exit();
    }

    $stmt->close();
}


$conex->close();
?>
