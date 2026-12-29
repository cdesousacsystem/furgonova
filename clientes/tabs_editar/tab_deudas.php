<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="row g-2">
    <div class="col-md-4">
        <div class="border rounded p-3 bg-light">
            <div class="text-muted small">Total adeudado</div>
            <div class="fs-4 fw-bold" id="deuda_total_adeudado_e">0,00 €</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="border rounded p-3 bg-light">
            <div class="text-muted small">Pagos realizados</div>
            <div class="fs-4 fw-bold text-success" id="deuda_pagos_realizados_e">0,00 €</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="border rounded p-3 bg-light">
            <div class="text-muted small">Pagos pendientes</div>
            <div class="fs-4 fw-bold text-danger" id="deuda_pagos_pendientes_e">0,00 €</div>
        </div>
    </div>

    <div class="col-md-12 mt-2">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0">Origen de la deuda</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('deudas', this)">
                <i class="fa fa-rotate"></i> Actualizar
            </button>
        </div>
        <div class="row g-2 mb-2">
            <div class="col-md-3">
                <label for="deuda_fecha_inicio_e" class="form-label mb-1">Fecha inicio</label>
                <input type="date" class="form-control form-control-sm" id="deuda_fecha_inicio_e" onchange="cargarDeudasPaciente()">
            </div>
            <div class="col-md-3">
                <label for="deuda_fecha_fin_e" class="form-label mb-1">Fecha fin</label>
                <input type="date" class="form-control form-control-sm" id="deuda_fecha_fin_e" onchange="cargarDeudasPaciente()">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" class="btn btn-sm btn-outline-secondary w-100" onclick="limpiarFiltrosDeudasPaciente()">
                    Limpiar
                </button>
            </div>
        </div>
        <div id="div_deudas_paciente" class="border" style="overflow:auto; max-height:400px;"></div>
    </div>
</div>
