<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
function asegurarCamposFormasPago($conexion)
{
    $columnas = [];
    $resultado = $conexion->query("SHOW COLUMNS FROM formas_pago");

    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $columnas[] = $fila['Field'];
        }
    }

    if (!in_array('orden', $columnas)) {
        $conexion->query("ALTER TABLE formas_pago ADD orden INT NOT NULL DEFAULT 0");
    }

    if (!in_array('activo', $columnas)) {
        $conexion->query("ALTER TABLE formas_pago ADD activo TINYINT(1) NOT NULL DEFAULT 1");
    }

    $conexion->query("UPDATE formas_pago SET orden = forma_pago WHERE orden IS NULL OR orden = 0");
    normalizarOrdenFormasPago($conexion);
}

function normalizarOrdenFormasPago($conexion)
{
    $resultado = $conexion->query("SELECT forma_pago, orden FROM formas_pago ORDER BY orden ASC, forma_pago ASC");
    if (!$resultado) {
        return;
    }

    $orden = 1;
    while ($fila = $resultado->fetch_assoc()) {
        if ((int) $fila['orden'] !== $orden) {
            $idFormaPago = (int) $fila['forma_pago'];
            $conexion->query("UPDATE formas_pago SET orden = $orden WHERE forma_pago = $idFormaPago");
        }
        $orden++;
    }
}
?>
