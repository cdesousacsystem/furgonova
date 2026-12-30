<?php
// Control de acceso para endpoints llamados por AJAX (acciones/, body_*.php, etc.).
// Al incluirlo exige sesión iniciada; si no la hay responde 401 en JSON y termina.
//   require_once __DIR__ . '/../../includes/auth_ajax.php';
//   requerirPermiso('editar_cliente');   // opcional: 403 si el rol no tiene el permiso

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function responderAccesoDenegado($codigo, $mensaje)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $mensaje, 'mensaje' => $mensaje]);
    exit;
}

function requerirSesion()
{
    if (empty($_SESSION['username']) || empty($_SESSION['login_id'])) {
        responderAccesoDenegado(401, 'La sesión ha caducado. Vuelva a iniciar sesión.');
    }
}

function requerirPermiso($permiso)
{
    requerirSesion();
    if (!function_exists('comprobarPermiso')) {
        require_once __DIR__ . '/funciones.php';
    }
    if (!comprobarPermiso($permiso)) {
        responderAccesoDenegado(403, 'No tiene permiso para realizar esta acción.');
    }
}

/** 403 salvo que el rol tenga al menos uno de los permisos. */
function requerirAlgunPermiso(array $permisos)
{
    requerirSesion();
    if (!function_exists('comprobarPermiso')) {
        require_once __DIR__ . '/funciones.php';
    }
    foreach ($permisos as $permiso) {
        if (comprobarPermiso($permiso)) {
            return;
        }
    }
    responderAccesoDenegado(403, 'No tiene permiso para realizar esta acción.');
}

requerirSesion();
