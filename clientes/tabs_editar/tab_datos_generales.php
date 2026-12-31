<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php: usa $row y h().
require_once __DIR__ . "/../../includes/fotos_identidad.php";
$movilWhatsapp = preg_replace('/\D/', '', $row['movil']);
if (strlen($movilWhatsapp) === 9) {
    $movilWhatsapp = '34' . $movilWhatsapp; // móvil español sin prefijo
}
?>
<div class="row mb-3">
    <div class="col-md-4 mb-1">
        <label for="nombre_e" class="form-label">Nombre o razón social<span class="required">*</span>:</label>
        <input type="text" class="form-control form-control-sm" id="nombre_e" name="nombre" maxlength="100"
               value="<?= h($row['nombre']) ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="apellidos_e" class="form-label">Apellidos:</label>
        <input type="text" class="form-control form-control-sm" id="apellidos_e" name="apellidos" maxlength="100"
               value="<?= h($row['apellidos']) ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="select-tipo_e" class="form-label">Tipo:</label>
        <select class="form-select form-select-sm" id="select-tipo_e" name="tipo_cliente" data-placeholder="Elija un tipo">
        </select>
    </div>
    <div class="col-md-2 mb-1">
        <label for="fecha_alta_e" class="form-label">Fecha alta:</label>
        <input type="date" class="form-control form-control-sm" id="fecha_alta_e" name="fecha_alta"
               value="<?= h($row['fecha']) ?>">
    </div>

    <div class="col-md-2 mb-1">
        <label for="tipo_documento_e" class="form-label">Tipo documento:</label>
        <select class="form-select form-select-sm" id="tipo_documento_e" name="tipo_documento"
                onchange="actualizarFotosIdentidad('#fotos_identidad_ficha', this.value, true)">
            <?php foreach (TIPOS_DOCUMENTO_CLIENTE as $tipoDocumento): ?>
                <option value="<?= $tipoDocumento ?>" <?= $row['tipo_documento'] === $tipoDocumento ? 'selected' : '' ?>><?= $tipoDocumento ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 mb-1">
        <label for="nif_e" class="form-label">Nº documento:</label>
        <input type="text" class="form-control form-control-sm" id="nif_e" name="nif" maxlength="15"
               value="<?= h($row['cif']) ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="nacionalidad_e" class="form-label">Nacionalidad:</label>
        <input type="text" class="form-control form-control-sm" id="nacionalidad_e" name="nacionalidad" maxlength="60"
               list="lista_nacionalidades" placeholder="Española" value="<?= h($row['nacionalidad']) ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="fecha_nacimiento_e" class="form-label">Fecha de nacimiento:</label>
        <input type="date" class="form-control form-control-sm" id="fecha_nacimiento_e" name="fecha_nacimiento"
               onchange="calcularEdad(this.value, false)" value="<?= h($row['fecha_nacimiento'] ?? '') ?>">
    </div>
    <div class="col-md-1 mb-1">
        <label for="edad_e" class="form-label">Edad:</label>
        <input type="text" class="form-control form-control-sm" id="edad_e" readonly
               value="<?= $row['fecha_nacimiento'] ? h(aniosDesde($row['fecha_nacimiento'])) : '' ?>">
    </div>
    <div class="col-md-3 mb-1 mt-4">
        <input type="hidden" name="bloquear_ventas" value="">
        <input class="form-check-input" type="checkbox" id="bloquear_ventas_e" name="bloquear_ventas"
               value="s" <?= $row['bloquear_ventas'] === 's' ? 'checked' : '' ?>>
        <label class="form-check-label" for="bloquear_ventas_e" title="No se le podrán hacer nuevas reservas">
            Bloquear reservas
        </label>
    </div>

    <div class="col-md-4 mb-1">
        <label for="direccion_e" class="form-label">Dirección:</label>
        <input type="text" class="form-control form-control-sm" id="direccion_e" name="direccion" maxlength="100"
               value="<?= h($row['direccion']) ?>">
    </div>
    <div class="col-md-1 mb-1">
        <label for="cp_e" class="form-label">CP:</label>
        <input type="text" class="form-control form-control-sm" id="cp_e" name="cp" maxlength="6" value="<?= h($row['cp']) ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="poblacion_e" class="form-label">Población:</label>
        <input type="text" class="form-control form-control-sm" id="poblacion_e" name="poblacion" maxlength="100"
               value="<?= h($row['poblacion']) ?>">
    </div>
    <div class="col-md-3 mb-1">
        <label for="provincia_e" class="form-label">Provincia:</label>
        <input type="text" class="form-control form-control-sm" id="provincia_e" name="provincia" maxlength="100"
               value="<?= h($row['provincia']) ?>">
    </div>

    <div class="col-md-2 mb-1">
        <label for="telefono_e" class="form-label">Teléfono:</label>
        <input type="text" class="form-control form-control-sm" id="telefono_e" name="telefono"
               value="<?= h($row['telefono']) ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="movil_e" class="form-label">Móvil:</label>
        <?php if ($movilWhatsapp !== ''): ?>
            <a title="Abrir WhatsApp" href="https://wa.me/<?= h($movilWhatsapp) ?>" target="_blank" rel="noopener">
                <img src="img/whatsapp.jpg" width="20" alt="WhatsApp">
            </a>
        <?php endif; ?>
        <input type="text" class="form-control form-control-sm" id="movil_e" name="movil" value="<?= h($row['movil']) ?>">
    </div>
    <div class="col-md-4 mb-1">
        <label for="email_e" class="form-label">Email:</label>
        <input type="email" class="form-control form-control-sm" id="email_e" name="email" value="<?= h($row['email']) ?>">
    </div>
    <div class="col-md-2 mb-1">
        <label for="select_preferencia_contacto_e" class="form-label">Preferencia de contacto:</label>
        <select class="form-select form-select-sm" id="select_preferencia_contacto_e" name="preferencia_contacto" data-placeholder="Seleccione una preferencia">
        </select>
    </div>
    <div class="col-md-2 mb-1">
        <label for="select_fuente_captacion_e" class="form-label">Fuente de captación:</label>
        <select class="form-select form-select-sm" id="select_fuente_captacion_e" name="fuente_captacion" data-placeholder="Seleccione una fuente">
        </select>
    </div>

    <div class="col-md-6 mb-1">
        <label for="avisos_e" class="form-label">Aviso (se muestra al abrir la ficha):</label>
        <textarea class="form-control form-control-sm" id="avisos_e" name="avisos" rows="3" maxlength="255"><?= h($row['avisos']) ?></textarea>
    </div>
    <div class="col-md-6 mb-1">
        <label for="obs_e" class="form-label">Observaciones:</label>
        <textarea class="form-control form-control-sm" id="obs_e" name="obs" rows="3"><?= h($row['obs']) ?></textarea>
    </div>

    <?php
    $fotosCliente = fotosIdentidadExistentes((int)$row['codigo_cliente']);
    $fotosFaltan = array_filter(fotosIdentidadRequeridas((string)$row['tipo_documento']), fn($clave) => empty($fotosCliente[$clave]));
    ?>
    <div class="col-md-12 mt-2" id="fotos_identidad_ficha">
        <div class="border rounded p-2">
            <div class="fw-bold small mb-1">
                <i class="fa-solid fa-id-card"></i> Fotos del documento y del carné de conducir
                <span class="badge bg-warning text-dark ms-1 aviso-fotos-faltan<?= $fotosFaltan ? '' : ' d-none' ?>">Faltan fotos</span>
            </div>
            <div class="small text-muted mb-2">Se guardan al pulsar Guardar. Si el cliente es una empresa (CIF), las fotos se piden a cada conductor.</div>
            <?= fotosIdentidadCampos('ficha_foto_', 'foto_', $fotosCliente, 'clientes/acciones/ver_foto_identidad.php?id_cliente=' . (int)$row['codigo_cliente']) ?>
        </div>
    </div>
</div>
