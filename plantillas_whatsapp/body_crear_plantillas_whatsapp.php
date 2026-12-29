<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><form enctype="multipart/form-data" id="form_crear_plantilla_whatsapp">
    <div class="card p-3">
        <div class="row">
            <div class="col-md-12">
                <label for="nombre" class="form-label">Nombre:</label>
                <input type="text" class="form-control" id="nombre" name="nombre">
            </div>
            <div class="col-md-12">
                <label for="mensaje" class="form-label">Mensaje:</label>
                <textarea class="form-control" id="mensaje" name="mensaje" rows="3"></textarea>
            </div>
        </div>
    </div>
</form>