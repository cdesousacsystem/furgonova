<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once('../../includes/conex.php');
require_once('../../includes/funciones.php');
require_once(__DIR__ . '/../../includes/colores_odontograma.php');
$id_presupuesto = $_REQUEST['id_presupuesto'];
$sql = "SELECT * FROM presupuestos WHERE id_presupuesto = $id_presupuesto";
$result = mysqli_query($conex, $sql);
$presupuesto = mysqli_fetch_assoc($result);
$codigo_cliente = $presupuesto['codigo_cliente'];
$numero_presupuesto = $presupuesto['numero_presupuesto'];
$titulo = trim($presupuesto['titulo'] ?? '');
$valorar = $presupuesto['valorar'];
$sql = "SELECT * FROM presupuestos_det WHERE id_presupuesto = $id_presupuesto ORDER BY id_presupuesto_det ASC";
$result = mysqli_query($conex, $sql);
$detalles = [];
if (mysqli_num_rows($result) != 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $detalles[] = $row;
    }
}
$items_per_page = 20;
$lineas_impresion = [];

foreach ($detalles as $detalle) {
    $piezas = [];

    for ($i = 11; $i <= 48; $i++) {
        if (!empty($detalle[$i]) && $detalle[$i] == 1) {
            $piezas[] = $i;
        }
    }

    $detalle['piezas_impresion'] = $piezas;
    $lineas_impresion[] = $detalle;
}

$total_items = count($lineas_impresion);
$num_pages = $total_items > 0 ? ceil($total_items / $items_per_page) : 1;
$paginated_details = array_chunk($lineas_impresion, $items_per_page);

if (!empty($presupuesto['forma_pago'])) {
    $sqlFormaPagos = "SELECT nombre FROM formas_pago WHERE forma_pago = " . $presupuesto['forma_pago'];
    $resultFormaPagos = $conex->query($sqlFormaPagos);
    $rowFormaPagos = $resultFormaPagos->fetch_array();
    $resultFormaPagos = $rowFormaPagos['nombre'];
} else {
    $resultFormaPagos = 'Sin Asignar';
}
$sqlcli = "select * from clientes where codigo_cliente='" . $codigo_cliente . "' limit 1";
$rescli = mysqli_query($conex, $sqlcli);
$filacli = mysqli_fetch_array($rescli);
$sqle = "select * from generales  where id_general='" . $_SESSION['id_general'] . "' limit 1";
$rese = mysqli_query($conex, $sqle);
$filae = mysqli_fetch_array($rese);
$imagen = $filae['imagen'];
$nombre = $filae['nombre_fiscal'];
$cifg = $filae['cif'];
$telg = $filae['telefono'];
$emailg = $filae['email'];
$web = $filae['web'];
$cpg = $filae['cp'];
$direcciong = $filae['direccion'];
$provinciag = $filae['provincia'];
$poblaciong = $filae['poblacion'];
$iban = $filae['iban'];
$texto_legal = $filae['texto_legal'];

// AGREGAR: Obtener datos del odontograma
$piezas_guardadas = [];
$id_articulo = [];
$tratamiento_img = [];
$numero_pieza = [];
$rotate = [];
$color_pieza = [];
$tratamiento_pieza = [];
for ($i = 11; $i <= 48; $i++) {
    $tratamiento_img[$i] = "../../img/piezas/" . $i . ".png";
}
$sql_piezas = "SELECT pd.*, a.color AS color_articulo FROM presupuestos_det pd LEFT JOIN articulos a ON a.id_articulo = pd.id_articulo WHERE pd.id_presupuesto = $id_presupuesto";
$result_piezas = mysqli_query($conex, $sql_piezas);
if ($result_piezas && mysqli_num_rows($result_piezas) > 0) {
    while ($row_piezas = mysqli_fetch_assoc($result_piezas)) {
        for ($i = 11; $i <= 48; $i++) {
            if (isset($row_piezas[$i]) && $row_piezas[$i] == 1) {
                $piezas_guardadas[$i] = true;
                $id_articulo[$i] = $row_piezas['id_articulo'];
                // Si varias líneas marcan la misma pieza, se queda con el color de la última.
                $tratamiento_pieza[$i] = tratamientoOdontograma($conex, $row_piezas['id_articulo'], $row_piezas['descripcion'] ?? '');
                $color_pieza[$i] = $tratamiento_pieza[$i]['color'];
                $img_path = "../../tratamientos/img_tratamientos/" . $id_articulo[$i] . ".jpg";
                if (file_exists($img_path)) {
                    $tratamiento_img[$i] = $img_path;
                    $numero_pieza[$i] = $i;
                    $rotate[$i] = "transform: rotate(180deg);";
                } else {
                    $tratamiento_img[$i] = "../../img/piezas/" . $i . ".png";
                    $numero_pieza[$i] = '';
                    $rotate[$i] = "";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto C-System</title>
    <style>
        body {
            font-family: 'Oswald', Arial, sans-serif;
            background: #fff;
            font-size: 12px;
            margin: 0;
            padding: 0;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        .header-table td {
            vertical-align: top;
        }

        .logo {
            width: 180px;
        }

        .company-name {
            font-size: 18px;
            font-weight: bold;
        }

        .company-details {
            font-size: 12px;
        }

        .separator {
            height: 2px;
            background: #000;
            margin: 8px 0;
        }

        .client-table, .invoice-table, .items-table, .totals-table, .payment-table {
            margin-bottom: 8px;
        }

        .budget-title {
            font-size: 16px;
            margin: 0 4px 8px;
            overflow-wrap: anywhere;
        }

        .client-table td {
            font-size: 12px;
            padding: 2px 4px;
        }

        .invoice-table th, .invoice-table td {
            font-size: 11px;
            padding: 2px 4px;
            border: 1px solid #ddd;
            border-left: 0;
            border-right: 0;
            text-align: center;
        }

        .invoice-table th {
            background: #000;
            color: #fff;
        }

        .items-table th, .items-table td {
            font-size: 11px;
            padding: 3px 4px;
            border: 0;
            border-left: 0;
            border-right: 0;
        }

        .items-table th {
            background: #000;
            color: #fff;
        }

        .items-table {
            border-bottom: 1px solid #000;
        }

        .totals-table td {
            font-size: 12px;
            padding: 2px 4px;
        }

        .totals-table .label {
            text-align: left;
        }

        .totals-table .value {
            text-align: right;
        }

        .totals-table .total-final {
            background: #000;
            color: #fff;
            font-weight: bold;
        }

        .payment-table th, .payment-table td {
            font-size: 11px;
            padding: 2px 4px;
            border: 1px solid #ddd;
            border-left: 0;
            border-right: 0;
        }

        .payment-table th {
            background: #000;
            color: #fff;
        }

        .legal-text {
            font-size: 9px;
            color: #000;
            margin-top: 8px;
            text-align: justify;
        }

        .qr-img {
            width: 60px;
        }

        .firma-header {
            background: #000;
            color: #fff;
            font-size: 11px;
            font-weight: bold;
            padding: 2px 4px;
        }

        .page-break {
            page-break-after: always;
        }

        .page {
            position: relative;
            min-height: 100vh; /* cada "folio" ocupa todo el alto de página */
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

        .footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
        }

    </style>
</head>
<body>
<?php
for ($page_num = 0;
$page_num < $num_pages;
$page_num++):
$current_page_details = isset($paginated_details[$page_num]) ? $paginated_details[$page_num] : [];
$is_last_page = ($page_num == $num_pages - 1);
// Si es la última página y faltan filas para completar la tabla, añade filas vacías

?>
<div class="page">
    <!-- CABECERA -->
    <table class="header-table">
        <tr>
            <td style="width:70px;">
                <img src="../../img/logo_empresa.svg" class="logo" alt="Logo">
            </td>
            <td>
                <div class="company-name"><?php echo $nombre; ?></div>
                <div class="company-details">
                    <?php echo $cifg; ?><br>
                    <?php echo $direcciong; ?><br>
                    <?php echo $cpg . ' ' . $poblaciong . ' - ' . strtoupper($provinciag); ?><br>
                    Teléfonos. <?php echo $telg; ?><br>
                    <?php echo $emailg; ?> - <?php echo $web; ?>
                </div>
            </td>
            <td style="width:70px; text-align:center;">

            </td>
        </tr>
    </table>
    <div class="separator"></div>
    <?php if ($titulo !== ''): ?>
        <h1 class="budget-title"><?php echo htmlspecialchars($titulo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></h1>
    <?php endif; ?>
    <!-- CLIENTE -->
    <table class="client-table">
        <tr>
            <td><b>NOMBRE:</b> <?php echo $filacli['nombre'] . " " . $filacli['apellidos']; ?></td>
            <td><b>POBLACIÓN:</b> <?php echo $filacli['poblacion']; ?></td>
        </tr>
        <tr>
            <td><b>DIRECCIÓN:</b> <?php echo $filacli['direccion']; ?></td>
            <td><b>CP:</b> <?php echo $filacli['cp']; ?></td>
        </tr>
    </table>
    <!-- DATOS PRESUPUESTO -->
    <table class="invoice-table">
        <tr>
            <th>FECHA</th>
            <th>Nº PRESUPUESTO</th>
            <th>CLIENTE</th>
            <th>NIF/CIF</th>
            <th>TELÉFONO</th>
            <th>PÁGINA</th>
        </tr>
        <tr>
            <td><?php echo formatearFechaDmy($presupuesto['fecha']); ?></td>
            <td><?php echo $numero_presupuesto; ?></td>
            <td><?php echo $filacli['codigo_cliente']; ?></td>
            <td><?php echo $filacli['cif']; ?></td>
            <td><?php echo $filacli['telefono'] . (empty($filacli['movil']) ? '' : ' / ' . $filacli['movil']); ?></td>
            <td><?php echo ($page_num + 1) . '/' . $num_pages; ?></td>
        </tr>
    </table>
    <!-- ODONTOGRAMA -->
    <?php if ($page_num == 0): ?>
        <div style="width:100%; min-height:220px; display:flex; flex-direction:column; align-items:center; gap:20px; margin-bottom:16px; margin-top:16px;">
            <div class="fila-odontograma" style="display:flex; flex-direction:row; gap:6px; justify-content:center;">
                <?php for ($i = 18; $i >= 11; $i--):
                    $pieza_guardada = isset($piezas_guardadas[$i]) ? 'border: 3px solid ' . $color_pieza[$i] . ';' : '';
                    ?>
                    <div class="pieza-odontograma"
                         style="width:30px; height:100px; display:flex; flex-direction:column; align-items:center; justify-content:center; <?php echo $pieza_guardada; ?>">
                        <img src="<?php echo $tratamiento_img[$i]; ?>" alt="<?php echo $i; ?>"
                             style="width:30px; height:100%; <?php echo $rotate[$i]; ?>">
                        <div style="font-size:10px; text-align:center;"><?php echo isset($numero_pieza[$i]) ? $numero_pieza[$i] : ''; ?></div>
                    </div>
                <?php endfor; ?>
                <?php for ($i = 21; $i <= 28; $i++):
                    $pieza_guardada = isset($piezas_guardadas[$i]) ? 'border: 3px solid ' . $color_pieza[$i] . ';' : '';
                    ?>
                    <div class="pieza-odontograma"
                         style="width:30px; height:100px; display:flex; flex-direction:column; align-items:center; justify-content:center; <?php echo $pieza_guardada; ?>">
                        <img src="<?php echo $tratamiento_img[$i]; ?>" alt="<?php echo $i; ?>"
                             style="width:30px; height:100%; <?php echo $rotate[$i]; ?>">
                        <div style="font-size:10px; text-align:center;"><?php echo isset($numero_pieza[$i]) ? $numero_pieza[$i] : ''; ?></div>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="fila-odontograma" style="display:flex; flex-direction:row; gap:6px; justify-content:center;">
                <?php for ($i = 48; $i >= 41; $i--):
                    $pieza_guardada = isset($piezas_guardadas[$i]) ? 'border: 3px solid ' . $color_pieza[$i] . ';' : '';
                    ?>
                    <div class="pieza-odontograma"
                         style="width:30px; height:100px; display:flex; flex-direction:column; align-items:center; justify-content:center; <?php echo $pieza_guardada; ?>">
                        <div style="font-size:10px; text-align:center;"><?php echo isset($numero_pieza[$i]) ? $numero_pieza[$i] : ''; ?></div>
                        <img src="<?php echo $tratamiento_img[$i]; ?>" alt="<?php echo $i; ?>"
                             style="width:30px; height:100%;">
                    </div>
                <?php endfor; ?>
                <?php for ($i = 31; $i <= 38; $i++):
                    $pieza_guardada = isset($piezas_guardadas[$i]) ? 'border: 3px solid ' . $color_pieza[$i] . ';' : '';
                    ?>
                    <div class="pieza-odontograma"
                         style="width:30px; height:100px; display:flex; flex-direction:column; align-items:center; justify-content:center; <?php echo $pieza_guardada; ?>">
                        <div style="font-size:10px; text-align:center;"><?php echo isset($numero_pieza[$i]) ? $numero_pieza[$i] : ''; ?></div>
                        <img src="<?php echo $tratamiento_img[$i]; ?>" alt="<?php echo $i; ?>"
                             style="width:30px; height:100%;">
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php echo leyendaOdontograma($tratamiento_pieza); ?>
    <?php endif; ?>
    <!-- ITEMS -->
    <table class="items-table">
        <tr>
            <th style="width:52%;">ARTÍCULO</th>
            <th style="width:12%; text-align:right;">P.UNIDAD</th>
            <th style="width:12%;">CANT</th>
            <th style="width:12%;">DTO%</th>
            <th style="width:12%; text-align:right;">IMPORTE</th>
        </tr>
        <?php
        foreach ($current_page_details as $detalle) {
            $descripcion = $detalle['descripcion'];

            $piezas = $detalle['piezas_impresion'];

            if (count($piezas) === 1) {
                $descripcion .= ' Pieza ' . $piezas[0];
            } elseif (count($piezas) > 1) {
                $ultimaPieza = array_pop($piezas);
                $descripcion .= ' Piezas ' . implode(', ', $piezas) . ' y ' . $ultimaPieza;
            }
            ?>
            <tr>
                <td><?php echo $descripcion; ?></td>
                <td style="text-align:right;"><?php echo number_format($detalle['precio_uni'], 2, ",", "."); ?></td>
                <td style="text-align:center;"><?php echo number_format($detalle['cantidad'], 0); ?></td>
                <td style="text-align:center;"><?php echo number_format($detalle['dto'], 2, ",", "."); ?></td>
                <td style="text-align:right;"><?php echo number_format($detalle['importe'], 2, ",", "."); ?></td>
            </tr>
            <?php
        }
        ?>
    </table>
    <!-- TOTALES Y PAGO -->
    <div class="footer">
        <table class="totals-table">
            <tr>
                <td style="width:50%; vertical-align:top;">
                    <table class="payment-table">
                        <tr>
                            <th colspan="2">DETALLES:</th>
                        </tr>
                        <tr>
                            <td>Doctor:</td>
                            <td><?php echo !empty($presupuesto['nombre_doctor']) ? $presupuesto['nombre_doctor'] : "-"; ?></td>
                        </tr>
                        <tr>
                            <td>Notas:</td>
                            <td>Este presupuesto tiene una validez de 2 meses desde su feecha de emision y siempre bajo
                                prescipcion del
                                doctor.&nbsp;<?php echo !empty($presupuesto['notas']) ? $presupuesto['notas'] : ""; ?></td>
                        </tr>
                        <tr>
                            <td colspan="2" class="firma-header">FIRMA CLIENTE:</td>
                        </tr>
                    </table>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <table style="width:100%;">
                        <tr>
                            <td class="label">SUBTOTAL</td>
                            <td class="value"><?php echo number_format($presupuesto['vmat'], 2, ",", ".") ?> €</td>
                        </tr>
                        <!-- <tr>
                            <td class="label">MANO DE OBRA</td>
                            <td class="value"><?php echo $presupuesto['valorar'] !== 'no' ? number_format($presupuesto['vmano'], 2, ",", ".") : '--'; ?> €</td>
                        </tr>
                        <tr>
                            <td class="label">RECARGOS</td>
                            <td class="value"><?php echo $presupuesto['valorar'] !== 'no' ? number_format($presupuesto['recargos_valor'], 2, ",", ".") : '--'; ?> €</td>
                        </tr> -->
                        <tr>
                            <td class="label">DTO</td>
                            <td class="value"><?php echo number_format($presupuesto['vdto'], 2, ",", ".") ?> €</td>
                        </tr>
                        <tr>
                            <td class="label">BASE IMPONIBLE</td>
                            <td class="value"><?php echo number_format($presupuesto['vbase'], 2, ",", ".") ?> €</td>
                        </tr>
                        <tr>
                            <td class="label total-final">TOTAL</td>
                            <td class="value total-final"><?php echo number_format($presupuesto['total'], 2, ",", ".") ?>
                                €
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <!-- LEGAL -->
        <div class="legal-text">
            <?php echo $texto_legal; ?>
        </div>
    </div>
    <?php if (!$is_last_page): ?>
        <h3>continúa en la página <?php echo $page_num + 2 ?></h3>
        <div class="page-break"></div>
    <?php endif; ?>
    <?php endfor; ?>
</div>
</body>
</html>
<script type="text/javascript">
    window.onload = function () {
        window.print();
    };
</script>
