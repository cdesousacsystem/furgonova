CREATE TABLE IF NOT EXISTS usuarios_horarios_rangos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_horario INT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_usuario_fechas_activo (id_usuario, fecha_inicio, fecha_fin, activo),
    KEY idx_horario (id_horario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
