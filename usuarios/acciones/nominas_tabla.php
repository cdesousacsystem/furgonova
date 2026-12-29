<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
function asegurarTablaNominasUsuarios(mysqli $conex)
{
    $sql = "CREATE TABLE IF NOT EXISTS nominas_usuarios (
        id INT(11) NOT NULL AUTO_INCREMENT,
        id_usuario INT(11) NOT NULL,
        fecha DATE NOT NULL,
        mes VARCHAR(7) NOT NULL,
        nombre VARCHAR(255) NOT NULL,
        dni VARCHAR(50) NOT NULL,
        salario_base_extras DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        aportaciones_ss_trabajador DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        irpf_porcentaje DECIMAL(5,2) NOT NULL DEFAULT 0.00,
        irpf_valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_deducir DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        liquido_percibido DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        aportacion_ss_empresa DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_ss DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_coste_empresa DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        actualizado_en TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_nominas_usuarios_usuario (id_usuario),
        KEY idx_nominas_usuarios_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci";

    return mysqli_query($conex, $sql);
}
