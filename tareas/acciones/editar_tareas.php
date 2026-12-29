<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$idTarea = $_REQUEST["id_tarea"];
$nombre = $_REQUEST["nombre"];
$fecha_ini = $_REQUEST["fecha_ini"];
$hora_ini = $_REQUEST["hora_ini"];
$fecha_fin = $_REQUEST["fecha_fin"];
$hora_fin = $_REQUEST["hora_fin"];
$responsable = $_REQUEST["responsable"];
$estado = $_REQUEST["estado"];
$obs = $_REQUEST["obs"];
$telefono = $_REQUEST["telefono"];
$fechaActual = date("Y-m-d");
$horaActual = date("H:i:s");
$username = $_SESSION["username"];

// Corrección: Falta una coma después de 'fecha'
$sqlInsertar = "UPDATE tareas SET 
    nombre='$nombre', 
    fecha='$fechaActual',
    fecha_ini='$fecha_ini', 
    hora_ini='$hora_ini', 
    fecha_fin='$fecha_fin', 
    hora_fin='$hora_fin', 
    responsable='$responsable', 
    estado='$estado', 
    obs='$obs', 
    telefono='$telefono' 
    WHERE id_tarea='$idTarea'";

// Obtener la lista de IDs de descripciones existentes en la base de datos para la tarea actual
$queryExistentes = "SELECT id_det FROM tareas_det WHERE id_tarea = $idTarea";
$resultExistentes = mysqli_query($conexion, $queryExistentes);
$idsExistentes = [];

while ($row = mysqli_fetch_assoc($resultExistentes)) {
    $idsExistentes[] = $row['id_det'];
}

$resultActualizacionTarea = mysqli_query($conexion, $sqlInsertar);
//si la tarea no esta en la tabla de notificacion la insertamos
$sqlComprobarNotificacion = "SELECT * FROM tareas_notificacion WHERE id_tarea = $idTarea AND id_usuario = " . $_SESSION['login_id'];
$resultadoComprobar = $conexion->query($sqlComprobarNotificacion);
if ($resultadoComprobar->num_rows == 0) {
    $sqlInsertarNotificacion = "INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
    VALUES (" . $_SESSION['login_id'] . ", $idTarea, -1)";
    mysqli_query($conexion, $sqlInsertarNotificacion);
}
//si cambia de responsable actualizamos la tabla de notificacion
if ($resultActualizacionTarea) {
    //si el responsable viene vacio insertamos la notificacion para todos los usuarios
    if (empty($responsable)) {
        $usuarios = mysqli_query($conexion, "SELECT id_usuario FROM usuarios");
        while ($usuario = mysqli_fetch_assoc($usuarios)) {
            $id_usuario = $usuario['id_usuario'];
            //comprobamos si ya existe la notificacion para ese usuario y tarea
            $sqlComprobarNotificacion = "SELECT * FROM tareas_notificacion WHERE id_tarea = $idTarea AND id_usuario = $id_usuario";
            $resultadoComprobar = $conexion->query($sqlComprobarNotificacion);
            if ($resultadoComprobar->num_rows == 0) {
                $sqlInsertarNotificacion = "INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
                VALUES ($id_usuario, $idTarea, -1)";
                mysqli_query($conexion, $sqlInsertarNotificacion);
            }
        }
    }else{
        //comprobamos si la tarea tiene mas de un responsable asignado
        $sqlComprobarResponsables = "SELECT COUNT(*) as total FROM tareas_notificacion WHERE id_tarea = $idTarea";
        $resultadoComprobarResponsables = $conexion->query($sqlComprobarResponsables);
        $filaComprobar = $resultadoComprobarResponsables->fetch_assoc();
        if ($filaComprobar['total'] > 1) {
            //si tiene mas de un responsable eliminamos los demas y dejamos solo el nuevo
            $sqlEliminarResponsables = "DELETE FROM tareas_notificacion WHERE id_tarea = $idTarea AND id_usuario != $responsable";
            mysqli_query($conexion, $sqlEliminarResponsables);
        }
        $sqlActualizarNotificacion = "UPDATE tareas_notificacion SET id_usuario = $responsable, ultimo_id_det_visto = -1 WHERE id_tarea = $idTarea";
        mysqli_query($conexion, $sqlActualizarNotificacion);
    }
}

if ($resultActualizacionTarea && isset($_POST['descripcion']) && is_array($_POST['descripcion'])) {
    $descripciones = $_POST['descripcion']; // Array con las descripciones enviadas
    $idsProcesados = [];

    foreach ($descripciones as $id => $descripcion) {
        $descripcionLimpia = trim($descripcion);

        if (!empty($descripcionLimpia)) {
            if (strpos($id, 'new_') === 0) {
                // Insertar en la base de datos
                $queryInsertar = "INSERT INTO tareas_det (id_tarea,fecha,hora,usuario,descripcion) VALUES ($idTarea,'$fechaActual','$horaActual','$username','$descripcionLimpia')";
                $resultInsertarDescripcion = mysqli_query($conexion, $queryInsertar);
                //obtener el ultimo id insertado
                $ultimoIdInsertado = mysqli_insert_id($conexion);
                //updateamos la tabla de notificacion con el ultimo id_det insertado
                $sqlActualizarNotificacion = "UPDATE tareas_notificacion SET ultimo_id_det_visto = $ultimoIdInsertado WHERE id_tarea = $idTarea AND id_usuario = " . $_SESSION['login_id'];
                mysqli_query($conexion, $sqlActualizarNotificacion);
            } else {
                // Convertir ID a número entero
                $idNumerico = intval($id);
                
                // Actualizar en la base de datos
                $queryActualizar = "UPDATE tareas_det SET descripcion = '$descripcionLimpia' WHERE id_det = $idNumerico";
                $resultActualizarDescripcion = mysqli_query($conexion, $queryActualizar);
                $idsProcesados[] = $idNumerico; // Añadir a la lista de procesados
            }
        }
    }

    // Eliminar descripciones que no están en el formulario
    $idsParaEliminar = array_diff($idsExistentes, $idsProcesados);

    if (!empty($idsParaEliminar)) {
        $idsParaEliminarStr = implode(',', $idsParaEliminar);
        $queryEliminar = "DELETE FROM tareas_det WHERE id_det IN ($idsParaEliminarStr)";
        $resultEliminar = mysqli_query($conexion, $queryEliminar);
    }
}
if ($resultActualizacionTarea) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => "Error al actualizar las descripciones."]);
    }
