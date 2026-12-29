<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="d-flex justify-content-end mb-2">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('ventas', this)">
        <i class="fa-solid fa-rotate"></i> Actualizar
    </button>
</div>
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
