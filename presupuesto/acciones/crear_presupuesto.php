<?php require_once __DIR__ . '/../../includes/auth_ajax.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../includes/conex.php';
require_once __DIR__ . '/guardar_presupuesto_nuevo.php';

header('Content-Type: application/json; charset=UTF-8');

$idGeneral = (int)($_SESSION['id_general'] ?? 0);
$idPlantilla = null;
if (($_POST['id_plantilla'] ?? '') !== '') {
    $idPlantilla = filter_var($_POST['id_plantilla'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idPlantilla === false) {
        echo json_encode(['success' => false, 'mensaje' => 'Selecciona una plantilla válida.']);
        exit;
    }
}

try {
    if (!$idGeneral) {
        throw new DomainException('Vuelve a iniciar sesión para crear el presupuesto.');
    }

    $cabecera = [
        'id_general' => $idGeneral,
        'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
        'codigo_cliente' => $_POST['codigo_cliente'] ?? '',
    ];

    if ($idPlantilla === null) {
        if (empty($_POST['nombreCliente']) || empty($_POST['cif'])) {
            throw new DomainException('Rellene los campos obligatorios.');
        }

        $cabecera += [
            'plantilla' => (int)(($_POST['plantilla'] ?? '') === '1'),
            'origen' => $_POST['origen'] ?? '',
            'titulo' => $_POST['titulo'] ?? '',
            'nombre_cliente' => $_POST['nombreCliente'],
            'cif_cliente' => $_POST['cif'],
            'tel_cliente' => $_POST['telefono'] ?? '',
            'nombre_doctor' => $_POST['nombre_doctor'] ?? '',
            'dto' => (float)($_POST['descuento'] ?? 0),
            'id_vendedor' => (int)($_POST['id_vendedor'] ?? 0),
            'iva' => (float)($_POST['iva'] ?? 0),
            'ejercicio_contable' => (int)($_POST['ejercicio_contable'] ?? 0),
            'estado' => $_POST['estado'] ?? 'abierto',
            'notas' => $_POST['notas'] ?? '',
            'total' => (float)($_POST['total_pagar'] ?? 0),
            'obs_forma_pago' => $_POST['obs_forma_pago'] ?? '',
            'valorar' => $_POST['valorar'] ?? '',
            'valor_cobrado' => (float)($_POST['valor_cobrado'] ?? 0),
            'vmat' => (float)($_POST['vmat'] ?? 0),
            'vmano' => (float)($_POST['vmano'] ?? 0),
            'vdto' => (float)($_POST['vdto'] ?? 0),
            'viva' => (float)($_POST['viva'] ?? 0),
            'vbase' => (float)($_POST['vbase'] ?? 0),
        ];
    } elseif (!filter_var($cabecera['codigo_cliente'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
        throw new DomainException('Selecciona un cliente para crear el presupuesto desde una plantilla.');
    }

    $idPresupuesto = guardarPresupuestoNuevo($conex, $cabecera, $idPlantilla);
    echo json_encode(['success' => true, 'ultimoId' => (string)$idPresupuesto]);
} catch (DomainException $error) {
    echo json_encode(['success' => false, 'mensaje' => $error->getMessage()]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    echo json_encode(['success' => false, 'mensaje' => 'Error al crear el presupuesto.']);
}
