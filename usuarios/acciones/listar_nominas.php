<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";
require_once "nominas_tabla.php";

mysqli_set_charset($conex, "utf8");
header('Content-Type: application/json; charset=utf-8');

if (!asegurarTablaNominasUsuarios($conex)) {
    echo json_encode(['success' => false, 'message' => $conex->error]);
    exit;
}

$idUsuario = filter_input(INPUT_POST, 'id_usuario', FILTER_VALIDATE_INT);
if (!$idUsuario) {
    echo json_encode(['success' => false, 'message' => 'Usuario no valido.']);
    exit;
}

$stmt = mysqli_prepare($conex, "SELECT * FROM nominas_usuarios WHERE id_usuario = ? ORDER BY fecha DESC, id DESC");
mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$permisoEditar = comprobarPermiso('editar_usuario');
$permisoBorrar = comprobarPermiso('borrar_usuario');

$html = '';
while ($row = mysqli_fetch_assoc($resultado)) {
    $id = (int)$row['id'];
    $html .= "<tr id='nomina_usuario_$id'>";
    $html .= "<td><input type='date' class='form-control form-control-sm nomina-campo-$id' data-campo='fecha' value='" . htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8') . "'></td>";
    $html .= "<td><input type='month' class='form-control form-control-sm nomina-campo-$id' data-campo='mes' value='" . htmlspecialchars($row['mes'], ENT_QUOTES, 'UTF-8') . "'></td>";
    $html .= "<td><input type='text' class='form-control form-control-sm nomina-campo-$id' data-campo='nombre' value='" . htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8') . "'></td>";
    $html .= "<td><input type='text' class='form-control form-control-sm nomina-campo-$id' data-campo='dni' value='" . htmlspecialchars($row['dni'], ENT_QUOTES, 'UTF-8') . "'></td>";
    $camposImportes = [
        'salario_base_extras',
        'aportaciones_ss_trabajador',
        'irpf_porcentaje',
        'irpf_valor',
        'total_deducir',
        'liquido_percibido',
        'aportacion_ss_empresa',
        'total_ss',
        'total_coste_empresa'
    ];
    foreach ($camposImportes as $campo) {
        $html .= "<td><input type='number' step='0.01' class='form-control form-control-sm text-end nomina-campo-$id' data-campo='$campo' value='" . number_format((float)$row[$campo], 2, '.', '') . "' oninput='calcularNominaUsuario($id)'></td>";
    }
    $botonEditar = $permisoEditar ? "<button type='button' class='btn btn-success' onclick='guardarNominaUsuario($id)'><i class='fa fa-save'></i></button>" : "";
    $botonBorrar = $permisoBorrar ? "<button type='button' class='btn btn-danger' onclick='borrarNominaUsuario($id)'><i class='fa fa-trash'></i></button>" : "";

    $html .= "<td><div class='btn-group btn-group-sm'>
                $botonEditar
                $botonBorrar
              </div></td>";
    $html .= "</tr>";
}
mysqli_stmt_close($stmt);

echo json_encode(['success' => true, 'html' => $html]);
