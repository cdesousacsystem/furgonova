<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

/**
 * Asegura que los campos que almacenan o referencian el número de factura
 * admitan el formato AAAA/NNN.
 */
function asegurarFormatoNumeroFactura(mysqli $conexion): bool
{
    $columnas = [
        ['tabla' => 'facturas', 'columna' => 'numero_factura'],
        ['tabla' => 'facturas_rect', 'columna' => 'numero_factura_rectificada'],
    ];

    foreach ($columnas as $datosColumna) {
        $tabla = $datosColumna['tabla'];
        $columna = $datosColumna['columna'];

        $resultadoTabla = $conexion->query("SHOW TABLES LIKE '$tabla'");
        if (!$resultadoTabla || $resultadoTabla->num_rows === 0) {
            continue;
        }

        $resultadoColumna = $conexion->query("SHOW COLUMNS FROM `$tabla` LIKE '$columna'");
        if (!$resultadoColumna || $resultadoColumna->num_rows === 0) {
            continue;
        }

        $datos = $resultadoColumna->fetch_assoc();
        $tipo = strtolower((string) ($datos['Type'] ?? ''));
        $esTextoConLongitudSuficiente = preg_match(
            '/^(?:var)?char\((\d+)\)/',
            $tipo,
            $coincidencias
        ) && (int) $coincidencias[1] >= 20;

        if ($esTextoConLongitudSuficiente || str_contains($tipo, 'text')) {
            continue;
        }

        if (!$conexion->query(
            "ALTER TABLE `$tabla` MODIFY `$columna` VARCHAR(20) NOT NULL DEFAULT '0'"
        )) {
            return false;
        }
    }

    return true;
}

/**
 * Obtiene el siguiente correlativo del año indicado.
 *
 * También tiene en cuenta las facturas antiguas cuyo número era únicamente
 * numérico, siempre que su fecha de facturación pertenezca al mismo año.
 */
function obtenerSiguienteNumeroFactura(mysqli $conexion, int $anio): ?string
{
    $sql = "
        SELECT COALESCE(
            MAX(
                CAST(
                    CASE
                        WHEN INSTR(TRIM(numero_factura), '/') > 0
                            THEN SUBSTRING_INDEX(TRIM(numero_factura), '/', -1)
                        ELSE TRIM(numero_factura)
                    END AS UNSIGNED
                )
            ),
            0
        ) AS ultimo_correlativo
        FROM facturas
        WHERE estado = 'cerrado'
          AND YEAR(fecha) = $anio
          AND (
              TRIM(numero_factura) REGEXP '^[0-9]+$'
              OR TRIM(numero_factura) REGEXP '^$anio/[0-9]+$'
          )
    ";

    $resultado = $conexion->query($sql);
    if (!$resultado) {
        return null;
    }

    $fila = $resultado->fetch_assoc();
    $siguiente = ((int) ($fila['ultimo_correlativo'] ?? 0)) + 1;

    return $anio . '/' . str_pad((string) $siguiente, 3, '0', STR_PAD_LEFT);
}

function bloquearSecuenciaFacturas(mysqli $conexion, int $anio): bool
{
    $nombreBloqueo = "numero_factura_$anio";
    $stmt = $conexion->prepare('SELECT GET_LOCK(?, 10) AS bloqueado');
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $nombreBloqueo);
    if (!$stmt->execute()) {
        $stmt->close();
        return false;
    }

    $resultado = $stmt->get_result();
    $fila = $resultado ? $resultado->fetch_assoc() : null;
    $stmt->close();

    return (int) ($fila['bloqueado'] ?? 0) === 1;
}

function liberarSecuenciaFacturas(mysqli $conexion, int $anio): void
{
    $nombreBloqueo = "numero_factura_$anio";
    $stmt = $conexion->prepare('SELECT RELEASE_LOCK(?)');
    if (!$stmt) {
        return;
    }

    $stmt->bind_param('s', $nombreBloqueo);
    $stmt->execute();
    $stmt->close();
}
