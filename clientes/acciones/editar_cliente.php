<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}

$idCliente = $_REQUEST["id_cliente"] ?? 0;
$nombre = $_REQUEST['nombre'] ?? '';
$apellidos = $_REQUEST['apellidos'] ?? '';
$cif = $_REQUEST['nif'] ?? '';
$tipoCliente = $_REQUEST['tipo_cliente'] ?? '';
$cp = $_REQUEST['cp'] ?? '';
$direccion = $_REQUEST['direccion'] ?? '';
$poblacion = $_REQUEST['poblacion'] ?? '';
$provincia = $_REQUEST['provincia'] ?? '';
$telefono = $_REQUEST['telefono'] ?? '';
$movil = $_REQUEST['movil'] ?? '';
$email = $_REQUEST['email'] ?? '';
$fecha = $_REQUEST['fecha_alta'] ?? '';
$fax = $_REQUEST['fax'] ?? '';
$formaPago = $_REQUEST['forma_pago'] ?? '';
$banco = $_REQUEST['banco1'] ?? '' . $_REQUEST['banco2'] ?? '' . $_REQUEST['banco3'] ?? '' . $_REQUEST['banco4'] ?? '';
$nomBanco = $_REQUEST['nom_banco'] ?? '';
$exentoIva = $_REQUEST['exento_iva'] ?? '';
$bloquearVentas = $_REQUEST['bloquear_ventas'] ?? '';
$recargo = $_REQUEST['recargo'] ?? '';
$activo = $_REQUEST['activo'] ?? '';
$iva = $_REQUEST['iva'] ?? '';
$tipo = $_REQUEST['tipo'] ?? '';
$credito = $_REQUEST['credito'] ?? '';
$avisos = $_REQUEST['avisos'] ?? '';
$obs = $_REQUEST['obs'] ?? '';
$nomFactura = $_REQUEST['nom_factura'] ?? '';
$cifFact = $_REQUEST['cif_factura'] ?? '';
$telFact = $_REQUEST['tel_factura'] ?? '';
$cpFact = $_REQUEST['cp_factura'] ?? '';
$direccionFact = $_REQUEST['direccion_factura'] ?? '';
$poblacionFact = $_REQUEST['poblacion_factura'] ?? '';
$provinciaFact = $_REQUEST['provincia_factura'] ?? '';
$caducidad = $_REQUEST['caducidad'] ?? '';
$preferencia_contacto = $_REQUEST['preferencia_contacto'] ?? '';
$fuente_captacion = $_REQUEST['fuente_captacion'] ?? '';
$fecha_nacimiento = isset($_REQUEST['fecha_nacimiento']) ? formatearFechaYmd($_REQUEST['fecha_nacimiento']) : '';
$edad = isset($_REQUEST['edad']) ? $_REQUEST['edad'] : '';


$sqlBuscarCif = "SELECT * FROM clientes WHERE cif != '' AND cif = '$cif' and codigo_cliente != '$idCliente'";
$resultadoBuscarCif = $conex->query($sqlBuscarCif);

if ($resultadoBuscarCif->num_rows > 0) {
    echo json_encode(['success' => false, 'mensaje' => "Ya hay un cliente registrado con este cif"]);
} else {
    $sql = "UPDATE clientes SET
                      nombre = '$nombre',
                      apellidos = '$apellidos',
                      cif = '$cif',
                      direccion = '$direccion',
                      cp = '$cp',
                      poblacion = '$poblacion',
                      provincia = '$provincia',
                      telefono = '$telefono',
                      movil = '$movil',
                      fax = '$fax',
                      email = '$email',
                      exento_iva = '$exentoIva',
                      bloquear_ventas = '$bloquearVentas',
                      forma_pago = '$formaPago',
                      cc = '$banco',
                      banco = '$nomBanco',
                      avisos = '$avisos',
                      obs = '$obs',
                      fecha = '$fecha',
                      recargo = '$recargo',
                      activo = '$activo',
                      nom_factura = '$nomFactura',
                      cif_factura = '$cifFact',
                      tel_factura = '$telFact',
                      dir_factura = '$direccionFact',
                      cp_factura = '$cpFact',
                      prov_factura = '$provinciaFact',
                      pob_factura = '$poblacionFact',
                      tipo = '$tipo',
                      iva = '$iva',
                      tipo_cliente = '$tipoCliente',
                      preferencia_contacto = '$preferencia_contacto',
                      fuente_captacion = '$fuente_captacion',
                      fecha_nacimiento = '$fecha_nacimiento',
                      edad = '$edad'
                  WHERE codigo_cliente = '$idCliente'";
    $result = $conex->query($sql);

    $conex->close();
    if (!$result) {
        echo json_encode(['success' => false, 'mensaje' => "Error al actualizar el cliente: " . $conex->error]);
    }else{
        echo json_encode(['success' => true]);
    }
}
?>