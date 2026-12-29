<?php
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

header('Content-Type: application/json; charset=utf-8');

$idCliente = filter_input(INPUT_POST, 'idCliente', FILTER_VALIDATE_INT);
$idEspecialidad = filter_input(INPUT_POST, 'idEspecialidad', FILTER_VALIDATE_INT);
$idTipoConsentimiento = filter_input(INPUT_POST, 'idTipoConsentimiento', FILTER_VALIDATE_INT);

if (!$conex || !($conex instanceof mysqli) || !$idCliente) {
    echo json_encode([
        "success" => false,
        "html" => "<div class='text-center text-danger'>No se pudieron cargar los consentimientos.</div>"
    ]);
    exit;
}

mysqli_set_charset($conex, "utf8");
$puedeBorrarConsentimiento = comprobarPermiso('borrar_consentimiento-cliente');
$puedeEditarConsentimiento = comprobarPermiso('editar_consentimiento-cliente');

$sql = "SELECT cc.id, cc.id_cliente, cc.id_especialidad, cc.id_tipo_consentimiento,
               COALESCE(tc.nombre, cc.tipo_consentimiento) AS tipo_consentimiento,
               cc.fecha, cc.firmado,
               e.nombre AS especialidad,
               u.nombre AS tecnico
        FROM consentimientos_clientes cc
        LEFT JOIN especialidades e ON cc.id_especialidad = e.id
        LEFT JOIN tipos_consentimiento tc ON cc.id_tipo_consentimiento = tc.id
        LEFT JOIN usuarios u ON cc.id_tecnico = u.id_usuario
        WHERE cc.id_cliente = ?";
$params = [$idCliente];
$types = "i";

$sql .= " ORDER BY cc.fecha DESC, cc.id DESC";

$stmt = mysqli_prepare($conex, $sql);
if ($stmt === false) {
    echo json_encode([
        "success" => false,
        "html" => "<div class='text-center text-danger'>Error al preparar la consulta.</div>"
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

//obtenemos el numero de telefono de cliente para enviar el whatsapp
$sqlMovil = "SELECT movil FROM clientes WHERE codigo_cliente = ?";
$stmtMovil = mysqli_prepare($conex, $sqlMovil);
if ($stmtMovil) {
    mysqli_stmt_bind_param($stmtMovil, "i", $idCliente);
    mysqli_stmt_execute($stmtMovil);
    $resultMovil = mysqli_stmt_get_result($stmtMovil);
    $movil = null;
    if ($resultMovil && mysqli_num_rows($resultMovil) > 0) {
        $filaMovil = mysqli_fetch_assoc($resultMovil);
        $movil = $filaMovil['movil'];
    }
    mysqli_stmt_close($stmtMovil);
}

$html = "<div style='overflow: auto;max-height: 400px;border: 1px solid #000000ff;'>
            <table class='table'>
                <thead style='position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;'>
                    <tr>
                        <th scope='col' style='background-color: #bdbdbdce; width: 130px;'>Fecha</th>
                        <th scope='col' style='background-color: #bdbdbdce; min-width: 170px;'>Especialidad</th>
                        <th scope='col' style='background-color: #bdbdbdce; min-width: 190px;'>Consentimiento</th>
                        <th scope='col' style='background-color: #bdbdbdce; width: 120px;'>Técnico</th>
                        <th scope='col' style='background-color: #bdbdbdce; width: 110px;'>Firmado</th>
                        <th scope='col' style='background-color: #bdbdbdce; width: 90px;'></th>
                    </tr>
                </thead>
                <tbody>";

$contador = 0;
while ($fila = mysqli_fetch_assoc($resultado)) {
    $id = (int)$fila['id'];
    $color = ($contador % 2 == 0) ? '#ffffffce' : '#f5f5f5ce';
    $fecha = htmlspecialchars((string)$fila['fecha'], ENT_QUOTES, 'UTF-8');
    $especialidad = htmlspecialchars((string)$fila['especialidad'], ENT_QUOTES, 'UTF-8');
    $tecnico = htmlspecialchars((string)$fila['tecnico'], ENT_QUOTES, 'UTF-8');
    $tipoTexto = (string)$fila['tipo_consentimiento'];
    $tipo = htmlspecialchars($tipoTexto, ENT_QUOTES, 'UTF-8');
    $firmado = (string)$fila['firmado'];
    $selectedNo = ($firmado === '1' || strtolower($firmado) === 'si' || strtolower($firmado) === 'sí') ? '' : 'selected';
    $selectedSi = ($selectedNo === '') ? 'selected' : '';
    $movilWhatsapp = preg_replace('/\D+/', '', (string)$movil);
    $existeFirmaTecnico = is_file(__DIR__ . "/../consentimientos/firmas/t{$id}.png");
    $claseBotonFirma = $existeFirmaTecnico ? 'btn-secondary' : 'btn-primary';
    $urlFirma = "https:// clinicagimenezcapataz.c-systemonline.com/gestion/clientes/acciones/firmar_consentimiento.php?id_cliente={$idCliente}&id_consentimiento={$id}";
    $urlVerDocumento = "https://clinicagimenezcapataz.c-systemonline.com/gestion/clientes/acciones/ver_consentimiento.php?id_cliente={$idCliente}&id_consentimiento={$id}";
    $mensajeWhatsapp = rawurlencode("Hola, esto es un mensaje para la firma del consentimiento, {$tipoTexto}, pulsa en el enlace para firmar: {$urlFirma}");
    $urlWhatsapp = "https://web.whatsapp.com/send?phone={$movilWhatsapp}&text={$mensajeWhatsapp}";
    $botonAccion = ($firmado === '1' || strtolower($firmado) === 'si' || strtolower($firmado) === 'sí')
        ? "<button type='button' class='btn btn-light' onclick=\"window.open('{$urlVerDocumento}','_blank')\" title='Ver documento'><i class='fa fa-eye'></i></button>
            <button type='button' class='btn $claseBotonFirma' onclick=\"firmarConsentimientoPorTecnico(event, {$id})\" title='Firmar por técnico'><i class='fa fa-user'></i></button>"
        : "<button type='button' class='btn btn-light' onclick=\"window.open('{$urlWhatsapp}','_blank')\" title='Enviar por WhatsApp'><img src='img/whatsapp.jpg' width='20' height='20'></button>
            <button type='button' class='btn $claseBotonFirma' onclick=\"firmarConsentimientoPorTecnico(event, {$id})\" title='Firmar por técnico'><i class='fa fa-user'></i></button>";

    $botonBorrarConsentimiento = $puedeBorrarConsentimiento ? "<button type='button' class='btn btn-danger' onclick='eliminarDetalleConsentimiento(event, $id)'><i class='fa fa-trash'></i></button>" : "";
    $botonEditarConsentimiento = $puedeEditarConsentimiento ? "<button type='button' class='btn btn-success' onclick='editarDetalleConsentimiento(event, $id)'><i class='fa fa-save'></i></button>" : "";

    $html .= "<tr>
                <td style='background-color:$color'>
                    <input type='date' class='form-control form-control-sm' id='fecha_linea_consentimiento_$id'
                           style='background-color:$color;border:none;min-width:130px' value='$fecha'>
                </td>
                <td style='background-color:$color'>
                    <input type='text' class='form-control form-control-sm'
                           style='background-color:$color;border:none;min-width:170px' value='$especialidad' readonly>
                </td>
                <td style='background-color:$color'>
                    <input type='text' class='form-control form-control-sm' id='tipo_linea_consentimiento_$id'
                           style='background-color:$color;border:none;min-width:220px' value='$tipo'>
                </td>
                <td style='background-color:$color'>
                    <input type='text' class='form-control form-control-sm' id='tecnico_linea_consentimiento_$id'
                           style='background-color:$color;border:none;min-width:120px' value='$tecnico' readonly>
                </td>
                <td style='background-color:$color'>
                    <select class='form-select form-select-sm' id='firmado_linea_consentimiento_$id'
                            style='background-color:$color;border:none;min-width:95px'>
                        <option value='0' $selectedNo>No</option>
                        <option value='1' $selectedSi>Sí</option>
                    </select>
                </td>
                <td style='background-color:$color'>
                    <div class='btn-group btn-group-sm'>
                        {$botonAccion}
                        {$botonEditarConsentimiento}
                        {$botonBorrarConsentimiento}
                    </div>
                </td>
            </tr>";
    $contador++;
}

if ($contador === 0) {
    $html .= "<tr><td colspan='5' class='text-center text-muted'>Sin consentimientos.</td></tr>";
}

$html .= "</tbody></table></div>";

echo json_encode(["success" => true, "html" => $html]);
?>
