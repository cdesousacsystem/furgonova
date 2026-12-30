<?php
/**
 * Lectura y validación de los formularios de cliente (alta, ficha y alta rápida
 * desde presupuestos/facturas). Lo usan clientes/acciones/crear_cliente.php y
 * clientes/acciones/editar_cliente.php.
 */
require_once __DIR__ . '/validaciones.php';

/**
 * Convierte los datos recibidos en [columna => valor] de la tabla `clientes`.
 * Solo devuelve las columnas cuyo campo viene en el formulario, para que al
 * editar no se vacíen las que ese formulario no muestra.
 *
 * @return array{0: array<string, string|int|null>, 1: ?string} [campos, error]
 */
function clienteLeerFormulario(array $entrada): array
{
    $campos = [];
    $texto = function (string $campo, int $max = 255) use ($entrada): string {
        return mb_substr(trim((string)$entrada[$campo]), 0, $max, 'UTF-8');
    };
    // columna => [campo del formulario, longitud máxima]
    $textos = [
        'nombre' => ['nombre', 100], 'apellidos' => ['apellidos', 100], 'nacionalidad' => ['nacionalidad', 60],
        'direccion' => ['direccion', 100], 'cp' => ['cp', 6], 'poblacion' => ['poblacion', 100],
        'provincia' => ['provincia', 100], 'telefono' => ['telefono', 255], 'movil' => ['movil', 255],
        'email' => ['email', 255], 'avisos' => ['avisos', 255], 'obs' => ['obs', 65535],
        'tipo_cliente' => ['tipo_cliente', 255], 'forma_pago' => ['forma_pago', 2], 'banco' => ['nom_banco', 50],
        'nom_factura' => ['nom_factura', 255], 'cif_factura' => ['cif_factura', 255],
        'tel_factura' => ['tel_factura', 255], 'cp_factura' => ['cp_factura', 20],
        'dir_factura' => ['direccion_factura', 255], 'pob_factura' => ['poblacion_factura', 255],
        'prov_factura' => ['provincia_factura', 255],
    ];
    foreach ($textos as $columna => [$campo, $max]) {
        if (array_key_exists($campo, $entrada)) {
            $campos[$columna] = $texto($campo, $max);
        }
    }

    // Documento: la ficha lo envía como "nif"; el alta rápida de facturación, como "cif".
    $campoDocumento = array_key_exists('nif', $entrada) ? 'nif' : (array_key_exists('cif', $entrada) ? 'cif' : null);
    if (array_key_exists('tipo_documento', $entrada)) {
        $campos['tipo_documento'] = strtoupper($texto('tipo_documento', 10));
        if (!in_array($campos['tipo_documento'], TIPOS_DOCUMENTO_CLIENTE, true)) {
            return [[], 'Tipo de documento no válido.'];
        }
    }
    if ($campoDocumento !== null) {
        $campos['cif'] = mb_substr(normalizarDocumento($entrada[$campoDocumento]), 0, 15, 'UTF-8');
        if (!isset($campos['tipo_documento']) && $campos['cif'] !== '') {
            // Formularios sin selector de tipo (alta rápida): se deduce del formato.
            $campos['tipo_documento'] = preg_match('/^\d{8}[A-Z]$/', $campos['cif']) ? 'DNI'
                : (preg_match('/^[XYZ]\d{7}[A-Z]$/', $campos['cif']) ? 'NIE'
                : (preg_match('/^[ABCDEFGHJNPQRSUVW]\d{7}[0-9A-J]$/', $campos['cif']) ? 'CIF' : 'OTRO'));
        }
        $tipo = $campos['tipo_documento'] ?? '';
        if ($campos['cif'] !== '' && !documentoIdentidadValido($tipo, $campos['cif'])) {
            return [[], "El $tipo {$campos['cif']} no es válido: revise los números y la letra."];
        }
    }

    if (array_key_exists('email', $campos) && $campos['email'] !== '' && !filter_var($campos['email'], FILTER_VALIDATE_EMAIL)) {
        return [[], 'El email no es válido.'];
    }

    if (array_key_exists('fecha_alta', $entrada)) {
        $campos['fecha'] = fechaYmdONull($entrada['fecha_alta']) ?? date('Y-m-d');
    }
    if (array_key_exists('fecha_nacimiento', $entrada)) {
        $campos['fecha_nacimiento'] = fechaYmdONull($entrada['fecha_nacimiento']);
        if ($campos['fecha_nacimiento'] !== null && $campos['fecha_nacimiento'] > date('Y-m-d')) {
            return [[], 'La fecha de nacimiento no puede ser futura.'];
        }
        $campos['edad'] = aniosDesde($campos['fecha_nacimiento']) ?? 0;
    }
    if (array_key_exists('bloquear_ventas', $entrada)) {
        $campos['bloquear_ventas'] = $entrada['bloquear_ventas'] === 's' ? 's' : '';
    }
    foreach (['preferencia_contacto', 'fuente_captacion'] as $columna) {
        if (array_key_exists($columna, $entrada)) {
            $campos[$columna] = (int)$entrada[$columna];
        }
    }
    if (array_key_exists('iban', $entrada)) {
        $campos['cc'] = normalizarIban($entrada['iban']);
        if (strlen($campos['cc']) > 34 || !ibanValido($campos['cc'])) {
            return [[], 'El IBAN no es válido.'];
        }
    }

    return [$campos, null];
}

/** ¿Hay otro cliente con el mismo documento? (los documentos vacíos no cuentan) */
function clienteDocumentoDuplicado(mysqli $conex, string $documento, int $excluirIdCliente = 0): bool
{
    if ($documento === '') {
        return false;
    }
    $stmt = $conex->prepare("SELECT 1 FROM clientes WHERE cif = ? AND codigo_cliente <> ? LIMIT 1");
    $stmt->bind_param('si', $documento, $excluirIdCliente);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_row();
}

/** bind_param con todos los valores como texto (MySQL convierte los numéricos). */
function clienteBindValores(mysqli_stmt $stmt, array $valores): void
{
    $stmt->bind_param(str_repeat('s', count($valores)), ...array_values($valores));
}

/**
 * Lee y valida el formulario de conductor de un cliente (crear_conductor.php y
 * editar_conductor.php). Comprueba que el cliente existe y, al editar, que el
 * conductor es suyo. Decide también si es el principal: el primer conductor
 * activo lo es aunque no se marque, y uno dado de baja nunca lo es.
 *
 * @return array{0: array<string, string|int|null>, 1: ?string} [campos, error]
 */
function conductorLeerFormulario(mysqli $conex, array $entrada, int $idCliente, int $idConductor = 0): array
{
    $stmt = $conex->prepare("SELECT codigo_cliente FROM clientes WHERE codigo_cliente = ?");
    $stmt->bind_param('i', $idCliente);
    $stmt->execute();
    if (!$stmt->get_result()->fetch_row()) {
        return [[], 'El cliente no existe.'];
    }
    if ($idConductor > 0) {
        $stmt = $conex->prepare("SELECT 1 FROM clientes_conductores WHERE id_conductor = ? AND codigo_cliente = ?");
        $stmt->bind_param('ii', $idConductor, $idCliente);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_row()) {
            return [[], 'El conductor no pertenece a este cliente.'];
        }
    }

    $texto = fn(string $campo, int $max) => mb_substr(trim((string)($entrada[$campo] ?? '')), 0, $max, 'UTF-8');
    $tiposCarnet = $entrada['carnet_tipo'] ?? [];
    if (!is_array($tiposCarnet)) {
        $tiposCarnet = explode(',', (string)$tiposCarnet);
    }
    $tiposCarnet = array_values(array_intersect(TIPOS_CARNET, array_map('strtoupper', array_map('trim', $tiposCarnet))));
    $c = [
        'nombre' => $texto('nombre', 100),
        'apellidos' => $texto('apellidos', 100),
        'tipo_documento' => strtoupper($texto('tipo_documento', 10)),
        'documento' => mb_substr(normalizarDocumento($entrada['documento'] ?? ''), 0, 20, 'UTF-8'),
        'nacionalidad' => $texto('nacionalidad', 60),
        'fecha_nacimiento' => fechaYmdONull($entrada['fecha_nacimiento'] ?? ''),
        'telefono' => $texto('telefono', 30),
        'email' => $texto('email', 150),
        'carnet_numero' => mb_substr(normalizarDocumento($entrada['carnet_numero'] ?? ''), 0, 30, 'UTF-8'),
        'carnet_tipo' => implode(',', $tiposCarnet),
        'carnet_fecha_expedicion' => fechaYmdONull($entrada['carnet_fecha_expedicion'] ?? ''),
        'carnet_fecha_caducidad' => fechaYmdONull($entrada['carnet_fecha_caducidad'] ?? ''),
        'principal' => !empty($entrada['principal']) ? 1 : 0,
        'activo' => !empty($entrada['activo']) ? 1 : 0,
        'obs' => trim((string)($entrada['obs'] ?? '')),
    ];

    $hoy = date('Y-m-d');
    if ($c['nombre'] === '' || $c['apellidos'] === '') {
        return [[], 'El nombre y los apellidos del conductor son obligatorios.'];
    }
    if (!in_array($c['tipo_documento'], TIPOS_DOCUMENTO_CONDUCTOR, true)) {
        return [[], 'Tipo de documento no válido.'];
    }
    if ($c['documento'] === '') {
        return [[], 'El número de documento del conductor es obligatorio.'];
    }
    if (!documentoIdentidadValido($c['tipo_documento'], $c['documento'])) {
        return [[], "El {$c['tipo_documento']} {$c['documento']} no es válido: revise los números y la letra."];
    }
    if ($c['email'] !== '' && !filter_var($c['email'], FILTER_VALIDATE_EMAIL)) {
        return [[], 'El email del conductor no es válido.'];
    }
    if ($c['fecha_nacimiento'] !== null && $c['fecha_nacimiento'] > $hoy) {
        return [[], 'La fecha de nacimiento no puede ser futura.'];
    }
    if ($c['carnet_fecha_expedicion'] !== null && $c['carnet_fecha_expedicion'] > $hoy) {
        return [[], 'La fecha de expedición del carné no puede ser futura.'];
    }
    if ($c['carnet_fecha_expedicion'] !== null && $c['fecha_nacimiento'] !== null && $c['carnet_fecha_expedicion'] <= $c['fecha_nacimiento']) {
        return [[], 'La fecha de expedición del carné debe ser posterior a la de nacimiento.'];
    }
    if ($c['carnet_fecha_expedicion'] !== null && $c['carnet_fecha_caducidad'] !== null && $c['carnet_fecha_caducidad'] <= $c['carnet_fecha_expedicion']) {
        return [[], 'La fecha de caducidad del carné debe ser posterior a la de expedición.'];
    }

    // Mismo documento dos veces en el mismo cliente.
    $stmt = $conex->prepare("SELECT 1 FROM clientes_conductores WHERE codigo_cliente = ? AND documento = ? AND id_conductor <> ?");
    $stmt->bind_param('isi', $idCliente, $c['documento'], $idConductor);
    $stmt->execute();
    if ($stmt->get_result()->fetch_row()) {
        return [[], "Este cliente ya tiene un conductor con el documento {$c['documento']}."];
    }

    if (!$c['principal'] && $c['activo']) {
        $stmt = $conex->prepare("SELECT 1 FROM clientes_conductores WHERE codigo_cliente = ? AND principal = 1 AND id_conductor <> ?");
        $stmt->bind_param('ii', $idCliente, $idConductor);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_row()) {
            $c['principal'] = 1;
        }
    }
    if (!$c['activo']) {
        $c['principal'] = 0;
    }
    return [$c, null];
}

/** Si el conductor pasa a ser el principal, los demás del cliente dejan de serlo. */
function conductorQuitarOtrosPrincipales(mysqli $conex, int $idCliente, int $idConductor): void
{
    $stmt = $conex->prepare("UPDATE clientes_conductores SET principal = 0 WHERE codigo_cliente = ? AND id_conductor <> ?");
    $stmt->bind_param('ii', $idCliente, $idConductor);
    $stmt->execute();
}
