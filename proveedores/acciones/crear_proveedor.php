<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

if(!isset($_REQUEST['bloquear_compras'])) {
    $_REQUEST['bloquear_compras'] = 'o';
}

$nombreComercial = $_REQUEST['nombre_comercial'];
$nombreFiscal = $_REQUEST['nombre_fiscal'];
$cif = $_REQUEST['cif'];
$formaPago = $_REQUEST['forma_pago'];
$cc = $_REQUEST['cc'];
$fecha = formatearFechaYmd($_REQUEST['fecha']);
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
if ($contactos == null) {
    $contactos = [];
}

$sqlBuscarCif = "SELECT * FROM proveedores WHERE cif = '$cif'";
$resultadoBuscarCif = $conexion->query($sqlBuscarCif);

if ($resultadoBuscarCif->num_rows > 0) {
    echo json_encode(['success' => false, 'mensaje' => "Ya hay un proveedor registrado con este cif"]);
} else {
    $sqlInsertar = "INSERT INTO proveedores
                        (
                         nombre_comercial,
                         nombre_fiscal,
                         cif,
                         direccion,
                         cp,
                         poblacion,
                         provincia,
                         telefono,
                         email_deleg,
                         bloquear_compras,
                         forma_pago,
                         cc,
                         banco,
                         dto_articulo,
                         avisos, 
                         obs,
                         fecha,
                         activo
                        )
                        VALUES 
                        (
                         '$nombreComercial',
                         '$nombreFiscal',
                         '$cif',
                         '$direccion',
                         '$cp',
                         '$poblacion',
                         '$provincia',
                         '$telefono',
                         '$fax',
                         '$bloquearCompras',
                         '$formaPago',
                         '$cc',
                         '$banco',
                         '$descuento',
                         '$avisos',
                         '$obs',
                         '$fecha',
                         '$activo'
                        )";

    $resultInsertar = $conexion->query($sqlInsertar);

    if ($resultInsertar) {
        // Obtener el ID del último registro insertado
        $ultimoId = strval(mysqli_insert_id($conexion));
    }

    $sqlCodigo = $conexion->query("UPDATE proveedores SET codigo_proveedor = '$ultimoId' WHERE id = '$ultimoId'");

    if (sizeof($contactos) > 0) {
        foreach ($contactos as $contacto) {
            $nombre = $contacto->nombre;
            $telefonoContacto = $contacto->telefono;
            $email = $contacto->email;

            $sqlInsertarContacto = "INSERT INTO contactos_prov (codigo_proveedor, nombre_contacto, telefono_contacto, correo_contacto) VALUES ('$ultimoId', '$nombre', '$telefonoContacto', '$email')";
            $resultInsertarContacto = $conexion->query($sqlInsertarContacto);
        }
    }

    $conexion->close();

    echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
}

?>