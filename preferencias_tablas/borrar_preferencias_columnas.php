<?php require_once __DIR__ . '/../includes/auth_ajax.php';
    require_once "../includes/conex.php";
    if (session_status() === PHP_SESSION_NONE) { session_start(); }

    $id_usuario = $_SESSION['login_id'];   // AJUSTA A TU SISTEMA
    $tabla = $_POST['tabla'] ?? '';


    // Si ya existe registro → update, si no → insert
    $sql = "DELETE FROM preferencias_datatable
            WHERE id_usuario = ? AND tabla = ?";

    $stmt = $conex->prepare($sql);
    $stmt->bind_param("is", $id_usuario, $tabla);
    $stmt->execute();
    //echo de la consulta ejecutada
    if ($stmt->affected_rows > 0) { 
        echo json_encode(["success" => true, "message" => "Preferencias reiniciadas correctamente."]);
    } else {
        echo json_encode(["success" => false, "message" => "No tiene preferencias guardadas."]);
    }

?>