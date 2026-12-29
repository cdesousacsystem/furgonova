<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
// Incluido desde clientes/body_editar_cliente.php. Carpetas de clientes/documentacion/<id>/
// (al abrirla por primera vez se crean DNI, CARNET y CONTRATOS).
$ayudaDocumentacion = 'DNI o pasaporte, carnés de conducir de los conductores y contratos firmados.';
include __DIR__ . '/../../includes/tab_documentacion.php';
