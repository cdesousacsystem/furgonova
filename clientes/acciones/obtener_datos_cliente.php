<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . "/../../includes/conex.php";

if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

// Obtener el ID del cliente mediante POST
$id = $_POST['idCliente'];

// Consulta para obtener la familia por ID
$sql = "SELECT * FROM clientes WHERE codigo_cliente = ?";
$stmt = $conex->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

$cliente = array();
//metemos todos los datos de la tabla en un array
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $cliente = array(
        "codigo_cliente" => $row["codigo_cliente"] ?? "",
        "nombre" => $row["nombre"] ?? "",
        "apellidos" => $row["apellidos"] ?? "",
        "nombre_fiscal" => ($row["nombre"] ?? "") . ' ' . ($row["apellidos"] ?? ""),
        "cif" => $row["cif"] ?? "",
        "direccion" => $row["direccion"] ?? "",
        "cp" => $row["cp"] ?? "",
        "poblacion" => $row["poblacion"] ?? "",
        "provincia" => $row["provincia"] ?? "",
        "zona" => $row["zona"] ?? "",
        "telefono" => $row["telefono"] ?? "",
        "movil" => $row["movil"] ?? "",
        "fax" => $row["fax"] ?? "",
        "email" => $row["email"] ?? "",
        "exento_iva" => $row["exento_iva"] ?? "",
        "iva_inc_factura" => $row["iva_inc_factura"] ?? "",
        "bloquear_ventas" => $row["bloquear_ventas"] ?? "",
        "forma_pago" => $row["forma_pago"] ?? "",
        "cc" => $row["cc"] ?? "",
        "banco" => $row["banco"] ?? "",
        "avisos" => $row["avisos"] ?? "",
        "obs" => $row["obs"] ?? "",
        "fecha" => $row["fecha"] ?? "",
        "recargo" => $row["recargo"] ?? "",
        "activo" => $row["activo"] ?? "",
        "nom_factura" => $row["nom_factura"] ?? "",
        "cif_factura" => $row["cif_factura"] ?? "",
        "tel_factura" => $row["tel_factura"] ?? "",
        "dir_factura" => $row["dir_factura"] ?? "",
        "cp_factura" => $row["cp_factura"] ?? "",
        "prov_factura" => $row["prov_factura"] ?? "",
        "pob_factura" => $row["pob_factura"] ?? "",
        "tipo_dato_correo" => $row["tipo_dato_correo"] ?? "",
        "dir_correo" => $row["dir_correo"] ?? "",
        "cp_correo" => $row["cp_correo"] ?? "",
        "pob_correo" => $row["pob_correo"] ?? "",
        "prov_correo" => $row["prov_correo"] ?? "",
        "nom_correo" => $row["nom_correo"] ?? "",
        "tel_correo" => $row["tel_correo"] ?? "",
        "administrador" => $row["administrador"] ?? "",
        "tipo" => $row["tipo"] ?? "",
        "telefono_admin" => $row["telefono_admin"] ?? "",
        "nom_banco" => $row["nom_banco"] ?? "",
        "iva" => $row["iva"] ?? "",
        "tipo_cliente" => $row["tipo_cliente"] ?? "",
        "caducidad" => $row["caducidad"] ?? "",
        "credito" => $row["credito"] ?? ""
    );
    //valor del iva
    if (!empty($cliente["iva"])) {
        $sql_iva = "SELECT valor FROM tipos_iva WHERE id_iva = $cliente[iva]";
        $result_iva = $conex->query($sql_iva);
        if ($result_iva->num_rows > 0) {
            $row_iva = $result_iva->fetch_assoc();
            $cliente["valor_iva"] = rtrim(rtrim($row_iva["valor"], '0'), '.');
        } else {
            $cliente["valor_iva"] = "";
        }
    } else {
        $cliente["valor_iva"] = "";
    }
    //obtener nombre de la forma pago

    if ($cliente['forma_pago'] != "") {
        $sql_forma_pago = "SELECT nombre FROM formas_pago WHERE forma_pago = " . $cliente['forma_pago'];
        $result_forma_pago = $conex->query($sql_forma_pago);
        $row_forma_pago = $result_forma_pago->fetch_assoc();
        $cliente["nombre_forma_pago"] = $row_forma_pago["nombre"];
    }
} else {
    $cliente = array("error" => "No se ha encontrado el cliente");
}
$stmt->close();
$conex->close();

// Devolver los datos en formato JSON
echo json_encode($cliente);
?>