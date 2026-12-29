<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";
require_once "../includes/funciones.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$idPresupuesto = (int)($_REQUEST['idPresupuesto'] ?? 0);

$sqlPresupuesto = "SELECT * FROM presupuestos WHERE id_presupuesto = '$idPresupuesto'";
$resultadoPresupuesto = $conex->query($sqlPresupuesto);
$row = $resultadoPresupuesto->fetch_array();

$estado = $row['estado'];
$puedeAceptar = $estado === 'abierto' && comprobarPermiso('editar_presupuesto');
$puedeGenerarPlan = in_array($estado, ['aceptado', 'cerrado'], true);

$arrayDetalles = array();
$sqlDetalles = "SELECT * FROM presupuestos_det WHERE id_presupuesto = '$idPresupuesto'";
$resultDetalles = $conex->query($sqlDetalles);
//seleccionamos el id del presupuesto de convertidos y miramos si tiene id_plan_tratamiento asignado
$sqlPresupuestoConvertido = "SELECT id_plan_tratamiento FROM convertidos WHERE id_presupuesto = '$idPresupuesto'";
$resultPresupuestoConvertido = $conex->query($sqlPresupuestoConvertido);
//si tiene id_plan_tratamiento asignado, lo guardamos en una variable
if ($resultPresupuestoConvertido->num_rows > 0) {
    $rowPresupuestoConvertido = $resultPresupuestoConvertido->fetch_array();
    $idPlanTratamiento = $rowPresupuestoConvertido['id_plan_tratamiento'];
} else {
    $idPlanTratamiento = '';
}

//si el presupuesto tiene id_plan_tratamiento asignado, buscamos en planes_tratamiento el numero_plan_tratamiento y lo guardamos en una variable
if (!empty($idPlanTratamiento)) {
    $sqlPlanTratamiento = "SELECT numero_plan_tratamiento FROM planes_tratamiento WHERE id_plan_tratamiento = '$idPlanTratamiento'";
    $resultPlanTratamiento = $conex->query($sqlPlanTratamiento);
    if ($resultPlanTratamiento->num_rows > 0) {
        $rowPlanTratamiento = $resultPlanTratamiento->fetch_array();
        $numeroPlanTratamiento = $rowPlanTratamiento['numero_plan_tratamiento'];
    } else {
        $numeroPlanTratamiento = '';
    }
} else {
    $numeroPlanTratamiento = '';
}

while ($rowDetalles = $resultDetalles->fetch_array()) {
    $arrayDetalles[] = [

        "id" => $rowDetalles['id_presupuesto_det'],
        "id_presupuesto" => $idPresupuesto,
        "id_articulo" => $rowDetalles['id_articulo'],
        "codigo_articulo" => $rowDetalles['codigo_articulo'],
        "descripcion" => $rowDetalles['descripcion'],
        "coste" => $rowDetalles['coste'],
        "cantidad" => $rowDetalles['cantidad'],
        "precio" => $rowDetalles['precio_uni'],
        "dto" => $rowDetalles['dto'],
        "importe" => $rowDetalles['importe'],
    ];
}

//variables necesarias
$tabla = "presupuestos_det";
$columna = "id_presupuesto";
$columna2 = "id_presupuesto_det";
$id_actualizar = $idPresupuesto;

$fecha_hoy = date('d-m-Y H:i:s') . ' : ';
$fecha_hoy = "'$fecha_hoy'";
ob_start(); // Inicia el almacenamiento en buffer
include "../detalles/vista_detalles_editar.php"; // Incluye el archivo
$detallesContenido = ob_get_clean(); // Obtiene el contenido y limpia el buffer
$escapar = static function ($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$iva = (float)$row['iva'];
$html_content = '
<form enctype="multipart/form-data" id="form_editar_presupuesto">
    <input type="hidden" id="id_presupuesto" name="id_presupuesto" value="' . $row['id_presupuesto'] . '">
    <input type="hidden" id="id_presupuesto_e" name="id_presupuesto_e" value="' . $row['id_presupuesto'] . '">
    <label for="numero_presupuesto" class="form-label">Nº Presupuesto </span>:</label>
    <input type="text" id="numero_presupuesto" name="numero_presupuesto" value="' . $row['numero_presupuesto'] . '" readonly>
    <input type="hidden" name="menu" value="no">
    <input type="hidden" name="codigo_cliente" id="codigo_cliente" value="' . $row['codigo_cliente'] . '">
    <input type="hidden" id="vendedor" value="' . $row['id_vendedor'] . '">
    <input type="hidden" id="nombre_cliente" name="nombre_cliente" value="' . $escapar($row['nombre_cliente']) . '">
    <input type="hidden" id="tabla-detalles" name="tabla_detalles" value="presupuestos_det">
    <input type="hidden" id="tipo_documento" value="presupuesto">
    <input type="hidden" id="id_documento" value="' . $row['id_presupuesto'] . '">

    <div id="avisos"></div>

    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-1">
                    <label for="titulo_e" class="form-label">Título:</label>
                    <input type="text" class="form-control form-control-sm" name="titulo" id="titulo_e" value="' . $escapar($row['titulo']) . '">
                </div>
                <div class="col-md-4 mb-1 d-flex align-items-center">
                    <div class="form-check">
                        <input type="hidden" name="plantilla" value="0">
                        <input type="checkbox" class="form-check-input" name="plantilla" id="plantilla_e" value="1"
                               ' . ((int)$row['plantilla'] === 1 ? 'checked' : '') . '>
                        <label class="form-check-label" for="plantilla_e">Guardar como plantilla</label>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-1">
                    <button type="button" class="btn btn-sm btn" style="padding: 0;" id="abrir_ficha_cliente_e" onclick="abrirFichaCliente('.$row['codigo_cliente'].')">
                        <i class="fa fa-user"></i>
                    </button>
                    <label for="select-cliente" class="form-label">Cliente <span class="required">* </span>:</label>
                    <select class="form-select form-select-sm" name="codigo_cliente" id="select-cliente_e" data-placeholder="Elija un cliente" onchange="autorellenarCamposCliente(this.value,false)">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="fecha_e" class="form-label">Fecha <span class="required">* </span>:</label>
                    <input type="date" class="form-control form-control-sm" name="fecha" id="fecha_e" value="' . $row['fecha'] . '">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="iva" class="form-label">IVA:</label>
                    <div class="input-group">
                        <select class="form-select form-select-sm" id="select-iva_e" name="iva" data-placeholder="Elija IVA" onchange="calcularTotalDocumento()">
                            <option value="' . $iva . '" selected>' . $iva . '%</option>
                        </select>
                        <label class="input-group-text" for="inputGroupSelect02"><i class="fa-solid fa-percent"></i></label>
                    </div>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="cif" class="form-label">CIF:</label>
                    <input type="text" class="form-control form-control-sm" name="cif" id="cif_e" size="10" value="' . $escapar($row['cif_cliente']) . '">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="telefono" class="form-label">Telefono:</label>
                    <input type="text" class="form-control form-control-sm" name="telefono" id="telefono_e" size="12" value="' . $escapar($row['tel_cliente']) . '">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="id_vendedor" class="form-label">Vendedor:</label>
                    <select name="id_vendedor" class="form-select form-select-sm" id="select-vendedor_e" data-placeholder="Elija un Vendedor">
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="nombre_doctor_e" class="form-label">Doctor:</label>
                    <input type="text" name="nombre_doctor" id="nombre_doctor_e" class="form-control form-control-sm" value="' . $escapar($row['nombre_doctor']) . '">
                </div>
                <div class="col-md-auto mb-1">
                    <div class="form-label">Estado presupuesto:</div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-primary" id="estado-presupuesto-e">' . $escapar(ucfirst((string)$estado)) . '</span>
                        ' . ($puedeAceptar ? '<button type="button" class="btn btn-sm btn-success" id="btn-aceptar-presupuesto" onclick="aceptarPresupuesto(' . $idPresupuesto . ')"><i class="fa-solid fa-check"></i> Aceptar presupuesto</button>' : '') . '
                        ' . (!empty($numeroPlanTratamiento)
                            ? '<button type="button" class="btn btn-sm btn-secondary" disabled>Plan de tratamiento nº ' . $escapar($numeroPlanTratamiento) . '</button>'
                            : '<button type="button" class="btn btn-sm btn-secondary" id="btn-plan-tratamiento-presupuesto" onclick="modalGenerarPlanTratamiento(' . $idPresupuesto . ')" ' . ($puedeGenerarPlan ? '' : 'disabled') . '>Plan de tratamiento</button>') . '
                    </div>
                </div>
                <div class="col mb-1">
                    <label for="notas_e" class="form-label">Notas:</label>
                    <textarea class="form-control" id="notas_e" name="notas" rows="2">' . $escapar($row['notas']) . '</textarea>
                </div>
                </div>
            <!-- Tab panes -->
            <div class="tab-content" id="myTabContent">
                <input type="hidden" name="detalles" id="detalles">
                <div class="mt-3">
                    
                                <div class="accordion-body">
                                        ' . $detallesContenido . '
                                </div>
                            </div>
                <div class="tab-pane fade show active" id="totales-presupuesto" role="tabpanel" aria-labelledby="totales-presupuestos">
                     <table class="table">
            <tbody>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Subtotal</td>
                    <td>
                        <input name="materiales" id="ma10_e" size="10" style="text-align:right;" class="form-control form-control-sm" value="' . number_format($row['vmat'], 2) . '" readonly>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td>
                        <input type="hidden" name="recargos_texto" id="recargos_texto" size="25" value="" class="form-control">
                        <input type="hidden" name="recargos_valor" id="recargos_valor" size="6" value="' . number_format($row['recargos_valor'] ?? 0, 2) . '" style="text-align:right;" class="form-control">
                        <input type="hidden" name="bruto10" id="bruto10" size="10" style="text-align:right;" class="form-control">
                        <input type="hidden" name="dto" id="dto" size="5" value="0.00" style="text-align:right; " class="form-control">
                        <input type="hidden" name="valor_cobrado" id="valor_cobrado_e"  size="10" style="text-align:right;" value="' . number_format($row['valor_cobrado'], 2) . '" class="form-control form-control-sm">
                    </td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>
                    </td>
                    <td>Descuento</td>
                    <td>
                        <input name="descuento" id="dto10_e" size="10" style="text-align:right;" class="form-control form-control-sm" value="' . number_format($row['vdto'], 2) . '" readonly>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>Base imponible</td>
                    <td>
                        <input name="base_imponible_e" size="10" id="base10_e" style="text-align:right;" class="form-control form-control-sm" readonly value="' . number_format($row['vbase'], 2) . '">
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td>
                        IVA
                    </td>
                    <td>
                        <input type="hidden" name="iva33" id="iva33" size="5" value="21.00" style="text-align:right;" class="form-control">
                        <input name="total_iva" align="left" size="10" id="tiva10_e" style="text-align:right;" class="form-control form-control-sm" value="' . number_format($row['viva'], 2) . '" readonly>
                    </td>
                </tr>
                <tr>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td style="font-weight:1000">TOTAL</td>
                    <td align="left"><input name="total_pagar" id="tot10_e" align="left" size="10" style="text-align:right;font-weight:1000" class="form-control" value="' . number_format($row['total'], 2) . '" readonly></td>
                </tr>
            </tbody>
        </table>
                </div>
            </div>
        </div>
    </div>
</form>';
echo json_encode(['htmlContent' => $html_content, 'confirmado' => $row['codigo_contratante'] ?? '']);
