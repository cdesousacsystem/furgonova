<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
$_SESSION['csrf_pagos_cliente'] = $_SESSION['csrf_pagos_cliente'] ?? bin2hex(random_bytes(32));
?>
<div class="d-flex flex-wrap gap-3 mb-2 fw-semibold p-1">
    <span class="text-danger">Previstos</span>
    <span class="text-primary">Realizados</span>
    <span class="text-success">Anticipados</span>
    <span class="text-secondary">Anulados</span>
</div>
<div class="table-responsive">
    <p id="error_pagos_cliente" class="text-danger" role="alert" hidden></p>
    <table class="table table-sm table-striped align-middle w-100" id="tabla_pagos_cliente"
           data-cliente="<?= (int)$idCliente ?>" data-csrf="<?= htmlspecialchars($_SESSION['csrf_pagos_cliente'], ENT_QUOTES, 'UTF-8') ?>">
        <thead>
            <tr>
                <th scope="col">Número</th>
                <th scope="col">Fecha</th>
                <th scope="col">Código</th>
                <th scope="col">Descripción</th>
                <th scope="col">Piezas</th>
                <th scope="col">Colaborador</th>
                <th scope="col">Actos</th>
                <th scope="col">Debe</th>
                <th scope="col">Paga</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
    </table>
</div>
<div class="d-flex flex-wrap justify-content-end align-items-center gap-3 mt-2 fw-semibold p-2" aria-live="polite">
    <span class="text-danger">Total debe <span id="total_debe_pagos_cliente">0,00 €</span></span>
    <span class="text-success">Total paga <span id="total_paga_pagos_cliente">0,00 €</span></span>
    <span class="text-primary" id="saldo_favor_pagos_cliente" hidden>Saldo a favor <span>0,00 €</span></span>
    <button type="button" class="btn btn-sm btn-outline-primary" id="aplicar_descuento_cliente" hidden disabled>Aplicar descuento</button>
    <button type="button" class="btn btn-sm btn-primary" id="cobrar_anticipo_cliente" hidden disabled>Cobrar Anticipo</button>
</div>
