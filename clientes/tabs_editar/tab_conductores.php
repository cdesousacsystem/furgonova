<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php.
require_once __DIR__ . "/../../includes/fotos_identidad.php";
// Los campos del formulario de conductor NO llevan "name": están dentro de
// #form_editar_cliente y no deben enviarse al guardar el cliente. El JS
// (clientes/conductores.js) los recoge por id.
$puedeCrearConductor = comprobarPermiso('crear_conductor-cliente');
$puedeEditarConductor = comprobarPermiso('editar_conductor-cliente');
?>
<div id="panel_conductores"
     data-puede-crear="<?= $puedeCrearConductor ? '1' : '0' ?>"
     data-puede-editar="<?= $puedeEditarConductor ? '1' : '0' ?>"
     data-puede-borrar="<?= comprobarPermiso('borrar_conductor-cliente') ? '1' : '0' ?>">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="small text-muted">
            Personas autorizadas a conducir los vehículos que alquile este cliente. El conductor principal se propone por defecto en las reservas.
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="cargarConductores()" title="Actualizar">
                <i class="fa-solid fa-rotate"></i>
            </button>
            <?php if ($puedeCrearConductor): ?>
                <button type="button" class="btn btn-sm btn-success" onclick="nuevoConductor()">
                    <i class="fa-solid fa-plus"></i> Nuevo conductor
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-3 d-none" id="card_conductor">
        <div class="card-header py-1 d-flex justify-content-between align-items-center">
            <strong id="titulo_conductor">Nuevo conductor</strong>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copiarClienteAConductor()"
                    title="Rellena el formulario con los datos generales del cliente">
                <i class="fa-solid fa-user-check"></i> El cliente es el conductor
            </button>
        </div>
        <div class="card-body py-2">
            <input type="hidden" id="conductor_id" value="0">
            <div class="row">
                <div class="col-md-3 mb-1">
                    <label for="conductor_nombre" class="form-label">Nombre<span class="required">*</span>:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_nombre" maxlength="100">
                </div>
                <div class="col-md-3 mb-1">
                    <label for="conductor_apellidos" class="form-label">Apellidos<span class="required">*</span>:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_apellidos" maxlength="100">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_tipo_documento" class="form-label">Tipo documento:</label>
                    <select class="form-select form-select-sm" id="conductor_tipo_documento"
                            onchange="actualizarFotosConductor()">
                        <?php foreach (TIPOS_DOCUMENTO_CONDUCTOR as $tipoDocumento): ?>
                            <option value="<?= $tipoDocumento ?>"><?= $tipoDocumento ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_documento" class="form-label">Nº documento<span class="required">*</span>:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_documento" maxlength="20"
                           onchange="actualizarFotosConductor()">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_nacionalidad" class="form-label">Nacionalidad:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_nacionalidad" maxlength="60"
                           list="lista_nacionalidades" placeholder="Española">
                </div>

                <div class="col-md-2 mb-1">
                    <label for="conductor_fecha_nacimiento" class="form-label">Fecha de nacimiento:</label>
                    <input type="date" class="form-control form-control-sm" id="conductor_fecha_nacimiento">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_telefono" class="form-label">Teléfono:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_telefono" maxlength="30">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="conductor_email" class="form-label">Email:</label>
                    <input type="email" class="form-control form-control-sm" id="conductor_email" maxlength="150">
                </div>
                <div class="col-md-2 mb-1 mt-4">
                    <input class="form-check-input" type="checkbox" id="conductor_principal">
                    <label class="form-check-label" for="conductor_principal">Conductor principal</label>
                </div>
                <div class="col-md-2 mb-1 mt-4">
                    <input class="form-check-input" type="checkbox" id="conductor_activo" checked onchange="actualizarFotosConductor()">
                    <label class="form-check-label" for="conductor_activo">Activo</label>
                </div>

                <div class="col-md-2 mb-1">
                    <label for="conductor_carnet_numero" class="form-label">Nº carné de conducir:</label>
                    <input type="text" class="form-control form-control-sm" id="conductor_carnet_numero" maxlength="30"
                           placeholder="Igual que el DNI si es español">
                </div>
                <div class="col-md-4 mb-1">
                    <label for="conductor_carnet_tipo" class="form-label">Permisos:</label>
                    <select class="form-select form-select-sm" id="conductor_carnet_tipo" multiple data-placeholder="B, C1...">
                        <?php foreach (TIPOS_CARNET as $tipoCarnet): ?>
                            <option value="<?= $tipoCarnet ?>"><?= $tipoCarnet ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_carnet_fecha_expedicion" class="form-label">Expedición carné:</label>
                    <input type="date" class="form-control form-control-sm" id="conductor_carnet_fecha_expedicion">
                </div>
                <div class="col-md-2 mb-1">
                    <label for="conductor_carnet_fecha_caducidad" class="form-label">Caducidad carné:</label>
                    <input type="date" class="form-control form-control-sm" id="conductor_carnet_fecha_caducidad">
                </div>
                <div class="col-md-12 mb-2" id="fotos_identidad_conductor">
                    <div class="border rounded p-2">
                        <div class="fw-bold small mb-1"><i class="fa-solid fa-id-card"></i> Fotos del documento y del carné del conductor</div>
                        <div class="small text-muted mb-2" id="conductor_fotos_ayuda">Foto o PDF de cada cara.</div>
                        <?= fotosIdentidadCampos('conductor_foto_', null) ?>
                    </div>
                </div>
                <div class="col-md-12 mb-1">
                    <label for="conductor_obs" class="form-label">Observaciones:</label>
                    <textarea class="form-control form-control-sm" id="conductor_obs" rows="2"></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-danger" onclick="cerrarFormularioConductor()">
                    <i class="fa-solid fa-xmark"></i> Cancelar
                </button>
                <button type="button" class="btn btn-sm btn-success" id="btn_guardar_conductor" onclick="guardarConductor()">
                    <i class="fa-solid fa-floppy-disk"></i> Guardar conductor
                </button>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" id="tabla_conductores">
            <thead>
            <tr>
                <th>Conductor</th>
                <th>Documento</th>
                <th>Edad</th>
                <th>Carné</th>
                <th>Antigüedad</th>
                <th>Caducidad</th>
                <th>Contacto</th>
                <th>Fotos</th>
                <th class="text-end">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <tr><td colspan="9" class="text-center text-muted">Cargando conductores...</td></tr>
            </tbody>
        </table>
    </div>
</div>
