<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// control de errores
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require('../../includes/conex.php');
require('../../includes/funciones.php');


$id_cobro = $_REQUEST['id_cobro'];

$sql3 = "select * from cobros where id_cobro= $id_cobro";
$result3 = mysqli_query($conex, $sql3);
$fila3 = mysqli_fetch_array($result3);
$numero_cobro = $fila3['numero_cobro'];
$id_vendedor = $fila3['id_vendedor'];
$fecha = formatearFechaDMY($fila3['fecha']);
$valor_cobrado = $fila3['valor_cobrado'];
$viva = $fila3['viva'];
$iva = $fila3['iva'];


$sqlu = "select * from usuarios where id_usuario='" . $id_vendedor . "' limit 1";
$resu = mysqli_query($conex, $sqlu);
$filau = mysqli_fetch_array($resu);
$vendedor = isset($filau['nombre']) ? $filau['nombre'] : '';

$sqlcli = "select * from clientes where codigo_cliente= '" . $fila3['codigo_cliente'] . "' limit 1";
$rescli = mysqli_query($conex, $sqlcli);
$filacli = mysqli_fetch_array($rescli);
$sirec = $filacli['recargo'];


//si existe ponemos sirec a si
$sqle = "select * from generales order by id_general desc limit 1";
$rese = mysqli_query($conex, $sqle);
$filae = mysqli_fetch_array($rese);
?>
<html>

<head>
    <link rel="stylesheet" href="css/estilos.css" type="text/css" media="print">


    <script>
        function imprimir() {
            document.title = "";
            jsPrintSetup.setPrinter('TICKET');
            // set top margins in millimeters
            jsPrintSetup.setOption('marginTop', 5);
            jsPrintSetup.setOption('marginBottom', 5);
            jsPrintSetup.setOption('marginLeft', 5);
            jsPrintSetup.setOption('marginRight', 5);
            // set page header
            jsPrintSetup.setOption('headerStrLeft', '');
            jsPrintSetup.setOption('headerStrCenter', '');
            jsPrintSetup.setOption('headerStrRight', '');
            // set empty page footer
            jsPrintSetup.setOption('footerStrLeft', '');
            jsPrintSetup.setOption('footerStrCenter', '');
            jsPrintSetup.setOption('footerStrRight', '');
            jsPrintSetup.clearSilentPrint();
            jsPrintSetup.setOption('printSilent', 1);
            jsPrintSetup.print();
            //window.print();
            self.setTimeout('window.close();', 1000);
        }

        self.setTimeout('window.print();', 2000);
        hora1 = new Date();
        hora = hora1.getHours() + ":" + hora1.getMinutes() + ":" + hora1.getSeconds();
    </script>

</head>

<body id="imp" class="imp">

<?php


// $imprimir = $_REQUEST['imprimir'];


//$horatt="<script> document.write(hora);</script>";
//$importe=$_GET['imp'];
$fecha1 = date('Y-m-d');
//$fecha=date('d/m/Y');
$hora = date('H:i:s');


echo "<table align='center' width='350px' border=0 id=\"imp\" *style=\"font-size:11px;font-weight:bold;\">";

echo "
  <tr>
   <td colspan=3 align='center'>
           <div style='position:relative;text-align:center;width:100%;'>
             <div style='position:absolute;text-align:center;margin-left:110px;'>
             <img src='../../img/logo_empresa.svg' width='125px'>
             </div>
           </div>
           <br>
   </td>
  </tr>

  <tr><td colspan=3>&nbsp;<br><br><br><br><br><br><br></td></tr>
  <tr><td colspan='3' align='center'><b>Fecha: " . $fecha . " </td></tr>
  <tr><td colspan=3>";
echo "</td></tr>
  <tr><td colspan=3 align='center'>---------------------------------------------</td></tr>";


echo "
  	<tr><td colspan='3' align='center'><b>Cobro nº: " . $numero_cobro . "</b></td></tr>
  	<tr><td colspan=3>&nbsp;</td></tr>
  	<tr>
  		<td align='left'><b>CANT</td>
  		<td align='left' width='150'><b>DESCRIP</td>
  		<td align='right'><b>IMPORTE</td>
  	</tr>";


//seleccionaos el importe total del ticket
$sql11 = "select sum(importe)as imp from cobros_det where id_cobro='" . $id_cobro . "' and linea!=1 ";
$sql11qry = mysqli_query($conex, $sql11);
$reg11 = mysqli_fetch_array($sql11qry);
$importe = 0;
$sql2 = "select * from cobros_det where id_cobro='" . $id_cobro . "'  and linea!=1 ";
//no se imprimen los detalles del ticket que est�n anulados
$sql2qry = mysqli_query($conex, $sql2);
$totimp = 0;
$totcob = 0;
while ($reg = mysqli_fetch_array($sql2qry)) {

    $descrip = substr("" . $reg['descripcion'] . "", 0, 100) . ".";
    $descrip = strtolower($descrip);
    $descripart = "";

    $cantidad = $reg['cantidad'];
    $importe = $reg['importe'];
    //if($reg['cantidad']==$reg['cantidad_cobrado']){$signal="-";  $totcob+=$importe;}else{$signal="";}

    echo "
  		<tr>
  			<td align='left'><b> " . $cantidad . " </td>
  			<td align='left'><b> " . $descripart . $descrip . "</td>
  			<td align='right'><b> " . number_format($importe, 2, ',', '.') . "</td>
  		</tr>";

    $totimp += $reg['importe'];   //importe total

} //end while

$tdto = $totimp * $fila3['dto'] / 100;
$totimp = $totimp - $tdto;
$iva3 = $totimp * ($fila3['iva'] / 100);


if ($iva3 != 0) $tt = "Base";
else $tt = "Total";

///desglose tipos iva
$tipoiva = "";
$tvaliva = 0;
$sql33 = "select *,sum((iva/100)*importe)as valiva,sum(tipos_iva.recargo/100*importe)as vrec  from cobros_det, tipos_iva where id_cobro='$id_cobro' and cobros_det.iva=tipos_iva.valor and linea!=1 group by valor ";
$result33 = mysqli_query($conex, $sql33);
//inicializamos variables tiposiva y trec
$tiposiva = '';
$trec = 0;
while ($filas33 = mysqli_fetch_array($result33)) {
    $valor1 = number_format($filas33['valiva'], 2, ',', '.');
    $tiposiva .= "IVA " . $filas33['descripcion'] . " = " . $valor1 . "<br>";
    $tvaliva += $filas33['valiva'];
    $trec += $filas33['vrec'];
}
if ($sirec != 'si') $trec = 0;
//fin desglose tipos iva
$iva3 = $tvaliva;
$totg = $totimp + $iva3 + $trec;
echo "
   <tr><td colspan=2 align='right'>&nbsp;</td><td  align='right'><b>-----------</td></tr>
   <tr> <td colspan=2 align='right'><b> Base </td><td align='right'><b>" . number_format($totimp, 2, ',', '.') . " €</td> </tr>
   <tr> <td colspan=2 align='right'><b> IVA " . $iva . "% </td><td align='right'><b>" . number_format($viva, 2, ',', '.') . " €</td> </tr> 
      <tr> <td colspan=2 align='right'><b> Total </td><td align='right'><b>" . number_format($totimp + $viva, 2, ',', '.') . " €</td> </tr>

   <tr> <td colspan=2 align='right'><b> Recibido </td><td align='right'><b>" . number_format($valor_cobrado, 2, ',', '.') . " €</td> </tr>
   <tr> <td colspan=2 align='right'><b> Cambio </td><td align='right'><b>" . number_format($valor_cobrado - ($totimp + $viva), 2, ',', '.') . " €</td> </tr>

   ";


//area encuesta
/*
echo "
<tr>
<td colspan='3' align='center'>
<hr>
<font size='2'>Danos tu opini&oacute;n de tu experiencia en APPSANROQUE</font><br>
<img src='../img/emoticones.png' style='width:180px;'><br>
<font size='2'>Escanea el codigo QR</font><br>
<img src='../img/qr_encuesta.png' style='width:100px;'><br>
<font size='2'>o en http://www.informaticoparatodo.es/index.php/encuestas/ </font><br>
<hr>
</td>
</tr>
";
*/

///fin encuesta

echo "
<tr><td colspan=3>&nbsp;</td></tr>
<tr><td colspan=3 align='center'><b>GRACIAS POR SU VISITA.</td></tr>
<tr><td colspan=3 align='center'><font size='2'><B></td></tr>
<!--<tr><td colspan=3>&nbsp;</td></tr> -->
<tr><td colspan=3>&nbsp;</td></tr>

<tr><td colspan=3>Te Atendio: <b><i>" . $vendedor . "</i></b></td></tr>
</table>";
// Si existe en la carpeta imgQR el código QR de la factura, cuyo nombre es $id_verifactu.png, lo mostramos centrado debajo de los detalles
echo "<tr><td colspan='3' align='center' style='text-align:center;'>";
echo "</td></tr>";


?>
</body>
<!-- <script>
    document.addEventListener("DOMContentLoaded", function() {
        imprimir();
    }); -->
</script>
</html>
<!--1B70003CF0-->