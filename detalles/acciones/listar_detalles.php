<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$tabla = $_POST["tabla"];
$columna = $_POST["columna"];
$columna2 = $_POST["columna2"];
$id = $_POST["id"];
$html_content = "";
$contador = 0;
$botonEditarDetalle = comprobarPermiso('editar_detalle');
$botonBorrarDetalle = comprobarPermiso('borrar_detalle');

$sqlDetalles = "SELECT * FROM $tabla WHERE $columna = '$id' ORDER BY $columna2 ASC";
$resultadoDetalles = mysqli_query($conex, $sqlDetalles);
while ($filaDetalles = mysqli_fetch_array($resultadoDetalles)) {
    $clase_boton = "btn btn-info";
    $readonly = "";
    $boton_diente = "";
    $campo_diente = "";
    $lleva_diente = false;
    $id_detalle = $filaDetalles[$columna2];
    $disabled = $filaDetalles['id_articulo'] != 0 ? 'disabled' : 0;
   
    $html_content .= "<tr id='detalle-$contador'>";
    if($contador%2==0){
        $color_det= '#ffffffce';
    }else{
        $color_det= '#f5f5f5ce';
    }
     if ($tabla === 'propuestas_tratamiento_det' || $tabla === 'planes_tratamiento_det' || $tabla === 'presupuestos_det') {
        $boton_diente = "<button type='button' class='btn btn-secondary' title='Pieza dental' onclick='modalOdontograma(event,$id_detalle,\"$tabla\")'><i class='fa fa-tooth'></i></button>";
        $columnas_piezas = [
            '11','12','13','14','15','16','17','18',
            '21','22','23','24','25','26','27','28',
            '31','32','33','34','35','36','37','38',
            '41','42','43','44','45','46','47','48'
        ];

        $piezas_marcadas = [];
        foreach ($columnas_piezas as $pieza) {
            if (isset($filaDetalles[$pieza]) && (int)$filaDetalles[$pieza] === 1) {
            $piezas_marcadas[] = $pieza;
            }
        }

        $piezas_texto = implode(', ', $piezas_marcadas);
        $piezas_texto_html = htmlspecialchars($piezas_texto, ENT_QUOTES, 'UTF-8');

      
        $lleva_diente = true;
        //SI EL DETALLE TIENE PIEZAS, PERO LA CANTIDAD NO COINCIDE CON EL NÚMERO DE PIEZAS, PONEMOS LOS CAMPOS DE CANTIDAD Y PIEZAS EN ROJO PARA INDICAR QUE HAY UN ERROR
        if(!empty($piezas_marcadas) && $filaDetalles['cantidad'] != count($piezas_marcadas)){
            $color_det = '#ffcccc';
        }else{
            $color_det = ($contador % 2 == 0) ? '#ffffffce' : '#f5f5f5ce';
        }
          $campo_diente = "<td style='background-color:$color_det'>
                    <input style='background-color:$color_det;border:none;text-align:right'
                       class='form-control form-control-sm'
                       value='{$piezas_texto_html}'
                       title='{$piezas_texto_html}'
                       readonly>
                 </td>";
    }
    $html_content .= "<td style='background-color:$color_det'><div style='display:flex'><input type='text' class='form-control form-control-sm' value='" . $filaDetalles['codigo_articulo'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)' style='flex:1;background-color:$color_det; border:none'></div></td>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:150px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $filaDetalles['descripcion'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)' title='" . $filaDetalles['descripcion'] . "'></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none' class='form-control form-control-sm' value='" . $filaDetalles['cantidad'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)'></td>";
    $html_content .= $campo_diente;
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none;text-align:right' class='form-control form-control-sm' value='" . $filaDetalles['coste'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)' $readonly></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none;text-align:right' class='form-control form-control-sm' value='" . $filaDetalles['precio_uni'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)' $readonly></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none;text-align:right' class='form-control form-control-sm' value='" . $filaDetalles['dto'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)'></td>";
    $html_content .= "<td style='background-color:$color_det'><input style='background-color:$color_det;border:none;text-align:right' class='form-control form-control-sm' value='" . $filaDetalles['importe'] . "' onchange='asignarEventosCalculo($contador, false, $lleva_diente)' $readonly></td>";
    $botonEditar = $botonEditarDetalle ? "<button type='button' class='btn btn-success' onclick='saveDetalleEdicion(event, $contador, $id_detalle)'><i class='fa fa-save'></i></button>" : "";
    $botonBorrar = $botonBorrarDetalle ? "<button type='button' class='btn btn-danger' onclick='deleteDetalle(event, $id_detalle, $contador, $id)'><i class='fa fa-trash'></i></button>" : "";

    $html_content .= "<td style='background-color:$color_det'>
                        <div class='btn-group btn-group-sm'>
                            $botonEditar
                            $botonBorrar
                                                        $boton_diente
                            <!--<button type='button' class='$clase_boton' onclick=\"introducirSubDetalles(event, $id_detalle, $contador, document.getElementById('tabla-detalles').value)\" $disabled><i class='fa fa-search'></i></button>-->
                        </div>
                      </td>";
    $html_content .= "</tr>";
    $contador++;
}

if ($resultadoDetalles) {
    echo json_encode(["success" => true, "detalles" => $html_content]);
}
