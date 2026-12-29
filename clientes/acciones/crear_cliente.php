<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";
require_once __DIR__ . "/../../includes/funciones.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}


$nombre = isset($_REQUEST['nombre']) ? $_REQUEST['nombre'] : '';
$apellidos = isset($_REQUEST['apellidos']) ? $_REQUEST['apellidos'] : '';
$cif = isset($_REQUEST['nif']) ? $_REQUEST['nif'] : '';
$tipoCliente = isset($_REQUEST['tipo_cliente']) ? $_REQUEST['tipo_cliente'] : '';
$cp = isset($_REQUEST['cp']) ? $_REQUEST['cp'] : '';
$direccion = isset($_REQUEST['direccion']) ? $_REQUEST['direccion'] : '';
$poblacion = isset($_REQUEST['poblacion']) ? $_REQUEST['poblacion'] : '';
$provincia = isset($_REQUEST['provincia']) ? $_REQUEST['provincia'] : '';
$telefono = isset($_REQUEST['telefono']) ? $_REQUEST['telefono'] : '';
$movil = isset($_REQUEST['movil']) ? $_REQUEST['movil'] : '';
$email = isset($_REQUEST['email']) ? $_REQUEST['email'] : '';
$fecha = isset($_REQUEST['fecha_alta']) ? formatearFechaYmd($_REQUEST['fecha_alta']) : '';
$fax = isset($_REQUEST['fax']) ? $_REQUEST['fax'] : '';
$formaPago = isset($_REQUEST['forma_pago']) ? $_REQUEST['forma_pago'] : '';
$banco = isset($_REQUEST['banco1']) && isset($_REQUEST['banco2']) && isset($_REQUEST['banco3']) && isset($_REQUEST['banco4']) ? $_REQUEST['banco1'] . $_REQUEST['banco2'] . $_REQUEST['banco3'] . $_REQUEST['banco4'] : '';
$nomBanco = isset($_REQUEST['nom_banco']) ? $_REQUEST['nom_banco'] : '';
$exentoIva = isset($_REQUEST['exento_iva']) ? $_REQUEST['exento_iva'] : '';
$bloquearVentas = isset($_REQUEST['bloquear_ventas']) ? $_REQUEST['bloquear_ventas'] : '';
$recargo = isset($_REQUEST['recargo']) ? $_REQUEST['recargo'] : '';
$activo = isset($_REQUEST['activo']) ? $_REQUEST['activo'] : '';
$iva = isset($_REQUEST['iva']) ? $_REQUEST['iva'] : '';
$tipo = isset($_REQUEST['tipo']) ? $_REQUEST['tipo'] : '';
$credito = isset($_REQUEST['credito']) ? $_REQUEST['credito'] : '';
$avisos = isset($_REQUEST['avisos']) ? $_REQUEST['avisos'] : '';
$obs = isset($_REQUEST['obs']) ? $_REQUEST['obs'] : '';
$preferencia_contacto = isset($_REQUEST['preferencia_contacto']) ? $_REQUEST['preferencia_contacto'] : '';
$fuente_captacion = isset($_REQUEST['fuente_captacion']) ? $_REQUEST['fuente_captacion'] : '';
$fecha_nacimiento = isset($_REQUEST['fecha_nacimiento']) ? formatearFechaYmd($_REQUEST['fecha_nacimiento']) : '';
$edad = isset($_REQUEST['edad']) ? $_REQUEST['edad'] : '';

$sqlBuscarCif = "SELECT * FROM clientes WHERE cif != '' AND cif = '$cif'";
$resultadoBuscarCif = $conex->query($sqlBuscarCif);

if ($resultadoBuscarCif->num_rows > 0) {
    echo json_encode(['success' => false, 'mensaje' => "Ya hay un cliente registrado con este cif"]);
} else {
    $sql = "INSERT INTO clientes (
                      nombre,
                      apellidos,
                      cif,
                      direccion,
                      cp,
                      poblacion,
                      provincia,
                      telefono,
                      movil,
                      fax,
                      email,
                      exento_iva,
                      bloquear_ventas,
                      forma_pago,
                      cc,
                      banco,
                      avisos,
                      obs,
                      fecha,
                      recargo,
                      activo,
                      tipo,
                      iva,
                      tipo_cliente,
                      preferencia_contacto,
                      fuente_captacion,
                      fecha_nacimiento,
                      edad
                      )
                  VALUES (
                      '$nombre',
                      '$apellidos',
                      '$cif',
                      '$direccion',
                      '$cp',
                      '$poblacion',
                      '$provincia',
                      '$telefono',
                      '$movil',
                      '$fax',
                      '$email',
                      '$exentoIva',
                      '$bloquearVentas',
                      '$formaPago',
                      '$banco',
                      '$nomBanco',
                      '$avisos',
                      '$obs',
                      '$fecha',
                      '$recargo',
                      '$activo',
                      '$tipo',
                      '$iva',
                      '$tipoCliente',
                      '$preferencia_contacto',
                      '$fuente_captacion',
                      '$fecha_nacimiento',
                      '$edad'
                  )";

    $resultado = $conex->query($sql);

    if ($resultado) {
        // Obtener el ID del último registro insertado
        $ultimoId = strval(mysqli_insert_id($conex));
    } else {
        $ultimoId = 0;
    }

    $conex->close();

    if ($resultado) {
        echo json_encode(['success' => true, 'ultimoId' => $ultimoId]);
    } else {
        echo json_encode(['success' => false, 'mensaje' => "Error al crear el cliente"]);
    }
}
?>