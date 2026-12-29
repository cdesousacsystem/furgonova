<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php: usa $row, $formasPago y h().
?>
<div class="row mb-3">
    <div class="col-md-4 mb-3">
        <label for="forma_pago_e" class="form-label">Forma de pago:</label>
        <select class="form-select form-select-sm" id="forma_pago_e" name="forma_pago">
            <option value="">SIN ASIGNAR</option>
            <?php foreach ($formasPago as $formaPago): ?>
                <option value="<?= h($formaPago['forma_pago']) ?>" <?= $formaPago['forma_pago'] === $row['forma_pago'] ? 'selected' : '' ?>>
                    <?= h($formaPago['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <label for="iban_e" class="form-label">IBAN:</label>
        <input type="text" class="form-control form-control-sm" id="iban_e" name="iban" maxlength="42"
               placeholder="ES00 0000 0000 0000 0000 0000" value="<?= h(trim(chunk_split($row['cc'], 4, ' '))) ?>">
    </div>
    <div class="col-md-4 mb-3">
        <label for="nom_banco_e" class="form-label">Banco:</label>
        <input type="text" class="form-control form-control-sm" id="nom_banco_e" name="nom_banco" maxlength="50"
               value="<?= h($row['banco']) ?>">
    </div>
</div>
