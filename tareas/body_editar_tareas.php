<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";
require_once "../includes/funciones.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
mysqli_set_charset($conex, "utf8");

$idTarea = $_REQUEST['id_tarea'];
$sql = "SELECT * FROM tareas WHERE id_tarea = $idTarea";
$resultado = $conex->query($sql);
$row = $resultado->fetch_array();

$sql = "SELECT * FROM tareas_det WHERE id_tarea = $idTarea";
$resultadoDET = $conex->query($sql);
$ItemDescripcion = array();

//capturamos el ultimo id_det de la tarea
$ultimoIdDetTarea = "SELECT id_det FROM tareas_det WHERE id_tarea = $idTarea ORDER BY id_det DESC LIMIT 1";
$resultadoUltimoIdDet = $conex->query($ultimoIdDetTarea);
if ($resultadoUltimoIdDet && $resultadoUltimoIdDet->num_rows > 0) {
    $filaUltimoIdDet = $resultadoUltimoIdDet->fetch_assoc();
    $ultimoIdDet = $filaUltimoIdDet['id_det'];
} else {
    $ultimoIdDet = null; // Si no hay detalles, el último ID es null
}
$ultimoIdDetVisto = ($ultimoIdDet !== null) ? (int) $ultimoIdDet : 0;
$idUsuarioActual = (int) $_SESSION['login_id'];
$sqlComprobarNotificacion = "SELECT * FROM tareas_notificacion WHERE id_tarea = $idTarea AND id_usuario = $idUsuarioActual";
$resultadoComprobarNotificacion = mysqli_query($conex, $sqlComprobarNotificacion);
if ($resultadoComprobarNotificacion && mysqli_num_rows($resultadoComprobarNotificacion) > 0) {
    $sqlActualizarNotificacion = "UPDATE tareas_notificacion SET ultimo_id_det_visto = $ultimoIdDetVisto WHERE id_tarea = $idTarea AND id_usuario = $idUsuarioActual";
    mysqli_query($conex, $sqlActualizarNotificacion);
} else {
    $sqlInsertarNotificacion = "INSERT INTO tareas_notificacion (id_usuario, id_tarea, ultimo_id_det_visto)
    VALUES ($idUsuarioActual, $idTarea, $ultimoIdDetVisto)";
    mysqli_query($conex, $sqlInsertarNotificacion);
}
ob_start();
include 'html_descripcion.php';
$html_descripcion = ob_get_clean();

$sql = "SELECT * FROM usuarios";
$resultadoUSER = $conex->query($sql);
$html= '<form enctype="multipart/form-data" id="form_editar_tareas">
    <div class="card p-2">
        <input type="hidden" name="id_tarea" value="'.$row['id_tarea'].'" id="id_tarea">
        <div class="row">
            <div class="col-md-6 mb-1">
                <label for="nombre_e" class="form-label">Nombre <span class="required">* </span>:</label>
                <input type="text" class="form-control form-control-sm" id="nombre_e" name="nombre" value="'.$row['nombre'].'">
            </div>
            <div class="col-md-2 mb-1">
                <label for="telefono_e" class="form-label">Telefono :</label>
                <input type="text" class="form-control form-control-sm" id="telefono_e" name="telefono" value="'.$row['telefono'].'">
            </div>
            <div class="col-md-2 mb-1">
                <label for="fecha_ini_e" class="form-label">Fecha Inicio :</label>
                <input type="date" class="form-control form-control-sm" id="fecha_ini_e" name="fecha_ini" value="'.$row['fecha_ini'].'">
            </div>
            <div class="col-md-2 mb-1">
                <label for="fecha_fin_e" class="form-label">Fecha Fin :</label>
                <input type="date" class="form-control form-control-sm" id="fecha_fin_e" name="fecha_fin" value="'.$row['fecha_fin'].'">
            </div>
            <div class="col-md-3 mb-1">
                <label for="responsable_e" class="form-label">Responsable :</label>
                <select class="form-select form-select-sm" name="responsable" id="responsable_e">
                    <option value="">Sin Asignar</option>';
$clientes = [];
while ($fila = $resultadoUSER->fetch_assoc()) {
    $clientes[$fila['id_usuario']] = $fila;
    $seleccionado = ($fila['id_usuario'] == $row['responsable']) ? ' selected' : '';
    $html .= "<option value='" . $fila['id_usuario'] . "'$seleccionado>" . $fila['nombre'] . "</option>";
}
if($row['estado']=='abierto'){
    $selectEstado = '<option value="abierto" selected>Abierto</option><option value="cerrado">Cerrado</option><option value="cancelada">Cancelada</option>';
}else if($row['estado']=='cerrado'){
    $selectEstado = '<option value="abierto">Abierto</option><option value="cerrado" selected>Cerrado</option><option value="cancelada">Cancelada</option>';
}else if($row['estado']=='cancelada'){
    $selectEstado = '<option value="abierto">Abierto</option><option value="cerrado">Cerrado</option><option value="cancelada" selected>Cancelada</option>';
}

$html.='</select>
            </div>
            <div class="col-md-2 mb-1">
                <label for="estado_e" class="form-label">Estado Tarea :</label>
                <select class="form-select form-select-sm" name="estado" id="estado_e">
                    '.$selectEstado.'
                </select>
            </div>
            <div class="col-md-12">
                <label for="obs_e" class="form-label">Descripción :</label>
                <textarea class="form-control form-control-sm" id="obs_e" name="obs" rows="1" style="height: 100px;">'.$row['obs'].'</textarea>
            </div>
        </div>
    '.$html_descripcion.'
    </div>
</form>';
echo json_encode(['htmlContent' => $html]);
?>
