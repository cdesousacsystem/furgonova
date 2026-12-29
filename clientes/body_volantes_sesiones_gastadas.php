<?php require_once __DIR__ . '/../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";

mysqli_set_charset($conex, "utf8");

$id_volante = isset($_POST["id_volante"]) ? $conex->real_escape_string($_POST["id_volante"]) : '';
$id_cliente = isset($_POST["id_cliente"]) ? $conex->real_escape_string($_POST["id_cliente"]) : '';
$html_content = "";
$contador = 0;

$sql = "SELECT * FROM clientes_volantes_detalles WHERE id_volante = '$id_volante'";
$result = mysqli_query($conex, $sql);
$html_content .= "<div class='card'>";
$html_content .= "<div class='col-md-12'>";
$html_content .= "<div style='overflow: auto;max-height: 300px;'>";
$html_content .= "<table class='table'>";
$html_content .= "<thead style='position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;'>";
$html_content .= "<tr>";
$html_content .= "<th scope='col' style='background-color: #bdbdbdce;'>Fecha</th>";
$html_content .= "<th scope='col' style='background-color: #bdbdbdce;'>Cita</th>";
$html_content .= "</tr>";
$html_content .= "</thead>";
$html_content .= "<tbody style='border: 1px solid #afafafff;'>";

while ($row = mysqli_fetch_array($result)) {
    $id_cita = $row["id_cita"];
    $fecha = $row["fecha"];
    
    if ($contador % 2 == 0) {
        $color_det = '#ffffffce';
    } else {
        $color_det = '#f5f5f5ce';
    }

    $html_content .= "<tr id='detalle-$contador'>";
    $html_content .= "<td style='background-color:$color_det'><input type='text' style='min-width:100px;background-color:$color_det;border:none' class='form-control form-control-sm' value='" . date("d/m/Y", strtotime($fecha)) . "' readonly></td>";
    $html_content .= "<td style='background-color:$color_det'>
                        <button type='button' class='btn btn-primary btn-sm' onclick='abrirCitaBonosGastados(" . $id_cita . ", true)' title='Abrir cita'>
                            <i class='fa fa-eye'></i> Abrir cita
                        </button>
                      </td>";
 
    $html_content .= "</tr>";
    $contador++;
}

$html_content .= "</tbody>";
$html_content .= "</table>";
$html_content .= "</div>";
$html_content .= "</div>";
$html_content .= "</div>";

if (mysqli_num_rows($result) > 0) {
    echo json_encode(["success" => true, "html" => $html_content, "total" => $contador]);
} else {
    $empty_table = "<div class='col-md-12'>";
    $empty_table .= "<div style='overflow: auto;max-height: 300px;'>";
    $empty_table .= "<table class='table'>";
    $empty_table .= "<thead style='position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;'>";
    $empty_table .= "<tr><th scope='col' style='background-color: #bdbdbdce;'>Fecha</th><th scope='col' style='background-color: #bdbdbdce;'>Cita</th><th scope='col' style='background-color: #bdbdbdce;'>Acciones</th></tr>";
    $empty_table .= "</thead>";
    $empty_table .= "<tbody style='border: 1px solid #afafafff;'><tr><td colspan='3' class='text-center text-muted'>No hay sesiones gastadas para este bono.</td></tr></tbody>";
    $empty_table .= "</table>";
    $empty_table .= "</div>";
    $empty_table .= "</div>";
    echo json_encode(["success" => true, "html" => $empty_table, "total" => 0]);
}