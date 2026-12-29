<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once __DIR__ . '/../../includes/conex.php';
    $id_factura = $_POST['id_factura_proveedor'];
    $numero_documento = $_POST['numero_documento'];
    $fecha = $_POST['fecha'];
    $fecha_pago = $_POST['fecha_pago'];
    $proveedor = $_POST['proveedor'];
    $especialidad = $_POST['especialidad'];
    $nif_cif = $_POST['nif_cif'];
    $concepto = $_POST['concepto'];
    $gasto_inversion = $_POST['gasto_inversion'];
    $fijo_variable = $_POST['fijo_variable'];
    $base_imponible = $_POST['base_imponible'];
    $iva_porcentaje = $_POST['iva_porcentaje'];
    $iva_valor = $_POST['iva_valor'];
    $retencion_irpf_porcentaje = $_POST['ret_irpf_porcentaje'];
    $retencion_irpf_valor = $_POST['ret_irpf_valor'];
    $total_factura = $base_imponible + $iva_valor - $retencion_irpf_valor;
    $total_irpf = $retencion_irpf_valor;
    $metodo_pago = $_POST['metodo_pago'];
    $pagado_por = $_POST['pagado_por'];
    $estado = $_POST['estado']; // Valor por defecto si no se envía el estado

    $sql = "UPDATE facturas_proveedor SET numero_documento=?, fecha=?, fecha_pago=?, proveedor=?, especialidad=?, nif_cif=?, concepto=?, gasto_inversion=?, fijo_variable=?, base_imponible=?, iva_porcentaje=?, iva_valor=?, ret_irpf_porcentaje=?, ret_irpf_valor=?, total_factura=?, total_irpf=?, metodo_pago=?, pagado_por=?, estado=? WHERE id=?";
    $stmt = $conex->prepare($sql);
    if ($stmt === false) {
        echo json_encode(['success' => false, 'error' => $conex->error]);
        exit;
    }
    $stmt->bind_param(
        "sssiissssdddddddissi",
        $numero_documento,
        $fecha,
        $fecha_pago,
        $proveedor,
        $especialidad,
        $nif_cif,
        $concepto,
        $gasto_inversion,
        $fijo_variable,
        $base_imponible,
        $iva_porcentaje,
        $iva_valor,
        $retencion_irpf_porcentaje,
        $retencion_irpf_valor,
        $total_factura,
        $total_irpf,
        $metodo_pago,
        $pagado_por,
        $estado,
        $id_factura
    );
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'id' => $id_factura]);
    } else {
        echo json_encode(['success' => false, 'error' => $stmt->error]);
    }