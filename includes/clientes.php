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
