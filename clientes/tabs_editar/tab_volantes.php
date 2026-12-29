<?php require_once __DIR__ . '/../../includes/auth_ajax.php'; ?><div class="d-flex justify-content-end mb-2">
    <button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('volantes', this)">
        <i class="fa-solid fa-rotate"></i> Actualizar
    </button>
</div>
<div class="row">
    <div class="col-md-12">
        <div style="overflow: auto;max-height: 500px;">
            <table class="table">
                <!-- ponemos el head flotante para que siga con el scrooll -->
                <thead style="position: sticky; top: 0; background-color: #bdbdbdce;z-index: 1;">
                <tr>
                    <th scope="col" style="background-color: #bdbdbdce;">Volante</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Caducidad</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Compañía</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Tratamiento</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Totales</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Gastadas</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Sesiones Restantes</th>
                    <th scope="col" style="background-color: #bdbdbdce;">Facturado</th>
                </tr>
                </thead>
                <tbody id="div_volantes" style="border: 1px solid #afafafff;"></tbody>
            </table>
        </div>
    </div>
</div>
