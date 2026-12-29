<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
require_once "../../includes/funciones.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Error de conexión']));
}
mysqli_set_charset($conexion, "utf8");

$response = [
    'success' => true,
    'insertados' => 0,
    'actualizados' => 0,
    'errores' => 0,
    'detalle_errores' => []
];

if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != 0) {
    echo json_encode(['success' => false, 'message' => 'Error al subir el archivo']);
    exit;
}

$archivo = $_FILES['archivo']['tmp_name'];

if (($handle = fopen($archivo, "r")) === false) {
    echo json_encode(['success' => false, 'message' => 'No se pudo leer el archivo']);
    exit;
}

fgetcsv($handle, 0, ';');

function normalizarDecimalFacturaProveedor($valor): float
{
    $valor = trim((string)$valor);
    if ($valor === '') {
        return 0.0;
    }

    return (float)str_replace(',', '.', $valor);
}

function normalizarFechaFacturaProveedor($valor, $esHora = false): string
{
    $valor = trim((string)$valor);
    if ($valor === '') {
        return $esHora ? date('Y-m-d H:i:s') : date('Y-m-d');
    }

    $formatos = $esHora
        ? ['Y-m-d H:i:s', 'Y-m-d\TH:i', 'd/m/Y H:i', 'd/m/Y H:i:s']
        : ['Y-m-d', 'd/m/Y'];

    foreach ($formatos as $formato) {
        $fecha = DateTime::createFromFormat($formato, $valor);
        if ($fecha instanceof DateTime) {
            return $fecha->format($esHora ? 'Y-m-d H:i:s' : 'Y-m-d');
        }
    }

    $timestamp = strtotime($valor);
    if ($timestamp !== false) {
        return date($esHora ? 'Y-m-d H:i:s' : 'Y-m-d', $timestamp);
    }

    return $esHora ? date('Y-m-d H:i:s') : date('Y-m-d');
}

while (($data = fgetcsv($handle, 0, ';')) !== false) {
    try {
        $data = array_map('limpiarTexto', $data);

        list(
            $id,
            $fecha,
            $gasto_inversion,
            $numero_documento,
            $nif_cif,
            $proveedor,
            $concepto,
            $fijo_variable,
            $base_imponible,
            $iva_porcentaje,
            $iva_valor,
            $ret_irpf_porcentaje,
            $ret_irpf_valor,
            $total_factura_csv,
            $total_irpf_csv,
            $fecha_pago,
            $metodo_pago,
            $pagado_por,
            $especialidad,
            $estado
        ) = array_pad($data, 20, '');

        $id = trim($id);
        $fecha = normalizarFechaFacturaProveedor($fecha, true);
        $fecha_pago = normalizarFechaFacturaProveedor($fecha_pago, false);
        $gasto_inversion = trim($gasto_inversion) !== '' ? trim($gasto_inversion) : 'gasto';
        $numero_documento = trim($numero_documento);
        $nif_cif = trim($nif_cif);
        $proveedor = trim($proveedor);
        $concepto = trim($concepto);
        $fijo_variable = trim($fijo_variable) !== '' ? trim($fijo_variable) : 'fijo';
        $base_imponible = normalizarDecimalFacturaProveedor($base_imponible);
        $iva_porcentaje = (int)trim($iva_porcentaje);
        $iva_valor = normalizarDecimalFacturaProveedor($iva_valor);
        $ret_irpf_porcentaje = normalizarDecimalFacturaProveedor($ret_irpf_porcentaje);
        $ret_irpf_valor = normalizarDecimalFacturaProveedor($ret_irpf_valor);
        $total_factura = $base_imponible + $iva_valor - $ret_irpf_valor;
        $total_irpf = $ret_irpf_valor;
        $metodo_pago = trim($metodo_pago);
        $pagado_por = trim($pagado_por);
        $especialidad = trim($especialidad);
        $estado = trim($estado) !== '' ? trim($estado) : 'pendiente';

        if ($proveedor === '' || $metodo_pago === '') {
            throw new Exception('Proveedor y método de pago son obligatorios');
        }

        $existe = false;
        if ($id !== '') {
            $sql_check = "SELECT id FROM facturas_proveedor WHERE id = '" . $conexion->real_escape_string($id) . "'";
            $res_check = $conexion->query($sql_check);
            $existe = $res_check && $res_check->num_rows > 0;
        }

        $columnas = "fecha, gasto_inversion, numero_documento, nif_cif, proveedor, concepto, fijo_variable, base_imponible, iva_porcentaje, iva_valor, ret_irpf_porcentaje, ret_irpf_valor, total_factura, total_irpf, fecha_pago, metodo_pago, pagado_por, especialidad, estado";
        $valores = "'" . $conexion->real_escape_string($fecha) . "', '" . $conexion->real_escape_string($gasto_inversion) . "', '" . $conexion->real_escape_string($numero_documento) . "', '" . $conexion->real_escape_string($nif_cif) . "', '" . $conexion->real_escape_string($proveedor) . "', '" . $conexion->real_escape_string($concepto) . "', '" . $conexion->real_escape_string($fijo_variable) . "', '" . $conexion->real_escape_string(number_format($base_imponible, 2, '.', '')) . "', '" . $conexion->real_escape_string((string)$iva_porcentaje) . "', '" . $conexion->real_escape_string(number_format($iva_valor, 2, '.', '')) . "', '" . $conexion->real_escape_string(number_format($ret_irpf_porcentaje, 2, '.', '')) . "', '" . $conexion->real_escape_string(number_format($ret_irpf_valor, 2, '.', '')) . "', '" . $conexion->real_escape_string(number_format($total_factura, 2, '.', '')) . "', '" . $conexion->real_escape_string(number_format($total_irpf, 2, '.', '')) . "', '" . $conexion->real_escape_string($fecha_pago) . "', '" . $conexion->real_escape_string($metodo_pago) . "', '" . $conexion->real_escape_string($pagado_por) . "', '" . $conexion->real_escape_string($especialidad) . "', '" . $conexion->real_escape_string($estado) . "'";

        if ($id === '' || !$existe) {
            $sql = "INSERT INTO facturas_proveedor (" . ($id !== '' ? "id, " : "") . $columnas . ") VALUES (" . ($id !== '' ? "'" . $conexion->real_escape_string($id) . "', " : "") . $valores . ")";

            if ($conexion->query($sql)) {
                $response['insertados']++;
            } else {
                throw new Exception($conexion->error);
            }
        } else {
            $sql = "UPDATE facturas_proveedor SET
                fecha='" . $conexion->real_escape_string($fecha) . "',
                gasto_inversion='" . $conexion->real_escape_string($gasto_inversion) . "',
                numero_documento='" . $conexion->real_escape_string($numero_documento) . "',
                nif_cif='" . $conexion->real_escape_string($nif_cif) . "',
                proveedor='" . $conexion->real_escape_string($proveedor) . "',
                concepto='" . $conexion->real_escape_string($concepto) . "',
                fijo_variable='" . $conexion->real_escape_string($fijo_variable) . "',
                base_imponible='" . $conexion->real_escape_string(number_format($base_imponible, 2, '.', '')) . "',
                iva_porcentaje='" . $conexion->real_escape_string((string)$iva_porcentaje) . "',
                iva_valor='" . $conexion->real_escape_string(number_format($iva_valor, 2, '.', '')) . "',
                ret_irpf_porcentaje='" . $conexion->real_escape_string(number_format($ret_irpf_porcentaje, 2, '.', '')) . "',
                ret_irpf_valor='" . $conexion->real_escape_string(number_format($ret_irpf_valor, 2, '.', '')) . "',
                total_factura='" . $conexion->real_escape_string(number_format($total_factura, 2, '.', '')) . "',
                total_irpf='" . $conexion->real_escape_string(number_format($total_irpf, 2, '.', '')) . "',
                fecha_pago='" . $conexion->real_escape_string($fecha_pago) . "',
                metodo_pago='" . $conexion->real_escape_string($metodo_pago) . "',
                pagado_por='" . $conexion->real_escape_string($pagado_por) . "',
                especialidad='" . $conexion->real_escape_string($especialidad) . "',
                estado='" . $conexion->real_escape_string($estado) . "'
                WHERE id='" . $conexion->real_escape_string($id) . "'";

            if ($conexion->query($sql)) {
                $response['actualizados']++;
            } else {
                throw new Exception($conexion->error);
            }
        }
    } catch (Exception $e) {
        $response['errores']++;
        $response['detalle_errores'][] = $e->getMessage();
    }
}

fclose($handle);

echo json_encode($response);
exit;
