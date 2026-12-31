<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/fotos_identidad.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

// Foto del DNI o del carné: ?id_cliente=N&clave=dni_frontal [&id_conductor=M para la de un conductor].
$idCliente = (int)($_GET['id_cliente'] ?? 0);
$idConductor = (int)($_GET['id_conductor'] ?? 0);
$ruta = fotosIdentidadExistentes($idCliente, $idConductor)[(string)($_GET['clave'] ?? '')] ?? null;
documentacionResponderDescarga('clientes', $idCliente, $ruta ?? '');
