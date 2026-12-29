<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$id_cliente = $_POST["id_cliente"];
$html_content = "";
$contador = 0;
$botonEditarBono = comprobarPermiso('editar_bono-paciente');
$botonBorrarBono = comprobarPermiso('borrar_bono-paciente');

$sqlBonos = "SELECT cb.*, b.nombre, b.tiempo_caducidad_dias,
                    CASE
                        WHEN b.tiempo_caducidad_dias > 0 AND cb.fecha_asignacion IS NOT NULL AND cb.fecha_asignacion <> '0000-00-00'
                        THEN DATE_ADD(cb.fecha_asignacion, INTERVAL b.tiempo_caducidad_dias DAY)
                        ELSE NULL
                    END AS fecha_caducidad_calculada
             FROM clientes_bonos cb
             INNER JOIN bonos b ON b.id = cb.id_bono
             WHERE cb.codigo_cliente = '$id_cliente' OR cb.compartido_con = '$id_cliente'
             ORDER BY cb.id ASC";
$resultadoBonos = mysqli_query($conex, $sqlBonos);
while ($filaBonos = mysqli_fetch_array($resultadoBonos)) {
    $id = $filaBonos["id"];
    $id_bono = $filaBonos["id_bono"];
    $id_tratamiento = $filaBonos["id_tratamiento"];
    $cobrado = $filaBonos["cobrado"] ?? 'n';
    $id_cobro = (int)($filaBonos["id_cobro"] ?? 0);
    $compartido_con = $filaBonos["compartido_con"] ?? ''; 
    if ($compartido_con != '') {
        $btn = 'btn-warning';
    }else{
        $btn = 'btn-info';
    }
    $nombre = $filaBonos["nombre"];
    $fecha_caducidad = $filaBonos["fecha_caducidad_calculada"] ?? "";
    $caducado = (!empty($fecha_caducidad) && $fecha_caducidad <= date("Y-m-d"));
    $texto_caducidad = !empty($fecha_caducidad) ? $fecha_caducidad : "";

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
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $nombre . "' title='" . $nombre . "'></td>";
    $html_content .= "<td style='background-color:$color_det'>" . ($caducado ? "<span class='badge bg-danger'>$texto_caducidad</span>" : "<input type='text' style='min-width:120px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $texto_caducidad . "' readonly>") . "</td>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $descripcion . "' title='" . $descripcion . "'></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' onchange='calcularRestantes($contador)' value='" . $filaBonos['sesiones_totales'] . "'></td>";
    $html_content .= "<td style='background-color:$color_det'><div class='d-flex align-items-center'><i class='fa fa-eye me-2 text-muted' onclick='modalSesionesGastadas($id, false)'></i><input style='background-color:$color_det;border:none' class='form-control form-control-sm' onchange='calcularRestantes($contador)' value='" . $filaBonos['sesiones_gastadas'] . "'></div></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $filaBonos['sesiones_restantes'] . "' readonly></td>";
    //si está cobrado ponemos en la columna de fecha cobrado la fecha del cobro, si no ponemos 00-00-0000
    if ($cobrado == 's' && $id_cobro > 0) {
        $sql_cobro = "SELECT fecha FROM cobros WHERE id_cobro = '$id_cobro'";
        $resultado_cobro = mysqli_query($conex, $sql_cobro);
        $filaCobro = mysqli_fetch_array($resultado_cobro);
        $fecha_cobro = $filaCobro["fecha"];
        $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:120px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $fecha_cobro . "' readonly></td>";
    
        $boton_cobro = "<button type='button' class='btn btn-primary' title='Ver cobro' onclick='verCobroBono($id_cobro)'><i class='fa fa-eye'></i></button>";
    } else {
        $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:120px;background-color:$color_det;border:none' class='form-control form-control-sm' value='00-00-0000' readonly></td>";
        $boton_cobro = "<button type='button' class='btn btn-primary' title='Cobrar bono' onclick='cobrarBono($id, $id_cliente)'><i class='fa-solid fa-file-invoice'></i></button>";
    }

    $botonEditar = $botonEditarBono ? "<button type='button' class='btn btn-success' onclick='saveBonoEdicion(event, $contador, $id, $id_cliente)'><i class='fa fa-save'></i></button>" : "";
    $botonBorrar = $botonBorrarBono ? "<button type='button' class='btn btn-danger' onclick='deleteBono(event, $id, $id_cliente)'><i class='fa fa-trash'></i></button>" : "";

    $html_content .= "<td style='background-color:$color_det'>
                        <div class='btn-group btn-group-sm'>
                            $botonEditar
                            $boton_cobro
                            $botonBorrar
                            <button type='button' class='btn $btn' onclick='modalCompartirBono($id,$id_cliente,false)'><i class='fa-solid fa-share-nodes'></i></button>
                        </div>
                      </td>";
    $html_content .= "</tr>";
    $contador++;
}

if ($resultadoBonos) {
    echo json_encode(["success" => true, "bonos" => $html_content]);
}
