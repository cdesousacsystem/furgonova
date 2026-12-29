<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../includes/conex.php';

header('Content-Type: application/json; charset=UTF-8');

$idPresupuesto = (int)($_POST['id_presupuesto'] ?? 0);
$idGeneral = (int)($_SESSION['id_general'] ?? 0);
if (!$idPresupuesto || !$idGeneral) {
    echo json_encode(['success' => false, 'mensaje' => 'No se ha podido identificar el presupuesto.']);
    exit;
}

$importe = static function (string $campo): ?float {
    if (!isset($_POST[$campo]) || $_POST[$campo] === '') {
        return null;
    }
    return (float)str_replace(',', '', $_POST[$campo]);
};

$valores = [
    isset($_POST['plantilla']) ? (int)($_POST['plantilla'] === '1') : null,
    $_POST['fecha'] ?? '',
    $_POST['titulo'] ?? '',
    $_POST['codigo_cliente'] ?? '',
    $_POST['nombre_cliente'] ?? '',
    $_POST['cif'] ?? '',
    $_POST['telefono'] ?? '',
    $_POST['nombre_doctor'] ?? '',
    isset($_POST['id_vendedor']) ? (int)$_POST['id_vendedor'] : null,
    $importe('iva'),
    $importe('materiales'),
    $importe('valor_cobrado'),
    $importe('descuento'),
    $importe('base_imponible_e'),
    $importe('total_iva'),
    $importe('total_pagar'),
    $_POST['notas'] ?? '',
    $idPresupuesto,
    $idGeneral,
];

try {
    $stmt = $conex->prepare(
        'UPDATE presupuestos SET
            plantilla = COALESCE(?, plantilla),
            fecha = ?, titulo = ?, codigo_cliente = ?, nombre_cliente = ?,
            cif_cliente = ?, tel_cliente = ?, nombre_doctor = ?,
            id_vendedor = COALESCE(?, id_vendedor), iva = COALESCE(?, iva),
            vmat = COALESCE(?, vmat), valor_cobrado = COALESCE(?, valor_cobrado),
            vdto = COALESCE(?, vdto), vbase = COALESCE(?, vbase), viva = COALESCE(?, viva),
            total = COALESCE(?, total), notas = ?
         WHERE id_presupuesto = ? AND id_general = ?'
    );
    if (!$stmt) {
        throw new RuntimeException($conex->error);
    }
    $stmt->bind_param(str_repeat('s', count($valores)), ...$valores);
    if (!$stmt->execute()) {
        throw new RuntimeException($stmt->error);
    }

    echo json_encode(['success' => true, 'id_presupuesto' => $idPresupuesto]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al guardar el presupuesto.']);
}
