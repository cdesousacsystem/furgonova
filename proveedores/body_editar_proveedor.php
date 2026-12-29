<?php require_once __DIR__ . '/../includes/auth_ajax.php';
require_once "../includes/conex.php";
require_once "../includes/funciones.php";

$conexion = $conex;
if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
mysqli_set_charset($conexion, "utf8");

$sql = "SELECT * FROM formas_pago";
$resultado = $conexion->query($sql);

$idProveedor = $_REQUEST['id_proveedor'];
$sqlProv = "SELECT * FROM proveedores WHERE id = '$idProveedor'";
$reslutProv = $conexion->query($sqlProv);
$row = $reslutProv->fetch_array();
$checkBloq = "";
$checkActivoS = "";
$checkActivoN = "";

if ($row['bloquear_compras'] == 's') {
    $checkBloq = "checked";
}

if ($row['activo'] == 's'){
    $checkActivoS = "checked";
} else {
    $checkActivoN = "checked";
}



$sqlContactos = "SELECT * FROM contactos_prov WHERE codigo_proveedor = '$idProveedor'";
$resultContactos = mysqli_query($conexion, $sqlContactos);

$arrayContactos = array();

while ($contacto = mysqli_fetch_array($resultContactos)) {
    $itemContacto = [
        "id"       => $contacto['id_contacto'],
        "nombre"   => $contacto['nombre_contacto'],
        "telefono" => $contacto['telefono_contacto'],
        "email"    => $contacto['correo_contacto'],
    ];

    $arrayContactos[] = $itemContacto;
}

ob_start();
include __DIR__ . '/tabs_editar/tab_documentacion.php';
$tabDocumentacion = ob_get_clean();

$htmlContent = '<form enctype="multipart/form-data" id="form_editar_proveedor">
    <input type="hidden" id="id_proveedor" name="id_proveedor" value="' . $idProveedor . '">
    <input type="hidden" name="contactos">
    <ul class="nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="datos-generales-tab" data-bs-toggle="tab"
                data-bs-target="#datos-generales_e" type="button" role="tab" aria-controls="datos-generales_e"
                aria-selected="true">GENERAL
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="contactos-tab" data-bs-toggle="tab" data-bs-target="#contactos_e"
                type="button" role="tab" aria-controls="contactos_e" aria-selected="false">CONTACTOS
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="documentacion-proveedor-tab" data-bs-toggle="tab" data-bs-target="#documentacion_proveedor_e"
                type="button" role="tab" aria-controls="documentacion_proveedor_e" aria-selected="false">DOCUMENTACI&Oacute;N
            </button>
        </li>
    </ul>
    <div class="tab-content" id="myTabContent">
        <div class="tab-pane fade show active p-3" id="datos-generales_e" role="tabpanel" aria-labelledby="datos-generales-tab">
            <div class="row mb-3">
                <div class="col-md-4 mb-3">
                    <label for="nombre_fiscal_e" class="form-label">Nombre fiscal <span class="required">* </span>:</label>
                    <input type="text" class="form-control" id="nombre_fiscal_e" name="nombre_fiscal" value="'. $row['nombre_fiscal'] .'">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="nombre_comercial_e" class="form-label">Nombre comercial:</label>
                    <input type="text" class="form-control" id="nombre_comercial_e" name="nombre_comercial" value="'. $row['nombre_comercial'] .'">
                </div>
                <div class="col-md-2 mb-3">
                    <label for="cif_e" class="form-label">CIF <span class="required">* </span>:</label>
                    <input type="text" class="form-control" id="cif_e" name="cif" value="'. $row['cif'] .'">
                </div>
                <div class="col-md-2 mb-3">
                    <label for="forma_pago_e" class="form-label">Forma de pago:</label>
                    <select class="form-select" id="forma_pago_e" name="forma_pago">
                        <option value="">SIN ASIGNAR</option>';

                    while ($fila = $resultado->fetch_assoc()) {
                        $selected = "";
                        if ($row["forma_pago"] == $fila["forma_pago"]) {
                            $selected = "selected";
                        }
                        $htmlContent.= "<option value='" . $fila["forma_pago"] . "' $selected>" . $fila["nombre"] . "</option>";
                    }

$htmlContent .='</select>
                </div>
                <div class="col-md-2 mb-3">
                    <label for="fecha_e" class="form-label">Fecha:</label>
                    <input type="date" class="form-control" id="fecha_e" name="fecha" placeholder="dd/mm/YYYY" value="' . $row['fecha'] . '">
                </div>
                <div class="col-md-2 mb-3">
                    <label for="cp_e" class="form-label">CP:</label>
                    <input type="text" class="form-control" id="cp_e" name="cp" value="' . $row['cp'] . '">
                </div>
                <div class="col-md-6  mb-3">
                    <label for="direccion_e" class="form-label">Dirección:</label>
                    <input type="text" class="form-control" id="direccion_e" name="direccion" value="' . $row['direccion'] . '">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="poblacion_e" class="form-label">Población:</label>
                    <input type="text" class="form-control" id="poblacion_e" name="poblacion" value="' . $row['poblacion'] . '">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="provincia_e" class="form-label">Provincia:</label>
                    <input type="text" class="form-control" id="provincia_e" name="provincia" value="' . $row['provincia'] . '">
                </div>
                <div class="col-md-3 mb-4">
                    <label for="telefono_e" class="form-label">Teléfono:</label>
                    <input type="text" class="form-control" id="telefono_e" name="telefono" value="' . $row['telefono'] . '">
                </div>
                <div class="col-md-3 mb-4">
                    <label for="fax_e" class="form-label">Email:</label>
                    <input type="text" class="form-control" id="fax_e" name="fax" value="' . $row['email_deleg'] . '">
                </div>
            </div>
            <div class="row mt-3 mb-3">
                <div class="col-md-3 mb-3">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <b>ACTIVO: </b>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="activo" id="activo_e" value="s" ' . $checkActivoS . '>
                            <label class="form-check-label" for="activo_e">
                                Si
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="activo" id="activo_e" value="n" ' . $checkActivoN . '>
                            <label class="form-check-label" for="activo_e">
                                No
                            </label>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="banco_e" class="form-label">Cuenta banco:</label>
                    <input type="text" class="form-control" id="banco_e" name="banco" value="' . $row['banco'] . '">
                </div>
                <div class="col-md-3 mb-3">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="avisos_e" class="form-label">Aviso:</label>
                    <textarea class="form-control" id="avisos_e" name="avisos" rows="3">' . $row['avisos'] . '</textarea>
                </div>
                <div class="col-md-6">
                    <label for="obs_e" class="form-label">Observaciones:</label>
                    <textarea class="form-control" id="obs_e" name="obs" rows="3">' . $row['obs'] . '</textarea>
                </div>
            </div>
        </div>
        <div class="tab-pane fade p-3" id="contactos_e" role="tabpanel" aria-labelledby="contactos-tab">
                <div class="p-3">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="nombre_contacto_e" class="form-label">Nombre:</label>
                            <input type="text" class="form-control" id="nombre_contacto_e">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="telefono_contacto_e" class="form-label">Teléfono:</label>
                            <input type="text" class="form-control" id="telefono_contacto_e">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="email_contacto_e" class="form-label">Email:</label>
                            <input type="text" class="form-control" id="email_contacto_e">
                        </div>
                        <div class="col-md-2 mb-3" style="margin-top: 2.0rem !important;">
                            <button class="btn btn-primary" onclick="addContacto(event, false)"><i class="fa fa-plus"></i>
                            </button>
                        </div>
                        <div class="col-md-12 mb-5">
                            <div>
                                <table class="table">
                                    <thead>
                                    <tr>
                                        <th scope="col">Nombre</th>
                                        <th scope="col">Teléfono</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Acciones</th>
                                    </tr>
                                    </thead>
                                    <tbody id="div_contactos_e"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
        </div>
        <div class="tab-pane fade p-3" id="documentacion_proveedor_e" role="tabpanel" aria-labelledby="documentacion-proveedor-tab">
            ' . $tabDocumentacion . '
        </div>
    </div>
</form>';

echo json_encode(['htmlContent' => $htmlContent, 'contactos' => $arrayContactos]);
?>
