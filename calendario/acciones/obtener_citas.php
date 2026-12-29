<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
require_once "../../includes/conex.php";
mysqli_set_charset($conex, "utf8");

$sql = "SELECT c.*, u.nombre AS nombre_especialista, u.id_horario, u.id_usuario,
        cli.movil AS movil_cliente,
        primer_detalle.descripcion AS primer_detalle_descripcion,
        CASE WHEN detalles.tiene_bono = 1 THEN 's' ELSE 'n' END AS tiene_bono,
        CASE WHEN cobros.origen IS NULL THEN 'n' ELSE 's' END AS cobrada
    FROM citas c
    JOIN usuarios u ON c.id_usuario = u.id_usuario
    LEFT JOIN clientes cli ON c.id_cliente = cli.codigo_cliente
    LEFT JOIN (
        SELECT id_cita, MIN(id) AS primer_detalle_id, MAX(bono = 's') AS tiene_bono
        FROM citas_det
        GROUP BY id_cita
    ) detalles ON detalles.id_cita = c.id
    LEFT JOIN citas_det primer_detalle ON primer_detalle.id = detalles.primer_detalle_id
    LEFT JOIN (
        SELECT DISTINCT origen
        FROM cobros
        WHERE origen LIKE 'c\\_%'
    ) cobros ON cobros.origen = CONCAT('c_', c.id)";
$resultado = $conex->query($sql);

$data = array();
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        // El contador solo esta activo mientras la cita permanece en sala de espera.
        $row['tiempo_espera'] = null;
        if (
            $row['estado'] === 'Sala-espera'
            && !empty($row['entra_sala_espera'])
            && $row['entra_sala_espera'] !== '00:00:00'
        ) {
            $hora_entrada_sala_espera = new DateTime($row['entra_sala_espera']);
            $hora_actual = new DateTime();

            // Si la espera atraviesa medianoche, la hora actual pertenece al dia siguiente.
            if ($hora_actual < $hora_entrada_sala_espera) {
                $hora_actual->modify('+1 day');
            }

            $interval = $hora_entrada_sala_espera->diff($hora_actual);
            $row['tiempo_espera'] = $interval->format('%H:%I:%S');
        }
        $data[] = $row;
    }
}

$conex->close();

header('Content-Type: application/json; charset=utf-8');
echo json_encode($data);
?>
