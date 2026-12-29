<?php
//alerta de errores
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
require_once __DIR__ . "/../includes/conex.php";
require_once __DIR__ . "/../includes/funciones.php";
require_once __DIR__ . "/../includes/deudas_clientes.php";

session_start();

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$sqlFp = "SELECT * FROM formas_pago";
$resultadoFp = $conex->query($sqlFp);

$sqlIva = "SELECT * FROM tipos_iva";
$resultadoIva = $conex->query($sqlIva);

$idCliente = $_REQUEST["id_cliente"];
$sql = "SELECT * FROM clientes WHERE codigo_cliente = $idCliente";
$resultado = $conex->query($sql);
$row = $resultado->fetch_array();
$resumenDeuda = recalcularDeudaPaciente($conex, $idCliente);
$row['total_adeudado'] = $resumenDeuda['total_adeudado'];
$row['pagos_realizados'] = $resumenDeuda['pagos_realizados'];
$row['pagos_pendientes'] = $resumenDeuda['pagos_pendientes'];

$tipoCliente = $row["tipo_cliente"];

$cc = $row["cc"];
$banco1 = substr($cc, 0, 4);
$banco2 = substr($cc, 4, 4);
$banco3 = substr($cc, 8, 2);
$banco4 = substr($cc, 10, 10);

//LISTAR LOS CONTACTOS DEL CLIENTE
$sqlContactos = "SELECT * FROM contactos_cli WHERE codigo_cliente = '$idCliente'";
$resultContactos = mysqli_query($conex, $sqlContactos);

$arrayContactos = array();

while ($contacto = mysqli_fetch_array($resultContactos)) {
    $itemContacto = [
        "id" => $contacto['id_contacto'],
        "nombre" => $contacto['nombre_contacto'],
        "telefono" => $contacto['telefono_contacto'],
        "email" => $contacto['correo_contacto'],
    ];

    $arrayContactos[] = $itemContacto;
}

//FACTURAS
$sqlFacturas = "
    SELECT 
        f.id_factura,
        f.numero_factura,
        f.fecha,
        f.codigo_cliente,
        COALESCE(f.total, 0) AS total,
        COALESCE(f.iva, 0) AS ivaa,
        COALESCE(f.valor_cobrado, 0) AS valor_cobrado,
        COALESCE(fd.cant, 0) AS cant,
        COALESCE(fd.imp, 0) AS imp
    FROM facturas f
    LEFT JOIN (
        SELECT id_factura,
               SUM(COALESCE(cantidad, 0)) AS cant,
               SUM(COALESCE(importe, 0)) AS imp
        FROM facturas_det
        GROUP BY id_factura
    ) fd ON f.id_factura = fd.id_factura
    WHERE f.codigo_cliente = ?
      AND f.numero_factura != 0
    ORDER BY f.fecha DESC, f.numero_factura DESC LIMIT 100
";
$stmtFacturas = $conex->prepare($sqlFacturas);
$resultadoFacturas = false;
if ($stmtFacturas) {
    $stmtFacturas->bind_param("s", $idCliente);
    if ($stmtFacturas->execute()) {
        $resultadoFacturas = $stmtFacturas->get_result();
    }
}

//PRESUPUESTOS
$sqlPptos = "
    SELECT 
        p.id_presupuesto,
        p.numero_presupuesto,
        p.fecha,
        p.codigo_cliente,
        COALESCE(p.total, 0) AS total,
        COALESCE(p.iva, 0) AS ivaa,
        COALESCE(pd.cant, 0) AS cant,
        COALESCE(pd.imp, 0) AS imp,
        COALESCE(conv.id_plan_tratamiento, 0) AS id_plan_tratamiento
    FROM presupuestos p
    LEFT JOIN (
        SELECT id_presupuesto,
               SUM(COALESCE(cantidad, 0)) AS cant,
               SUM(COALESCE(importe, 0)) AS imp
        FROM presupuestos_det
        GROUP BY id_presupuesto
    ) pd ON p.id_presupuesto = pd.id_presupuesto
    LEFT JOIN (
        SELECT c.id_presupuesto,
               MAX(c.id_plan_tratamiento) AS id_plan_tratamiento
        FROM convertidos c
        INNER JOIN planes_tratamiento pt
            ON pt.id_plan_tratamiento = c.id_plan_tratamiento
        GROUP BY c.id_presupuesto
    ) conv ON conv.id_presupuesto = p.id_presupuesto
    WHERE p.codigo_cliente = ?
      AND p.numero_presupuesto != 0
    ORDER BY p.fecha DESC, p.numero_presupuesto DESC LIMIT 100
";
$stmtPptos = $conex->prepare($sqlPptos);
$resultadoPptos = false;
if ($stmtPptos) {
    $stmtPptos->bind_param("s", $idCliente);
    if ($stmtPptos->execute()) {
        $resultadoPptos = $stmtPptos->get_result();
    }
}

// Obtener contenido de los tabs
ob_start();
include 'tabs_editar/tab_datos_generales.php';
$tab_datos_generales = ob_get_clean();

ob_start();
include 'tabs_editar/tab_datos_financieros.php';
$tab_datos_financieros = ob_get_clean();

ob_start();
include 'tabs_editar/tab_datos_factura.php';
$tab_datos_factura = ob_get_clean();

ob_start();
include 'tabs_editar/tab_ventas.php';
$tab_ventas = ob_get_clean();

ob_start();
include 'tabs_editar/tab_documentacion.php';
$tab_documentacion = ob_get_clean();

ob_start();
include 'tabs_editar/tab_bonos.php';
$tab_bonos = ob_get_clean();

ob_start();
include 'tabs_editar/tab_volantes.php';
$tab_volantes = ob_get_clean();

ob_start();
include 'tabs_editar/tab_propuesta_tto.php';
$tab_propuesta_tto = ob_get_clean();

ob_start();
include 'tabs_editar/tab_plan_tto.php';
$tab_plan_tto = ob_get_clean();

ob_start();
include '../citas/tabs_editar/tab_historial_clinico.php';
$tab_historial_clinico = ob_get_clean();

ob_start();
include '../citas/tabs_editar/tab_historial_citas.php';
$tab_historial_citas = ob_get_clean();

ob_start();
include 'tabs_editar/tab_consentimientos.php';
$tab_consentimientos = ob_get_clean();

ob_start();
include 'tabs_editar/tab_deudas.php';
$tab_deudas = ob_get_clean();

ob_start();
include 'tabs_editar/tab_pagos.php';
$tab_pagos = ob_get_clean();

$htmlContent = '
<form enctype="multipart/form-data" id="form_editar_cliente">
    <input type="hidden" name="contactos">
    <input type="hidden" name="dto_familias">
    <input type="hidden" name="dto_articulos">
    <input type="hidden" id="id_cliente" name="id_cliente" value="' . $idCliente . '">
    <input type="hidden" id="tipo" value="' . $tipoCliente . '">
    <input type="hidden" id="id_preferencia_contacto" value="' . $row['preferencia_contacto'] . '">
    <input type="hidden" id="id_fuente_captacion" value="' . $row['fuente_captacion'] . '">
    <style>
        #form_editar_cliente .cliente-edit-tabs {
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 2px 3px;
            margin-bottom: 0;
        }

        #form_editar_cliente .cliente-edit-tabs .nav-link {
            padding: .22rem .45rem;
            font-size: .72rem;
            line-height: 1.1;
            min-height: 27px;
            white-space: nowrap;
        }

        #form_editar_cliente .cliente-edit-tabs .nav-link.active {
            margin-bottom: -1px;
        }

        #form_editar_cliente .cliente-edit-tab-content > .tab-pane {
            padding: .5rem .25rem 0 !important;
        }
    </style>
    <!-- Nav tabs -->
    <ul class="nav nav-tabs cliente-edit-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-generales-tab-e" data-bs-toggle="tab"
                    data-bs-target="#datos-generales-e" type="button" role="tab" aria-controls="datos-generales-e"
                    aria-selected="true">GENERAL
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="datos-factura-tab" data-bs-toggle="tab"
                    data-bs-target="#datos-factura" type="button" role="tab" aria-controls="datos-factura"
                    aria-selected="true">DATOS DE FACTURA
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="deudas-tab" data-bs-toggle="tab"
                    data-bs-target="#deudas" type="button" role="tab" aria-controls="deudas"
                    aria-selected="true">DEUDAS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="pagos-tab" data-bs-toggle="tab"
                    data-bs-target="#pagos" type="button" role="tab" aria-controls="pagos"
                    aria-selected="false">PAGOS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="ventas-tab" data-bs-toggle="tab"
                    data-bs-target="#ventas" type="button" role="tab" aria-controls="ventas"
                    aria-selected="true">VENTAS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="documentacion-tab" data-bs-toggle="tab"
                    data-bs-target="#documentacion" type="button" role="tab" aria-controls="documentacion"
                    aria-selected="true">DOCUMENTACIÓN
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="bonos-tab" data-bs-toggle="tab"
                    data-bs-target="#bonos" type="button" role="tab" aria-controls="bonos"
                    aria-selected="true">BONOS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="volantes-tab" data-bs-toggle="tab"
                    data-bs-target="#volantes" type="button" role="tab" aria-controls="volantes"
                    aria-selected="true">VOLANTES
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="historial-citas-tab" data-bs-toggle="tab"
                data-bs-target="#historial-citas" type="button" role="tab" aria-controls="historial-citas"
                aria-selected="true">H.CITAS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="historial-clinico-tab" data-bs-toggle="tab"
                data-bs-target="#historial-clinico" type="button" role="tab" aria-controls="historial-clinico"
                aria-selected="true">H.CLÍNICO
            </button>
        </li>
            <li class="nav-item" role="presentation">
            <button class="nav-link" id="propuesta-tto-tab" data-bs-toggle="tab"
                    data-bs-target="#propuesta-tto" type="button" role="tab" aria-controls="propuesta-tto"
                    aria-selected="true">PROPUESTA TTO
            </button>
        </li>
            <li class="nav-item" role="presentation">
            <button class="nav-link" id="plan-tto-tab" data-bs-toggle="tab"
                    data-bs-target="#plan-tto" type="button" role="tab" aria-controls="plan-tto"
                    aria-selected="true">PLAN TTO
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="consentimientos-tab" data-bs-toggle="tab"
                    data-bs-target="#consentimientos" type="button" role="tab" aria-controls="consentimientos"
                    aria-selected="true">CONSENTIMIENTOS
            </button>
        </li>
    </ul>
    <!-- Tab panes -->
    <div class="tab-content cliente-edit-tab-content" id="myTabContent">
        <div class="tab-pane fade show active p-3" id="datos-generales-e" role="tabpanel"
             aria-labelledby="datos-generales-tab-e">
             ' . $tab_datos_generales . '
        </div>
        <div class="tab-pane fade p-3" id="datos-financieros_e" role="tabpanel" aria-labelledby="datos-financieros-tab">
            ' . $tab_datos_financieros . '
        </div>
        <div class="tab-pane fade p-3" id="datos-factura" role="tabpanel" aria-labelledby="datos-factura-tab">
            ' . $tab_datos_factura . '
        </div>
        <div class="tab-pane fade p-3" id="deudas" role="tabpanel" aria-labelledby="deudas-tab">
            ' . $tab_deudas . '
        </div>
        <div class="tab-pane fade p-3" id="pagos" role="tabpanel" aria-labelledby="pagos-tab">
            ' . $tab_pagos . '
        </div>
        <div class="tab-pane fade p-3" id="ventas" role="tabpanel" aria-labelledby="ventas-tab">
            ' . $tab_ventas . '
        </div>
        <div class="tab-pane fade p-3" id="documentacion" role="tabpanel" aria-labelledby="documentacion-tab">
            ' . $tab_documentacion . '
        </div>
        <div class="tab-pane fade p-3" id="bonos" role="tabpanel" aria-labelledby="bonos-tab">
            ' . $tab_bonos . '
        </div>
        <div class="tab-pane fade p-3" id="volantes" role="tabpanel" aria-labelledby="volantes-tab">
            '. $tab_volantes .'
        </div>
        <div class="tab-pane fade p-3" id="historial-citas" role="tabpanel" aria-labelledby="historial-citas-tab">
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente(\'historial-citas\', this)">
                    <i class="fa-solid fa-rotate"></i> Actualizar
                </button>
            </div>
            '. $tab_historial_citas .'
        </div>
        <div class="tab-pane fade p-3" id="historial-clinico" role="tabpanel" aria-labelledby="historial-clinico-tab">
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente(\'historial-clinico\', this)">
                    <i class="fa-solid fa-rotate"></i> Actualizar
                </button>
            </div>
            '. $tab_historial_clinico .'
        </div>
        <div class="tab-pane fade p-3" id="propuesta-tto" role="tabpanel" aria-labelledby="propuesta-tto-tab">
            '. $tab_propuesta_tto .'
        </div>
        <div class="tab-pane fade p-3" id="plan-tto" role="tabpanel" aria-labelledby="plan-tto-tab">
            '. $tab_plan_tto .'
        </div>
        <div class="tab-pane fade p-3" id="consentimientos" role="tabpanel" aria-labelledby="consentimientos-tab">
            '. $tab_consentimientos .'
        </div>
    </div>
</form>';

echo json_encode([
    'htmlContent' => $htmlContent,
    'avisos' => $row['avisos'],
    'bloqueo_ventas' => $row['bloquear_ventas'], 
    'contactos' => $arrayContactos,
    'nombre_cliente' => $row['nombre'] . ' ' . $row['apellidos']
]);
?>
