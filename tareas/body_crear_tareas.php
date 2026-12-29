<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";
require_once "../includes/funciones.php";



$sql = "SELECT * FROM usuarios";
$resultado = $conex->query($sql);
$html= '<form enctype="multipart/form-data" id="form_crear_tareas">
    <div class="card p-2">
        <div class="row">
            <div class="col-md-6 mb-1">
                <label for="nombre" class="form-label">Nombre <span class="required">* </span>:</label>
                <input type="text" class="form-control form-control-sm" id="nombre" name="nombre">
            </div>
            <div class="col-md-2 mb-1">
                <label for="telefono" class="form-label">Telefono :</label>
                <input type="text" class="form-control form-control-sm" id="telefono" name="telefono">
            </div>
            <div class="col-md-2 mb-1">
                <label for="fecha_ini" class="form-label">Fecha Inicio :</label>
                <input type="date" class="form-control form-control-sm" id="fecha_ini" name="fecha_ini" value="'. date('Y-m-d').'">
            </div>
            <div class="col-md-2 mb-1">
                <label for="fecha_fin" class="form-label">Fecha Fin :</label>
                <input type="date" class="form-control form-control-sm" id="fecha_fin" name="fecha_fin">
            </div>
            <div class="col-md-3 mb-1">
                <label for="responsable" class="form-label">Responsable :</label>
                <select class="form-select form-select-sm" name="responsable" id="responsable">
                    <option value="">Sin Asignar</option>';
$clientes = [];
while ($fila = $resultado->fetch_assoc()) {
    $clientes[$fila['id_usuario']] = $fila;
    $html .= "<option value='" . $fila['id_usuario'] . "'>" . $fila['nombre'] . "</option>";
}
$html.='</select>
            </div>
            <div class="col-md-3 mb-1">
                <label for="estado" class="form-label">Estado Tarea :</label>
                <select class="form-select form-select-sm" name="estado" id="estado">
                    <option value="abierto">Abierto</option>
                    <option value="cerrado">Cerrado</option>
                    <option value="cancelada">Cancelada</option>
                </select>
            </div>
            <div class="col-md-12">
                <label for="obs" class="form-label">Observaciones :</label>
                <textarea class="form-control form-control-sm" id="obs" name="obs" rows="3"></textarea>
            </div>
        </div>
    </div>
</form>';
echo json_encode(['htmlContent' => $html]);
?>