<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// imprimir  errores
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

include("../../includes/conex.php");
$table = $_REQUEST['tipo'];
$id_factura=$_REQUEST['id_factura'];
$sql="select * from $table where id_factura='$id_factura'";
$res=mysqli_query($conex,$sql);
$filafa=mysqli_fetch_array($res);
$numero_factura=$filafa['numero_factura'];
$codigo_cliente=$filafa['codigo_cliente'];
$fecha=$filafa['fecha'];
$ivafactura=$filafa['iva'];
$forma_pago=$filafa['forma_pago'];
$total=$filafa['total'];
$baseImponible=$filafa['vbase'];
$fecha_acuerdo=$filafa['fecha_acuerdo'];
$fecha_acuerdo2=$filafa['fecha_acuerdo2'];
$oficina_contable=$filafa['codigo_oficina_contable'];
$unidad_tramitadora=$filafa['codigo_unidad_tramitadora'];
$organo_gestor=$filafa['codigo_organo_gestor'];
$nombre_oficina_contable=$filafa['nombre_oficina_contable'];
$nombre_unidad_tramitadora=$filafa['nombre_unidad_tramitadora'];
$nombre_organo_gestor=$filafa['nombre_organo_gestor'];
if ($fecha_acuerdo !== '0000-00-00' && $fecha_acuerdo2 !== '0000-00-00') {
  $texto_legal = '';
} else {
  $texto_legal = $filafa['texto_legal'];
}

if($table=="facturas_rect"){
  $serie='FR';
}else{
  $serie='F';
}
switch ($forma_pago) {
  case 1:
    $forma_pago2 = "01"; // Efectivo (Al contado)
    break;
  case 3:
    $forma_pago2 = "02"; // Recibo domiciliado
    break;
  case 4:
    $forma_pago2 = "03"; // Recibo
    break;
  case 2:
    $forma_pago2 = "04"; // Transferencia
    break;
  case 5:
    $forma_pago2 = "05"; // Letra aceptada
    break;
  case 6:
    $forma_pago2 = "06"; // Crédito documentario
    break;
  case 7:
    $forma_pago2 = "07"; // Adjudicación de contrato
    break;
  case 8:
    $forma_pago2 = "08"; // Letra de cambio
    break;
  case 9:
    $forma_pago2 = "09"; // Pagaré a la orden
    break;
  case 10:
    $forma_pago2 = "10"; // Pagaré no a la orden
    break;
  case 11:
    $forma_pago2 = "11"; // Cheque
    break;
  case 12:
    $forma_pago2 = "12"; // Reposición
    break;
  case 13:
    $forma_pago2 = "13"; // Especiales
    break;
  case 14:
    $forma_pago2 = "14"; // Compensación
    break;
  case 15:
    $forma_pago2 = "15"; // Giro postal
    break;
  case 16:
    $forma_pago2 = "16"; // Cheque conformado
    break;
  case 17:
    $forma_pago2 = "17"; // Cheque bancario
    break;
  case 18:
    $forma_pago2 = "18"; // Pago contra reembolso
    break;
  case 19:
    $forma_pago2 = "19"; // Pago mediante tarjeta
    break;
  default:
    $forma_pago2 = "01"; // Efectivo (Al contado)
    break;
}

//datos empresa
$sqle="select * from generales limit 1";
$rese=mysqli_query($conex,$sqle);
$filase=mysqli_fetch_array($rese);
$cife=$filase['cif'];
$nombree=$filase['nombre_fiscal'];
$dire=$filase['direccion'];
$cpe=$filase['cp'];
$pobe=$filase['poblacion'];
$proe=$filase['provincia'];
//datos cliente
$sqlc="select * from clientes where codigo_cliente='$codigo_cliente'";
$resc=mysqli_query($conex,$sqlc);
$filasc=mysqli_fetch_array($resc);
$nombrec=!empty($filasc['nom_factura']) ? $filasc['nom_factura'] : $filasc['nombre_fiscal'];
$dirc=!empty($filasc['dir_factura']) ? $filasc['dir_factura'] : $filasc['direccion'];
$cpc=!empty($filasc['cp_factura']) ? $filasc['cp_factura'] : $filasc['cp'];
$pobc=!empty($filasc['pob_factura']) ? $filasc['pob_factura'] : $filasc['poblacion'];
$proc=!empty($filasc['prov_factura']) ? $filasc['prov_factura'] : $filasc['provincia'];
$cifc = strtoupper(str_replace([' ', '-'], '', !empty($filasc['cif_factura']) ? $filasc['cif_factura'] : $filasc['cif']));

// Validaciones
$errores = [];

// Verifica que no falten datos críticos
if (empty($cife) || empty($nombree) || empty($dire) || empty($cpe) || empty($pobe) || empty($proe)) {
    $errores[] = "Faltan datos de la empresa.";
}
if (empty($cifc) || empty($nombrec) || empty($dirc) || empty($cpc) || empty($pobc) || empty($proc)) {
    $errores[] = "Faltan datos del cliente.";
}

// Validación de formato de CIF/NIF
if (!preg_match('/^[A-Z0-9]{1}[0-9]{7}[A-Z0-9]{1}$/', $cife)) {
    $errores[] = "El CIF de la empresa no es válido.";
}
if (!preg_match('/^[A-Z0-9]{1}[0-9]{7}[A-Z0-9]{1}$/', $cifc)) {
    $errores[] = "El CIF del cliente no es válido.";
}

// Validación de código postal
if (!preg_match('/^[0-9]{5}$/', $cpe)) {
    $errores[] = "El código postal de la empresa no es válido.";
}
if (!preg_match('/^[0-9]{5}$/', $cpc)) {
    $errores[] = "El código postal del cliente no es válido.";
}

// Mostrar errores si los hay
if (!empty($errores)) {
    echo "<script>alert('" . implode("\\n", $errores) . "'); window.close();</script>";
    exit;
}

//COMPROBAMOS SI CIF O NIF PARA PONER PERSONA FISICA O JURIDICA
if (preg_match('/^[0-9]{8}[A-Z]$/', $cife)) {
    $banderae = FALSE;
    $nombree = $filase['nombre_fiscal'];


}else{
    $banderae = TRUE;

}
if (preg_match('/^[0-9]{8}[A-Z]$/', $cifc)) {
    $banderac = FALSE;
    $nombrec = $filasc['nombre_fiscal'];
}else{
    $banderac = TRUE;

}
require_once '../../Facturae/src/Common/KeyPairReaderTrait.php';
require_once '../../Facturae/src/Common/FacturaeSigner.php';
require_once '../../Facturae/src/Common/XmlTools.php';
require_once '../../Facturae/src/FacturaeTraits/PropertiesTrait.php';
require_once '../../Facturae/src/FacturaeTraits/UtilsTrait.php';
require_once '../../Facturae/src/FacturaeTraits/SignableTrait.php';
require_once '../../Facturae/src/FacturaeTraits/ExportableTrait.php';
require_once '../../Facturae/src/Facturae.php';
require_once '../../Facturae/src/FacturaeCentre.php';
require_once '../../Facturae/src/FacturaeItem.php';
require_once '../../Facturae/src/FacturaeParty.php';
require_once '../../Facturae/src/FacturaePayment.php';

use josemmo\Facturae\CorrectiveDetails;
use josemmo\Facturae\Facturae;
use josemmo\Facturae\FacturaeFile;
use josemmo\Facturae\FacturaeItem;
use josemmo\Facturae\FacturaeParty;
use josemmo\Facturae\FacturaePayment;
use josemmo\Facturae\FacturaeCentre;
use josemmo\Facturae\ReimbursableExpense;


//vemos si vienen los centros
// reemplazamos la construcción por string de $centros por un arreglo real
if ($oficina_contable  != '' || $unidad_tramitadora != '' || $organo_gestor != '') {
    $centrosArray = [
        new FacturaeCentre([
            "role" => FacturaeCentre::ROLE_GESTOR, // Órgano gestor
            "code" => $organo_gestor,
            "name" => $nombre_organo_gestor // Nombre del órgano gestor (opcional)
        ]),
        new FacturaeCentre([
            "role" => FacturaeCentre::ROLE_TRAMITADOR, // Unidad tramitadora
            "code" => $unidad_tramitadora,
            "name" => $nombre_unidad_tramitadora // Nombre de la unidad tramitadora (opcional)
        ]),
        new FacturaeCentre([
            "role" => FacturaeCentre::ROLE_CONTABLE, // Oficina contable
            "code" => $oficina_contable,
            "name" => $nombre_oficina_contable // Nombre de la oficina contable (opcional)
        ])
    ];
} else {
    $centrosArray = []; // sin centros
}
// Creamos la factura
$fac = new Facturae();
// Asignamos el n�mero EMP2017120003 a la factura
// N�tese que Facturae debe recibir el lote y el
// n�mero separados
$fac->setNumber($serie, $numero_factura);
// Asignamos  fecha de la factura
$fac->setIssueDate($fecha);
// Solo establecer el periodo de facturación si la fecha de acuerdo es válida
if ($fecha_acuerdo !== '0000-00-00' && $fecha_acuerdo2 !== '0000-00-00') {
  $fac->setBillingPeriod($fecha_acuerdo, $fecha_acuerdo2);
}
// Incluimos los datos del vendedor y del comprador (ver ejemplo sencillo)
$fac->setSeller(new FacturaeParty([
  "isLegalEntity" => $banderae,       // Importante!
  "taxNumber" => "$cife",
  "name"      => "$nombree",
  "firstSurname"      => "$nombree",
  "secondSurname"      => "",
  "address"   => "$dire",
  "postCode"  => "$cpe",
  "town"      => "$pobe",
  "province"  => "$proe"]));
$fac->setBuyer(new FacturaeParty([
  "isLegalEntity" => $banderac,       // Importante!
  "taxNumber" => "$cifc",
  "name"      => "$nombrec",
  "firstSurname"      => "$nombrec",
  "secondSurname"      => "",
  "address"   => "$dirc",
  "postCode"  => "$cpc",
  "town"      => "$pobc",
  "province"  => "$proc",
  "centres"   => $centrosArray // Añadimos los centros si existen
]));
// lineas detalles
$sqldet="select * from `{$table}_det` where id_factura='$id_factura' and linea != 1";
$resdet=mysqli_query($conex,$sqldet);
while($filasdet=mysqli_fetch_array($resdet)) {
  $desc = $filasdet['descripcion'];
  $precioSinIva = $filasdet['precio_uni'];
  $cant = $filasdet['cantidad'];
  $descuento = $filasdet['dto'];

  $itemData = [
    "name" => $desc,
    "quantity" => $cant,
    "unitPriceWithoutTax" => $precioSinIva,
    "taxes" => [
      Facturae::TAX_IVA  => $ivafactura
    ]
  ];
  if ($descuento != 0) {
    $itemData["discounts"] = [
      [
        "reason" => "Descuento del " . $descuento . "%",
        "rate" => $descuento
      ]
    ];
  }
  $fac->addItem(new FacturaeItem($itemData));
}
$sqlGenerales = "SELECT contrasenha_certificado, iban FROM generales WHERE id_general = 1";
$resultGenerales = mysqli_query($conex, $sqlGenerales);
$rowGenerales = mysqli_fetch_assoc($resultGenerales);
$contrasenha_certificado = $rowGenerales['contrasenha_certificado'];
$iban_empresa = strtoupper(str_replace(' ', '', $rowGenerales['iban']));
$codigo_banco = substr($iban_empresa, 4, 4);
$codigo_oficina = substr($iban_empresa, 8, 4);
if($iban_empresa){
  //añadimos el metodo de pago
  $fac->addPayment(new FacturaePayment([
    "method"    => $forma_pago2, //metodo de pago
    "amount"    => $total,       //cantidad
    "dueDate"   => "$fecha",     //fecha vencimiento
    "iban"      => "$iban_empresa", //IBAN
    "bankCode"  => "$codigo_banco",
    "branchCode"=> "$codigo_oficina",
    "address"   => "-",
    "postCode"  => "06009",
    "town"      => "BADAJOZ",
    "province"  => "BADAJOZ",
    "countryCode"=> "ESP"
  ]));
}
$fac->addLegalLiteral($texto_legal);
//PONEMOS LA URL DEL CERTIFICADO Y LA CONTRASEÑA
//08845379Q_CARLOS_SANCHEZ__R__B06511877_.p12
//obtenemos de la base de datos de la tabla generales el campo contraseña_certificado

    $fac->sign("../../certificado/certificado_digital.p12", null, $contrasenha_certificado);

  //FIRMAMOS LA FACTURA CON UN TIME STAMP PARA GARANTIZAR LA INTEGRIDAD
// $fac->setTimestampServer("http://tss.accv.es:8318/tsa");//no reconoce firma el facturae
// ... y exportarlo a un archivo. La barra del número no puede formar parte
// del nombre físico del archivo.
$numero_factura_archivo = preg_replace('/[^A-Za-z0-9._-]+/', '-', $numero_factura);
$file=$table."_".$numero_factura_archivo.".xml";
$fac->export("facturasxml/".$file);
header('Content-type: application/xml');
header('Content-Disposition: attachment; filename="' . $file . '"');

  ob_clean();
  flush();
readfile("facturasxml/".$file);
?>
