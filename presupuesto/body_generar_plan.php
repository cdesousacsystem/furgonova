<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";
if ($conex->connect_error) {
    die("Error de conexión: " . $conex->connect_error);
}
mysqli_set_charset($conex, "utf8");

$idPresupuesto = $_REQUEST['id_presupuesto'];

$sql = "SELECT * FROM presupuestos_det WHERE id_presupuesto = '$idPresupuesto'";
$resultado = $conex->query($sql);
?>
<form enctype="multipart/form-data" id="form_generar_plan">
    <input type="hidden" name="id_presupuesto" value="<?php echo $idPresupuesto; ?>">
    <input type="hidden" name="detalles_pc" id="detalles_pc">
    <div class="card">
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <label class="form-label">Elija las líneas del presupuesto que se van a pasar al plan de
                        tratamiento:</label>
                    <table class="table">
                        <thead>
                        <tr>
                            <th scope="col">Código</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Precio</th>
                            <th scope="col">Cantidad</th>
                            <th scope="col">Dto.</th>
                            <th scope="col">Importe</th>
                            <th scope="col">#</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        while ($fila = $resultado->fetch_assoc()) {
                            $piezas = [];

                            for ($i = 11; $i <= 48; $i++) {
                                if (!empty($fila[$i]) && $fila[$i] == 1) {
                                    $piezas[] = $i;
                                }
                            }

                            if (count($piezas) === 0) {
                                $id_detalle = $fila['id_presupuesto_det'] . '_0';
                                echo "<tr>";
                                echo "<td>" . $fila["codigo_articulo"] . "</td>";
                                echo "<td>" . $fila["descripcion"] . "</td>";
                                echo "<td>" . $fila["precio_uni"] . "</td>";
                                echo "<td><input type='number' class='form-control' step='1' id='cantidad_" . $id_detalle . "' value='" . $fila["cantidad"] . "' data-cantidad-original='" . $fila["cantidad"] . "'></td>";
                                echo "<td>" . $fila["dto"] . "</td>";
                                echo "<td>" . $fila["importe"] . "</td>";
                                echo "<td><input id='" . $id_detalle . "' type='checkbox' class='form-check linea-plan-checkbox' onchange='addLinea(this.id, this.checked)' checked></td>";
                                echo "</tr>";
                            } else {
                                foreach ($piezas as $pieza) {
                                    $cantidad = 1;
                                    $importe = $fila['precio_uni'] * $cantidad;

                                    $id_detalle = $fila['id_presupuesto_det'] . '_' . $pieza;

                                    echo "<tr>";
                                    echo "<td>" . $fila["codigo_articulo"] . "</td>";
                                    echo "<td>Pieza: " . $pieza . ' - ' . $fila["descripcion"] . "</td>";
                                    echo "<td>" . $fila["precio_uni"] . "</td>";
                                    echo "<td><input type='number' class='form-control' step='1' id='cantidad_" . $id_detalle . "' value='" . $cantidad . "' data-cantidad-original='" . $cantidad . "' readonly></td>";
                                    echo "<td>" . $fila["dto"] . "</td>";
                                    echo "<td>" . $importe . "</td>";
                                    echo "<td><input id='" . $id_detalle . "' type='checkbox' class='form-check linea-plan-checkbox' onchange='addLinea(this.id, this.checked)' checked></td>";
                                    echo "</tr>";
                                }
                            }
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</form>
