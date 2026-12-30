<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/validaciones.php";
require_once __DIR__ . "/../includes/documentacion.php";
requerirPermiso('ver_submenu_clientes_listado-de-clientes');

header('Content-Type: application/json; charset=utf-8');

/** Escapa un valor para HTML (lo usan también las pestañas incluidas). */
function h($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$idCliente = (int)($_REQUEST['id_cliente'] ?? 0);
$stmt = $conex->prepare("SELECT * FROM clientes WHERE codigo_cliente = ?");
$stmt->bind_param('i', $idCliente);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if (!$row) {
    echo json_encode(['success' => false, 'mensaje' => 'El cliente no existe.']);
    exit;
}

$formasPago = $conex->query("SELECT forma_pago, nombre FROM formas_pago ORDER BY nombre")->fetch_all(MYSQLI_ASSOC);

// Pestañas. Ventas, deudas y pagos (tabs_editar/tab_ventas.php, tab_deudas.php,
// tab_pagos.php) vuelven en la Fase 5, cuando la facturación se conecte con las reservas.
$pestanas = [
    // id del panel => [texto de la pestaña, archivo]
    'datos-generales-e' => ['GENERAL', 'tab_datos_generales.php'],
    'datos-financieros-e' => ['DATOS FINANCIEROS', 'tab_datos_financieros.php'],
    'datos-factura' => ['DATOS DE FACTURA', 'tab_datos_factura.php'],
    'conductores' => ['CONDUCTORES', 'tab_conductores.php'],
    'reservas' => ['RESERVAS', 'tab_reservas.php'],
    'documentacion' => ['DOCUMENTACIÓN', 'tab_documentacion.php'],
];

$navegacion = '';
$paneles = '';
$primera = true;
foreach ($pestanas as $idPanel => $pestana) {
    [$textoPestana, $archivoPestana] = $pestana; // Los tabs no deben reutilizar estos nombres.
    ob_start();
    include __DIR__ . '/tabs_editar/' . $archivoPestana;
    $contenido = ob_get_clean();

    $navegacion .= '
        <li class="nav-item" role="presentation">
            <button class="nav-link' . ($primera ? ' active' : '') . '" id="' . $idPanel . '-tab" data-bs-toggle="tab"
                    data-bs-target="#' . $idPanel . '" type="button" role="tab" aria-controls="' . $idPanel . '"
                    aria-selected="' . ($primera ? 'true' : 'false') . '">' . $textoPestana . '</button>
        </li>';
    $paneles .= '
        <div class="tab-pane fade' . ($primera ? ' show active' : '') . ' p-3" id="' . $idPanel . '" role="tabpanel"
             aria-labelledby="' . $idPanel . '-tab">' . $contenido . '</div>';
    $primera = false;
}

$nacionalidades = ['Española', 'Portuguesa', 'Francesa', 'Italiana', 'Alemana', 'Británica', 'Neerlandesa', 'Belga',
    'Suiza', 'Rumana', 'Búlgara', 'Ucraniana', 'Polaca', 'Marroquí', 'China', 'Estadounidense', 'Argentina',
    'Colombiana', 'Venezolana', 'Ecuatoriana', 'Peruana'];
$listaNacionalidades = '<datalist id="lista_nacionalidades">';
foreach ($nacionalidades as $nacionalidad) {
    $listaNacionalidades .= '<option value="' . $nacionalidad . '">';
}
$listaNacionalidades .= '</datalist>';

$htmlContent = '
<form enctype="multipart/form-data" id="form_editar_cliente" onsubmit="return false;">
    <input type="hidden" id="id_cliente" name="id_cliente" value="' . $idCliente . '">
    <input type="hidden" id="tipo" value="' . h($row['tipo_cliente']) . '">
    <input type="hidden" id="id_preferencia_contacto" value="' . (int)$row['preferencia_contacto'] . '">
    <input type="hidden" id="id_fuente_captacion" value="' . (int)$row['fuente_captacion'] . '">
    ' . $listaNacionalidades . '
    <style>
        #form_editar_cliente .cliente-edit-tabs { align-items: flex-end; flex-wrap: wrap; gap: 2px 3px; margin-bottom: 0; }
        #form_editar_cliente .cliente-edit-tabs .nav-link { padding: .22rem .45rem; font-size: .72rem; line-height: 1.1; min-height: 27px; white-space: nowrap; }
        #form_editar_cliente .cliente-edit-tabs .nav-link.active { margin-bottom: -1px; }
        #form_editar_cliente .cliente-edit-tab-content > .tab-pane { padding: .5rem .25rem 0 !important; }
    </style>
    <ul class="nav nav-tabs cliente-edit-tabs" id="tabs_ficha_cliente" role="tablist">' . $navegacion . '
    </ul>
    <div class="tab-content cliente-edit-tab-content" id="contenido_ficha_cliente">' . $paneles . '
    </div>
</form>';

echo json_encode([
    'success' => true,
    'htmlContent' => $htmlContent,
    'avisos' => $row['avisos'],
    'bloqueo_ventas' => $row['bloquear_ventas'],
    'nombre_cliente' => trim($row['nombre'] . ' ' . $row['apellidos']),
]);
