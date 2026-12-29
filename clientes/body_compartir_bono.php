<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";

$conexion = new mysqli(BD_HOST, BD_USER, BD_PSW, BD_NAME);
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$id = $_POST["id_bono_compartir"];
$id_cliente = $_POST["id_cliente"];
$sql = "SELECT * FROM clientes_bonos WHERE id = '$id'";
$result = $conexion->query($sql);
$row = $result->fetch_array();
?>
<form enctype="multipart/form-data" id="form_compartir_bono" name="form_compartir_bono">
    <input type="hidden" id="id_bono_compartir" name="id_bono_compartir" value="<?php echo $id; ?>">
    <input type="hidden" id="codigo_cliente_compartir" name="codigo_cliente_compartir" value="<?php echo $row['compartido_con']; ?>">
    <input type="hidden" id="id_cliente" name="id_cliente" value="<?php echo $id_cliente; ?>">
    <div class="card p-3">
        <?php
        if ($row['compartido_con'] != '' && $row['compartido_con'] == $id_cliente && $row['compartido_con'] != $row['codigo_cliente']) {
            $obtenerClienteCompartido = "SELECT nombre, apellidos, codigo_cliente FROM clientes WHERE codigo_cliente = '" . $row['codigo_cliente'] . "'";
            $resultadoClienteCompartido = mysqli_query($conexion, $obtenerClienteCompartido);
            $filaClienteCompartido = mysqli_fetch_array($resultadoClienteCompartido);
            
            echo "<div class='alert alert-warning' role='alert'>El propietario del bono es <strong><a onclick='sessionStorage.setItem(\"id_cliente\", \"" . $filaClienteCompartido['codigo_cliente'] . "\"); window.open(\"inicio.php?page=clientes/listado\", \"\", \"toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800\"), sessionStorage.removeItem(\"id_cliente\");'>" . $filaClienteCompartido['nombre'] . " " . $filaClienteCompartido['apellidos'] . " </a></strong>. Si desea compartirlo con otro cliente, primero deje de compartirlo con el cliente actual.</div>";
            echo "<input type='hidden' name='select_cliente_compartir' value='" . $row['compartido_con'] . "'>";
        }else {
            ?>
            <div class="row">
                <label for="codigo_cliente_compartir" class="form-label">Seleccione cliente:</label>
                <select class="form-select form-select-sm" id="select_cliente_bono_compartir" name="select_cliente_compartir" data-placeholder="Seleccione cliente"></select>
                </select>
            </div>
        <?php
        }
        ?>
    </div>
</form>