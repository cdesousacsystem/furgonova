<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><form enctype="multipart/form-data" id="form_crear_festivo">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-4">
                <label for="nombre" class="form-label">Nombre:</label>
                <input type="text" class="form-control" id="nombre" name="nombre">
            </div>
            <div class="col-md-4">
                <label for="fecha" class="form-label">Fecha <span class="required">* </span>:</label>
                <input type="date" class="form-control" id="fecha" name="fecha">
            </div>
            <div class="col-md-4">
                <label for="select-tipo" class="form-label">Tipo:</label>
                <select class="form-select" id="select-tipo" name="tipo">
                    <option value="nacional">Nacional</option>
                    <option value="local">Local</option>
                    <option value="autonomico">Autonómico</option>
                </select>
            </div>
        </div>
    </div>
</form>