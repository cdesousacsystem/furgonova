<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
include_once '../../includes/conex.php';
// Obtener los datos del formulario
$detalle_id = $_POST['detalle_id'];
$descripcion = $_POST['descripcion'];
$unidad_venta = $_POST['unidad_venta'];
$cantidad = $_POST['cantidad'];
$coste = $_POST['coste'];
$precio = $_POST['precio'];
$descuento = $_POST['descuento'];
$importe = $_POST['importe'];
$index = $_POST['index'];


// Preparar la consulta SQL para actualizar los datos

// Preparar la consulta SQL para actualizar los datos
$sql = "UPDATE presupuestos_det SET 
        descripcion = ?, 
        univen = ?, 
        cantidad = ?, 
        coste = ?, 
        precio_uni = ?, 
        dto = ?, 
        importe = ? 
        WHERE id_presupuesto_det = ?";

$stmt = $conex->prepare($sql);
$stmt->bind_param("ssdddddi", $descripcion, $unidad_venta, $cantidad, $coste, $precio, $descuento, $importe, $detalle_id);
$stmt-> execute();
// Cerrar la conexión
$stmt->close();
$conex->close();
//devolver datos
$datos = array(
    'detalle_id' => $detalle_id,
    'descripcion' => $descripcion,
    'unidad_venta' => $unidad_venta,
    'cantidad' => $cantidad,
    'coste' => $coste,
    'precio' => $precio,
    'descuento' => $descuento,
    'importe' => $importe,
    'index' => $index
);

echo json_encode($datos);
?>