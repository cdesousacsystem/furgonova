<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
$idProveedor = trim($_POST['id_proveedor']);
$rutaActual = isset($_POST['url']) ? trim($_POST['url']) : '';
$carpetaProveedor = '../documentacion/' . $idProveedor . '/' . $rutaActual;

if (!is_dir($carpetaProveedor)) {
    mkdir($carpetaProveedor, 0777, true);
}

if (isset($_FILES['nuevo_archivo']) && $_FILES['nuevo_archivo']['error'] === UPLOAD_ERR_OK) {
    $nombreArchivo = basename($_FILES['nuevo_archivo']['name']);
    $rutaArchivo = $carpetaProveedor . $nombreArchivo;

    if (file_exists($rutaArchivo)) {
        echo json_encode(['success' => false, 'message' => 'Ya existe un archivo con el mismo nombre.', 'url' => $rutaActual]);
    } else {
        if (move_uploaded_file($_FILES['nuevo_archivo']['tmp_name'], $rutaArchivo)) {
            echo json_encode(['success' => true, 'message' => 'Archivo subido correctamente.', 'url' => $rutaActual]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al cargar el archivo.', 'url' => $rutaActual]);
        }
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No se recibio ningun archivo o hubo un error en la subida.', 'url' => $rutaActual]);
}
?>
