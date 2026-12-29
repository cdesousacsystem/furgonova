<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
include __DIR__ . '/../../includes/conex.php';

// Ruta del archivo CSV
$csvFile = __DIR__ . '/../../csv/facturas_det_csystem2.csv';

$correctas = 0;
$fallidas = 0;

if (($handle = fopen($csvFile, "r")) !== false) {
    while (($data = fgetcsv($handle, 1500, ';')) !== false) {
        if (count($data) < 21) {
            continue; // Saltar líneas incompletas
        }

        $id_factura_det = $conex->real_escape_string($data[0]);
        $id_factura = $conex->real_escape_string($data[1]);
        $id_articulo = $conex->real_escape_string($data[2]);
        $codigo_articulo = $conex->real_escape_string($data[3]);
        $lote = $conex->real_escape_string($data[4]);
        $descripcion = $conex->real_escape_string($data[5]);
        $coste = $conex->real_escape_string($data[6]);
        $univen = "vunidad";
        $cantidad = $conex->real_escape_string($data[7]);
        $precio_uni = $conex->real_escape_string($data[8]);
        $dto = $conex->real_escape_string($data[9]);
        $importe = $conex->real_escape_string($data[10]);
        $albaran = $conex->real_escape_string($data[11]);
        $tarifa = $conex->real_escape_string($data[12]);
        $iva = $conex->real_escape_string($data[13]);
        $fabricante = $conex->real_escape_string($data[14]);
        $codigo_fabricante = $conex->real_escape_string($data[15]);
        $tipoa = $conex->real_escape_string($data[16]);
        $quitar = $conex->real_escape_string($data[17]);
        $linea = $conex->real_escape_string($data[18]);
        $lorigen = $conex->real_escape_string($data[19]);
        $idorigen = $conex->real_escape_string($data[20]);

        // Verificar en qué tabla está el id_factura
        $tabla_padre = null;

        $check_facturas = $conex->query("SELECT id_factura FROM facturas WHERE id_factura = '$id_factura' LIMIT 1");
        if ($check_facturas && $check_facturas->num_rows > 0) {
            $tabla_padre = 'facturas_det';
        } else {
            $check_facturas_b = $conex->query("SELECT id_factura FROM facturas_b WHERE id_factura = '$id_factura' LIMIT 1");
            if ($check_facturas_b && $check_facturas_b->num_rows > 0) {
                $tabla_padre = 'facturas_b_det';
            }
        }

        if (!$tabla_padre) {
            echo "❌ ID factura $id_factura no encontrado en ninguna tabla. Se omite.<br>";
            $fallidas++;
            continue;
        }

        $sql = "
        INSERT INTO $tabla_padre (
            id_factura_det, id_factura, id_articulo, codigo_articulo, lote, descripcion,
            coste, univen, cantidad, precio_uni, dto, importe, albaran, tarifa, iva,
            fabricante, codigo_fabricante, tipoa, quitar, linea, lorigen, idorigen
        ) VALUES (
            '$id_factura_det', '$id_factura', '$id_articulo', '$codigo_articulo', '$lote', '$descripcion',
            '$coste', '$univen', '$cantidad', '$precio_uni', '$dto', '$importe', '$albaran', '$tarifa', '$iva',
            '$fabricante', '$codigo_fabricante', '$tipoa', '$quitar', '$linea', '$lorigen', '$idorigen'
        )";

        if ($conex->query($sql) === false) {
            echo "❌ Error insertando en $tabla_padre (ID factura $id_factura): " . $conex->error . "<br>";
            $fallidas++;
        } else {
            $correctas++;
        }
    }

    fclose($handle);
    echo "<br><strong>Importaci&oacute;n finalizada.</strong><br>";
    echo "✔️ Correctas: $correctas<br>";
    echo "❌ Fallidas: $fallidas<br>";
} else {
    echo "No se pudo abrir el archivo CSV.";
}

$conex->close();
