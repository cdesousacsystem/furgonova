<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$id_cliente = $_POST["id_cliente"];
$html_content = "";
$contador = 0;

$sqlVolantes = "SELECT * FROM volantes WHERE id_cliente = '$id_cliente' ORDER BY id ASC";
$resultadoVolantes = mysqli_query($conex, $sqlVolantes);
while ($filaVolantes = mysqli_fetch_array($resultadoVolantes)) {
    $id = $filaVolantes["id"];
    $numero_volante = $filaVolantes["numero_volante"];
    $id_compania = $filaVolantes["id_compania"];
    $fecha = $filaVolantes["fecha"];
    $fecha_caducidad = isset($filaVolantes["fecha_caducidad"]) ? $filaVolantes["fecha_caducidad"] : "";
    $id_tratamiento = $filaVolantes["id_tratamiento"];
    $numero_sesiones = $filaVolantes["numero_sesiones"];
    $sesiones_gastadas = $filaVolantes["sesiones_gastadas"];
    $facturado = $filaVolantes["facturado"];
    $caducado = (!empty($fecha_caducidad) && $fecha_caducidad !== "0000-00-00" && $fecha_caducidad <= date("Y-m-d"));
    $texto_caducidad = (!empty($fecha_caducidad) && $fecha_caducidad !== "0000-00-00") ? $fecha_caducidad : "";
    $sql_compania = "SELECT nombre FROM companias WHERE id = '$id_compania'";
    $resultado_compania = mysqli_query($conex, $sql_compania);
    $fila_compania = mysqli_fetch_array($resultado_compania);
    $nombre_compania = $fila_compania["nombre"];

    $sql_tratamiento = "SELECT descripcion1 FROM articulos WHERE id_articulo = '$id_tratamiento'";
    $resultado_tratamiento = mysqli_query($conex, $sql_tratamiento);
    $filaTratamiento = mysqli_fetch_array($resultado_tratamiento);
    $descripcion = $filaTratamiento["descripcion1"];

    if ($contador % 2 == 0) {
        $color_det = '#ffffffce';
    } else {
        $color_det = '#f5f5f5ce';
    }

    $html_content .= "<tr id='detalle-$contador'>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $numero_volante . "' title='" . $numero_volante . "'readonly></td>";
    $html_content .= "<td style='background-color:$color_det'>" . ($caducado ? "<span class='badge bg-danger'>$texto_caducidad</span>" : "<input type='text' style='min-width:120px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $texto_caducidad . "' readonly>") . "</td>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $nombre_compania . "' title='" . $nombre_compania . "'readonly></td>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $descripcion . "' title='" . $descripcion . "'readonly></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $numero_sesiones . "' readonly></td>";
    $html_content .= "<td style='background-color:$color_det'><div class='d-flex align-items-center'><i class='fa fa-eye me-2 text-muted' onclick='modalSesionesVolantesGastadas($id, false)'></i><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $sesiones_gastadas . "' readonly></div></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . ($numero_sesiones - $sesiones_gastadas) . "' readonly></td>";

    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . ($facturado == 's' ? "Sí" : "No") . "' readonly></td>";
    $html_content .= "</tr>";
    $contador++;
}

if ($resultadoVolantes) {
    echo json_encode(["success" => true, "volantes" => $html_content]);
}
