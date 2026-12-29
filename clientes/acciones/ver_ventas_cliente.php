<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

// Función para formatear fechas si no existe
if (!function_exists('formatearFechaDmy')) {
    function formatearFechaDmy($fecha) {
        if (empty($fecha) || $fecha == '0000-00-00' || $fecha == '0000-00-00 00:00:00') {
            return '';
        }
        $fechaObj = DateTime::createFromFormat('Y-m-d', $fecha);
        if (!$fechaObj) {
            $fechaObj = DateTime::createFromFormat('Y-m-d H:i:s', $fecha);
        }
        return $fechaObj ? $fechaObj->format('d/m/Y') : $fecha;
    }
}

$idCliente = $_POST['codigo_cliente'] ?? '';

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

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
    ORDER BY f.fecha DESC, f.numero_factura DESC
    LIMIT 100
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
    ORDER BY p.fecha DESC, p.numero_presupuesto DESC
    LIMIT 100
";
$stmtPptos = $conex->prepare($sqlPptos);
$resultadoPptos = false;
if ($stmtPptos) {
    $stmtPptos->bind_param("s", $idCliente);
    if ($stmtPptos->execute()) {
        $resultadoPptos = $stmtPptos->get_result();
    }
}

// Inicializar variable de contador
$cont = 0;
?>

<div class="card p-3">
    <div class="accordion" id="accordionDocumentos">
        <!-- FACTURAS -->
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFacturas" aria-expanded="false" aria-controls="collapseFacturas">
                    FACTURAS
                </button>
            </h2>
            <div id="collapseFacturas" class="accordion-collapse collapse" data-bs-parent="#accordionDocumentos">
                <div class="accordion-body">
                    <!-- Tabla Facturas -->
                    <div class="container_contactos p-3">
                        <table class="table">
                            <thead>
                            <tr>
                                <th scope="col">Factura</th>
                                <th scope="col">Fecha</th>
                                <th scope="col">Artículos</th>
                                <th scope="col">Importe s/IVA</th>
                                <th scope="col">Pagada</th>
                                <th scope="col">Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $hayFacturas = false;
                            while ($resultadoFacturas && $filaFacturas = mysqli_fetch_assoc($resultadoFacturas)) {
                                $hayFacturas = true;
                                $idFactura = (int)$filaFacturas['id_factura'];
                                $numeroFactura = htmlspecialchars((string)$filaFacturas['numero_factura'], ENT_QUOTES, 'UTF-8');
                                $cantidad = (float)$filaFacturas['cant'];
                                $total = (float)$filaFacturas['total'];
                                $iva = (float)$filaFacturas['ivaa'];
                                $divisorIva = 1 + ($iva / 100);
                                $importeSinIva = abs($divisorIva) > 0.000001 ? $total / $divisorIva : $total;
                                $pagada = $total > 0 && ((float)$filaFacturas['valor_cobrado'] + 0.005) >= $total;
                                $estadoPago = $pagada
                                    ? "<span class='badge bg-success'>SI</span>"
                                    : "<span class='badge bg-danger'>NO</span>";

                                echo "
                                <tr>
                                    <td>" . $numeroFactura . "</td>
                                    <td>" . formatearFechaDmy($filaFacturas['fecha']) . "</td>
                                    <td>" . number_format($cantidad, 2, ',', '.') . "</td>
                                    <td>" . number_format($importeSinIva, 2, ',', '.') . " €</td>
                                    <td>" . $estadoPago . "</td>
                                    <td>
                                        <button type='button' class='btn btn-info' onClick=\"imprimirFacturas(event, '" . $idFactura . "')\"><i class='fa-solid fa-print'></i> Imprimir</button>
                                        <button type='button' class='btn btn-info' onClick=\"verFactura(event, '" . $idFactura . "')\"><i class='fa fa-search'></i></button>
                                    </td>
                                </tr>";
                            }
                            if (!$hayFacturas) {
                                echo "<tr><td colspan='6' class='text-center text-muted'>No hay facturas para este paciente.</td></tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- PRESUPUESTOS -->
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePptos" aria-expanded="false" aria-controls="collapsePptos">
                    PRESUPUESTOS
                </button>
            </h2>
            <div id="collapsePptos" class="accordion-collapse collapse" data-bs-parent="#accordionDocumentos">
                <div class="accordion-body">
                    <!-- Tabla Presupuestos -->
                    <div class="container_contactos p-3">
                        <table class="table">
                            <thead>
                            <tr>
                                <th scope="col">Presupuesto</th>
                                <th scope="col">Fecha</th>
                                <th scope="col">Artículos</th>
                                <th scope="col">Importe s/IVA</th>
                                <th scope="col">Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $hayPresupuestos = false;
                            while ($resultadoPptos && $filaPptos = mysqli_fetch_assoc($resultadoPptos)) {
                                $hayPresupuestos = true;
                                $idPresupuesto = (int)$filaPptos['id_presupuesto'];
                                $numeroPresupuesto = htmlspecialchars((string)$filaPptos['numero_presupuesto'], ENT_QUOTES, 'UTF-8');
                                $cantidad = (float)$filaPptos['cant'];
                                $total = (float)$filaPptos['total'];
                                $iva = (float)$filaPptos['ivaa'];
                                $divisorIva = 1 + ($iva / 100);
                                $importeSinIva = abs($divisorIva) > 0.000001 ? $total / $divisorIva : $total;
                                $idPlanTratamiento = (int)($filaPptos['id_plan_tratamiento'] ?? 0);
                                $botonPlanTratamiento = $idPlanTratamiento > 0
                                    ? "<button type='button' class='btn btn-warning' onClick=\"abrirPlanTratamientoCliente('" . $idPlanTratamiento . "')\"><i class='fa-solid fa-pen-to-square'></i> Abrir plan</button>"
                                    : "<button type='button' class='btn btn-success' onClick=\"crearPlanTratamientoDesdePresupuestoCliente('" . $idPresupuesto . "')\"><i class='fa-solid fa-clipboard-list'></i> Crear plan</button>";
                                echo "
                                <tr>
                                    <td>" . $numeroPresupuesto . "</td>
                                    <td>" . formatearFechaDmy($filaPptos['fecha']) . "</td>
                                    <td>" . number_format($cantidad, 2, ',', '.') . "</td>
                                    <td>" . number_format($importeSinIva, 2, ',', '.') . " €</td>
                                    <td>
                                        <button type='button' class='btn btn-info' onClick=\"imprimirPptos(event, '" . $idPresupuesto . "')\"><i class='fa-solid fa-print'></i> Imprimir</button>
                                        <button type='button' class='btn btn-info' onClick=\"verPpto(event, '" . $idPresupuesto . "')\"><i class='fa fa-search'></i></button>
                                        " . $botonPlanTratamiento . "
                                    </td>
                                </tr>";
                            }
                            if (!$hayPresupuestos) {
                                echo "<tr><td colspan='5' class='text-center text-muted'>No hay presupuestos para este paciente.</td></tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
    

    
