<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
    $nuevoDirectorio = trim($_POST['nuevo_directorio']);
    $idCliente = trim($_POST['id_cliente']);
    $rutaActual = isset($_POST['url']) ? trim($_POST['url']) : '';
    if ($nuevoDirectorio !== '') {
        $carpetaCliente = '../documentacion/' . $idCliente . '/' . $rutaActual;
        $rutaNueva = $carpetaCliente . basename($nuevoDirectorio);
        if (!is_dir($rutaNueva)) {
            mkdir($rutaNueva, 0777, true);
            echo json_encode(['success' => true, 'message' => 'Directorio creado correctamente.', 'url' => $rutaActual]);
        } else {
            echo json_encode(['success' => false, 'message' => 'El directorio ya existe.']);
        }
    }
?>