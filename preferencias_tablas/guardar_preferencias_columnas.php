<?php require_once __DIR__ . '/../includes/auth_ajax.php';
    require_once "../includes/conex.php";
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $id_usuario = $_SESSION['login_id'];   // AJUSTA A TU SISTEMA
    $tabla = $_POST['tabla'] ?? '';

    $orden = $_POST['orden'] ?? '[]';
    $visibilidad = $_POST['visibilidad'] ?? '[]';
    //capturamos

    // Si ya existe registro → update, si no → insert
    $sql = "INSERT INTO preferencias_datatable (id_usuario, tabla, orden_columnas, visibilidad_columnas)
            VALUES ($id_usuario, '$tabla', '$orden', '$visibilidad')
            ON DUPLICATE KEY UPDATE
                orden_columnas = VALUES(orden_columnas),
                visibilidad_columnas = VALUES(visibilidad_columnas)";
    $ejecutarConsulta = $conex->query($sql);
    
    // echo $stmt->error;
    //echo de la consulta ejecutada
    if ($ejecutarConsulta) { 
        echo json_encode(["success" => true, "message" => "Preferencias actualizadas correctamente."]);
    } else {
        echo json_encode(["success" => false, "message" => "Error al actualizar las preferencias."]);
    }

?>