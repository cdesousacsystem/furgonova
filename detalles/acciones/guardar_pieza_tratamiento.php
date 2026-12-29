<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");
$tabla = $_POST['tabla'];
$id_detalle = $_POST['id_detalle'];
$pieza = $_POST['pieza'];


$piezas_permitidas = [11, 12, 13, 14, 15, 16, 17, 18, 21, 22, 23, 24, 25, 26, 27, 28, 31, 32, 33, 34, 35, 36, 37, 38, 41, 42, 43, 44, 45, 46, 47, 48];

if (!ctype_digit((string)$pieza) || !in_array((int)$pieza, $piezas_permitidas, true)) {
    echo json_encode(["success" => false, "message" => "Nombre de pieza inválida"]);
    exit;
}

if (!ctype_digit((string)$id_detalle)) {
    echo json_encode(["success" => false, "message" => "ID de detalle inválido"]);
    exit;
}

$id_detalle = (int)$id_detalle;
$pieza = (int)$pieza;

try {
    $conexion->begin_transaction();

    $columnas_piezas = array_map(static function ($pieza_permitida) {
        return "`$pieza_permitida`";
    }, $piezas_permitidas);

    $sql_select = "SELECT *, cantidad, " . implode(', ', $columnas_piezas) . " FROM $tabla WHERE id_presupuesto_det = ? LIMIT 1";
    $stmt_select = $conexion->prepare($sql_select);

    if (!$stmt_select) {
        throw new Exception("Error al preparar la consulta de validación: " . $conexion->error);
    }

    $stmt_select->bind_param("i", $id_detalle);
    if (!$stmt_select->execute()) {
        throw new Exception("Error al validar la línea: " . $stmt_select->error);
    }

    $result_select = $stmt_select->get_result();
    $fila_detalle = $result_select->fetch_assoc();
    $stmt_select->close();

    if (!$fila_detalle) {
        throw new Exception("No se encontró la línea del tratamiento");
    }

    $max_piezas = (int)$fila_detalle['cantidad'];
    if ($max_piezas <= 0) {
        throw new Exception("La línea no permite seleccionar piezas");
    }

    $piezas_seleccionadas = 0;
    foreach ($piezas_permitidas as $pieza_permitida) {
        if ((int)$fila_detalle[(string)$pieza_permitida] === 1) {
            $piezas_seleccionadas++;
        }
    }

    if ((int)$fila_detalle[(string)$pieza] === 1) {
        $sql_update = "UPDATE $tabla SET `$pieza` = 0 WHERE id_presupuesto_det = ?";
        $stmt_update = $conexion->prepare($sql_update);

        if (!$stmt_update) {
            throw new Exception("Error al preparar la consulta: " . $conexion->error);
        }

        $stmt_update->bind_param("i", $id_detalle);
        if (!$stmt_update->execute()) {
            throw new Exception("Error al quitar la pieza: " . $stmt_update->error);
        }

        $conexion->commit();
        echo json_encode(["success" => true, "nuevo_valor" => 0]);
        $stmt_update->close();
        exit;
    }

    if ($piezas_seleccionadas >= $max_piezas) {
        throw new Exception("Solo puedes seleccionar $max_piezas pieza(s) para esta línea");
    }

    $sql_update = "UPDATE $tabla SET `$pieza` = 1 WHERE id_presupuesto_det = ?";
    $stmt_update = $conexion->prepare($sql_update);

    if (!$stmt_update) {
        throw new Exception("Error al preparar la consulta: " . $conexion->error);
    }

    $stmt_update->bind_param("i", $id_detalle);
    if (!$stmt_update->execute()) {
        throw new Exception("Error al guardar la pieza: " . $stmt_update->error);
    }

    $conexion->commit();
    echo json_encode(["success" => true, "nuevo_valor" => 1]);
    $stmt_update->close();
} catch (Exception $e) {
    $conexion->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
