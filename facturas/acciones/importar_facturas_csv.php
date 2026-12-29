<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
include __DIR__ . '/../../includes/conex.php';

// Ruta del archivo CSV
$csvFile = __DIR__ . '/../../csv/facturas_csystem2.csv';

$importaciones_correctas = 0;
$importaciones_fallidas = 0;

// Abrir el archivo CSV
if (($handle = fopen($csvFile, "r")) !== false) {
    while (($data = fgetcsv($handle, 1500, ';')) !== false) {
        $id = $conex->real_escape_string($data[0]);
        $origen = $conex->real_escape_string($data[1]);
        $numero_factura = (int)$conex->real_escape_string($data[2]);
        $fecha = $conex->real_escape_string($data[3]);
        $codigo_cliente = $conex->real_escape_string($data[4]);
        $codigo_contratante = $conex->real_escape_string($data[5]);
        $id_almacen = $conex->real_escape_string($data[7]);
        $id_sub_almacen = $conex->real_escape_string($data[8]);
        $tarifa_activa = $conex->real_escape_string($data[9]);
        $forma_pago = $conex->real_escape_string($data[10]);
        $dto = $conex->real_escape_string($data[11]);
        $num_agente = $conex->real_escape_string($data[12]);
        $id_vendedor = $conex->real_escape_string($data[13]);
        $iva = $conex->real_escape_string($data[14]);
        $ejercicio = $conex->real_escape_string($data[15]);
        $estado = $conex->real_escape_string($data[16]);
        $notas = $conex->real_escape_string($data[17]);
        $recibo = $conex->real_escape_string($data[18]);
        $despla = $conex->real_escape_string($data[19]);
        $total = $conex->real_escape_string($data[20]);
        $id_general = $conex->real_escape_string($data[21]);
        $cdespla = $conex->real_escape_string($data[22]);
        $vdespla = $conex->real_escape_string($data[23]);
        $nada = $conex->real_escape_string($data[24]);
        $recargos_texto = $conex->real_escape_string($data[25]);
        $recargos_valor = $conex->real_escape_string($data[26]);
        $obs_forma_pago = $conex->real_escape_string($data[27]);
        $antiguedad = $conex->real_escape_string($data[28]);
        $valor_cobrado = $conex->real_escape_string($data[29]);
        $vmat = $conex->real_escape_string($data[30]);
        $vmano = $conex->real_escape_string($data[31]);
        $vdto = $conex->real_escape_string($data[32]);
        $viva = $conex->real_escape_string($data[33]);
        $vbase = $conex->real_escape_string($data[34]);
        $fecha_acuerdo = $conex->real_escape_string($data[35]);
        $fecha_acuerdo2 = $conex->real_escape_string($data[36]);
        $texto_legal = $conex->real_escape_string($data[37]);

        // Determinar tabla destino
        if ($numero_factura >= 200000) {
            $tabla = 'facturas';
        } elseif ($numero_factura >= 100000) {
            $tabla = 'facturas_b';
        } else {
            continue; // Si no cumple ninguna, lo saltamos
        }

        $sql = "
        INSERT INTO $tabla (
            id_factura, origen, numero_factura, fecha, codigo_cliente, codigo_contratante,
            id_almacen, id_sub_almacen, tarifa_activa, forma_pago,
            dto, num_agente, id_vendedor, iva, ejercicio_contable, estado, notas, recibo,
            despla, total, id_general, cdespla, vdespla, nada, recargos_texto,
            recargos_valor, obs_forma_pago, valorar, valor_cobrado, vmat, vmano,
            vdto, viva, vbase, fecha_acuerdo, fecha_acuerdo2, texto_legal
        ) VALUES (
            '$id', '$origen', '$numero_factura', '$fecha', '$codigo_cliente', '$codigo_contratante',
            '$id_almacen', '$id_sub_almacen', '$tarifa_activa', '$forma_pago',
            '$dto', '$num_agente', '$id_vendedor', '$iva', '$ejercicio', '$estado', '$notas', '$recibo',
            '$despla', '$total', '$id_general', '$cdespla', '$vdespla', '$nada', '$recargos_texto',
            '$recargos_valor', '$obs_forma_pago', 'si', '$valor_cobrado', '$vmat', '$vmano',
            '$vdto', '$viva', '$vbase', '$fecha_acuerdo', '$fecha_acuerdo2', '$texto_legal'
        )";

        if ($conex->query($sql) === false) {
            echo "Error al insertar el registro en tabla <strong>$tabla</strong>: " . $conex->error . "<br>";
            $importaciones_fallidas++;
        } else {
            $importaciones_correctas++;
        }
    }

    fclose($handle);

    echo "<br>Importaci&oacute;n completada.<br>";
    echo "Importaciones realizadas correctamente: <strong>$importaciones_correctas</strong><br>";
    echo "Importaciones fallidas: <strong>$importaciones_fallidas</strong>";
} else {
    echo "No se pudo abrir el archivo CSV.";
}

$conex->close();
