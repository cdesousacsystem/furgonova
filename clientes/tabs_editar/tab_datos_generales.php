<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="row mb-3">
    <div class="col-md-4 mb-1">
        <label for="nombre" class="form-label">Nombre: <span
                class="required">* </span>:</label>
        <input type="text" class="form-control form-control-sm" id="nombre_e" name="nombre"
               value="<?php echo $row['nombre']; ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="apellidos" class="form-label">Apellidos:</label>
        <input type="text" class="form-control form-control-sm" id="apellidos_e" name="apellidos"
               value="<?php echo $row['apellidos']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="nif_e" class="form-label">NIF:</label>
        <input type="text" class="form-control form-control-sm" id="nif_e" name="nif" value="<?php echo $row['cif']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="select-tipo_e" class="form-label">Tipo:</label>
        <select class="form-select form-select-sm" id="select-tipo_e" name="tipo_cliente" data-placeholder="Elija un tipo">
        </select>
    </div>
    <div class="col-md-1 mb-1">
        <label for="cp_e" class="form-label">CP:</label>
        <input type="text" class="form-control form-control-sm" id="cp_e" name="cp" value="<?php echo $row['cp']; ?>">
    </div>
    <div class="col-md-3 mb-1">
        <label for="provincia_e" class="form-label">Provincia:</label>
        <input type="text" class="form-control form-control-sm" id="provincia_e" name="provincia"
               value="<?php echo $row['provincia']; ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="poblacion_e" class="form-label">Población:</label>
        <input type="text" class="form-control form-control-sm" id="poblacion_e" name="poblacion"
               value="<?php echo $row['poblacion']; ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="direccion_e" class="form-label">Dirección:</label>
        <input type="text" class="form-control form-control-sm" id="direccion_e" name="direccion"
               value="<?php echo $row['direccion']; ?>">
    </div>
    
    
    <div class="col-md-2 mb-1">
        <label for="telefono_e" class="form-label">Teléfono:</label>
        <input type="text" class="form-control form-control-sm" id="telefono_e" name="telefono"
               value="<?php echo $row['telefono']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="movil_e" class="form-label">Móvil:</label>
        <a title="Mensaje" href="#" onclick="window.open('citas/body_elegir_plantilla_whatsapp.php?telefono=<?php echo preg_replace('/\D/', '', $row['movil']); ?>', '_blank', 'width=650,height=100'); return false;">
            <img src="img/whatsapp.jpg" width="20px">
        </a>
        <input type="text" class="form-control form-control-sm" id="movil_e" name="movil"
               value="<?php echo $row['movil']; ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="email_e" class="form-label">Email:</label>
        <input type="text" class="form-control form-control-sm" id="email_e" name="email" value="<?php echo $row['email']; ?>">
    </div>
    <div class="col-md-2 mb-1" style="padding-right: 2px;">
        <label for="fecha_alta" class="form-label">Fecha alta:</label>
        <input type="date" class="form-control form-control-sm" id="fecha_alta" name="fecha_alta"
               value="<?php echo $row['fecha']; ?>">
    </div>
    <div class="col-md-2 mb-1 mt-4">
            <input class="form-check-input" type="checkbox" id="bloquear_ventas_e" name="bloquear_ventas"
                   value="s" <?php if ($row['bloquear_ventas'] == 's') { echo "checked"; }?>>
            <label class="form-check-label" for="bloquear_ventas_e">
                Bloq. ventas
            </label>
    </div>
    <div class="col-md-4 mb-1">
        <label for="select_preferencia_contacto_e" class="form-label">Preferencia de contacto:</label>
        <select class="form-select form-select-sm" id="select_preferencia_contacto_e" name="preferencia_contacto" data-placeholder="Seleccione una preferencia de contacto">
        </select>
    </div>
    <div class="col-md-4 mb-1">
        <label for="select_fuente_captacion_e" class="form-label">Fuente de captación:</label>
        <select class="form-select form-select-sm" id="select_fuente_captacion_e" name="fuente_captacion" data-placeholder="Seleccione una fuente de captación">
        </select>
    </div>
    <div class="col-md-2 mb-1">
        <label for="fecha_nacimiento_e" class="form-label">Fecha de nacimiento:</label>
        <input type="date" class="form-control form-control-sm" id="fecha_nacimiento_e" name="fecha_nacimiento" onchange="calcularEdad(this.value, false)" value="<?php echo $row['fecha_nacimiento']; ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="edad_e" class="form-label">Edad:</label>
        <input type="number" class="form-control form-control-sm" id="edad_e" name="edad" min="0" value="<?php echo $row['edad']; ?>">
    </div>
    <div class="col-md-6 mb-1">
        <label for="avisos_e" class="form-label">Aviso:</label>
        <textarea class="form-control form-control-sm" id="avisos_e" name="avisos" rows="3"><?php echo $row['avisos']; ?></textarea>
    </div>
    <div class="col-md-6 mb-1">
        <label for="obs_e" class="form-label">Observaciones:</label>
        <textarea class="form-control form-control-sm" id="obs_e" name="obs" rows="3"><?php echo $row['obs']; ?></textarea>
    </div>  
    <div class="col-md-2 mb-1">
        <label for="total_adeudado_e" class="form-label">Total adeudado:</label>
        <input type="text" class="form-control form-control-sm" id="total_adeudado_e" name="total_adeudado" value="<?php echo number_format($row['total_adeudado'], 2, ',', '.'); ?>" readonly>
    </div> 
    <div class="col-md-2 mb-1">
        <label for="pagos_realizados_e" class="form-label">Pagos realizados:</label>
        <input type="text" class="form-control form-control-sm" id="pagos_realizados_e" name="pagos_realizados" value="<?php echo number_format($row['pagos_realizados'], 2, ',', '.'); ?>" readonly>
    </div>
    <div class="col-md-2 mb-1">
        <label for="pagos_pendientes_e" class="form-label">Pagos pendientes:</label>
        <input type="text" class="form-control form-control-sm" id="pagos_pendientes_e" name="pagos_pendientes" value="<?php echo number_format($row['pagos_pendientes'], 2, ',', '.'); ?>" readonly>
    </div>
    <div class="col-md-2 mb-1">
        <button type="button" class="btn btn-sm btn-primary mt-4" id="btn_ver_pagos_realizados" onclick="$('#deudas-tab').tab('show'); cargarDeudasPaciente();"><i class="fa fa-dollar"></i> Ver deudas</button>
    </div>
</div>
