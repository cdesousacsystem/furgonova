<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
if(!isset( $_REQUEST['bloquear_compras'])){
    $_REQUEST['bloquear_compras'] = "o";
}
$idProveedor = $_REQUEST['id_proveedor'];
$nombreComercial = $_REQUEST['nombre_comercial'];
$nombreFiscal = $_REQUEST['nombre_fiscal'];
$cif = $_REQUEST['cif'];
$formaPago = $_REQUEST['forma_pago'];
$cc = $_REQUEST['cc'];
$fecha = $_REQUEST['fecha'];
$cp = $_REQUEST['cp'];
$direccion = $_REQUEST['direccion'];
$poblacion = $_REQUEST['poblacion'];
$provincia = $_REQUEST['provincia'];
$telefono = $_REQUEST['telefono'];
$fax = $_REQUEST['fax'];
$bloquearCompras = $_REQUEST['bloquear_compras'];
$activo = $_REQUEST['activo'];
$banco = $_REQUEST['banco'];
$descuento = $_REQUEST['dto_articulo'];
$avisos = $_REQUEST['avisos'];
$obs = $_REQUEST['obs'];

$contactos = json_decode($_REQUEST['contactos']);

$sqlBuscarCif = "SELECT * FROM proveedores WHERE cif = '$cif' and id != '$idProveedor'";
$resultadoBuscarCif = $conexion->query($sqlBuscarCif);

if ($resultadoBuscarCif->num_rows > 0) {
    echo json_encode(['success' => false, 'mensaje' => "Ya hay un proveedor registrado con este cif"]);
} else {
    $sqlActualizar = "
        UPDATE proveedores SET
            nombre_comercial = '$nombreComercial',
            nombre_fiscal = '$nombreFiscal',
            cif = '$cif',
            direccion = '$direccion',
            cp = '$cp',
            poblacion = '$poblacion',
            provincia = '$provincia',
            telefono = '$telefono',
            email_deleg = '$fax',
            bloquear_compras = '$bloquearCompras',
            forma_pago = '$formaPago',
            cc = '$cc',
            banco = '$banco',
            dto_articulo = '$descuento',
            avisos = '$avisos',
            obs = '$obs',
            fecha = '$fecha',
            activo = '$activo'
        WHERE id = '$idProveedor'";


    $resultActualizar = $conexion->query($sqlActualizar);

    if (sizeof($contactos) > 0) {
        foreach ($contactos as $contacto) {
            if (!(isset($contacto->id) && !empty($contacto->id))) {
                // El contacto no tiene ID, inserta un nuevo registro
                $nombre = $contacto->nombre;
                $telefonoContacto = $contacto->telefono;
                $email = $contacto->email;

                $sqlInsertarContacto = "INSERT INTO contactos_prov (codigo_proveedor, nombre_contacto, telefono_contacto, correo_contacto) VALUES ('$idProveedor', '$nombre', '$telefonoContacto', '$email')";
                $resultInsertarContacto = $conexion->query($sqlInsertarContacto);
            }
        }
    }

    if ($resultActualizar) {
        echo json_encode(array('success' => true, 'id_proveedor' => $idProveedor));
    }
}


?>