<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

// Recogemos el valor enviado por POST (numero) y GET (nuevo)
$numero = isset($_REQUEST["query"]) ? $_REQUEST["query"] : "";
$nuevo = isset($_GET["nuevo"]) ? $_GET["nuevo"] : false;
$html_content = "";

$sql = "SELECT *, clientes.nombre, clientes.apellidos FROM facturas INNER JOIN clientes 
    ON facturas.codigo_cliente = clientes.codigo_cliente WHERE numero_factura LIKE '$numero%' AND recibo != 's' AND (facturas.forma_pago = '2' OR facturas.forma_pago = '3')";
$resultado = $conexion->query($sql);

if ($resultado && $resultado->num_rows > 0) {
    $html_content .= "<div style='position:relative; height:100px; overflow:auto; font-size:8pt; font-weight:normal; background-color:#ffffff; top:0; Z-index:10000;'><ul>\n";

    while ($row = $resultado->fetch_assoc()) {
        // Escapar correctamente los valores que van dentro del HTML
        $numero_factura = (string) $row["numero_factura"];
        $codigo_cliente = (int)$row["codigo_cliente"];
        $total_factura = (float) $row["total"];
        $nombre_cliente = htmlspecialchars(
            $row["nombre"] . ' ' . $row["apellidos"],
            ENT_QUOTES,
            'UTF-8'
        );
        $numeroFacturaHtml = htmlspecialchars($numero_factura, ENT_QUOTES, 'UTF-8');
        $nuevoJs = filter_var($nuevo, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
        $accionAutorrellenar = htmlspecialchars(
            'autorellenarCamposCliente('
                . $codigo_cliente . ','
                . $nuevoJs . ','
                . json_encode($numero_factura) . ','
                . json_encode($total_factura)
                . ',true)',
            ENT_QUOTES,
            'UTF-8'
        );

        $html_content .= "
            <table style='font-size:7pt;' border='1' width='250'>
                <tr>
                    <td class='suggestion-item' 
                        onclick=\"{$accionAutorrellenar}\">
                        {$numeroFacturaHtml} - {$nombre_cliente}
                    </td>
                </tr>
            </table>
        ";
    }

    $html_content .= "</ul></div>";
}

$conexion->close();

echo $html_content;
?>
