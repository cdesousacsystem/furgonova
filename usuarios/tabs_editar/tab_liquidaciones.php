<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0">Liquidaciones</h6>
    <button type="button" class="btn btn-primary btn-sm" onclick="crearNominaUsuario()">
        <i class="fa-solid fa-plus"></i>&nbsp;Anadir
    </button>
</div>

<input type="hidden" id="nomina_nombre_usuario" value="<?php echo htmlspecialchars($row['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" id="nomina_dni_usuario" value="<?php echo htmlspecialchars($row['nif'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<div class="table-responsive">
    <table class="table table-sm table-striped align-middle">
        <thead>
        <tr>
            <th style="min-width: 135px;">Fecha</th>
            <th style="min-width: 115px;">Mes</th>
            <th style="min-width: 180px;">Nombre</th>
            <th style="min-width: 115px;">DNI</th>
            <th style="min-width: 130px;">Salario + extras</th>
            <th style="min-width: 140px;">SS trabajador</th>
            <th style="min-width: 90px;">IRPF %</th>
            <th style="min-width: 110px;">IRPF valor</th>
            <th style="min-width: 120px;">Total deducir</th>
            <th style="min-width: 130px;">Liquido percibido</th>
            <th style="min-width: 130px;">SS empresa</th>
            <th style="min-width: 110px;">Total SS</th>
            <th style="min-width: 140px;">Coste empresa</th>
            <th style="min-width: 95px;">Acciones</th>
        </tr>
        </thead>
        <tbody id="tbody_nominas_usuario"></tbody>
    </table>
</div>
