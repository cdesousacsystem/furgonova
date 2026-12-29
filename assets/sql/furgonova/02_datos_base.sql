-- Furgonova: datos iniciales (empresa, administrador y catálogos de entorno)
SET NAMES utf8;

-- Empresa (fila única que usa toda la aplicación: id_general = 1)
INSERT IGNORE INTO `generales` (`id_general`, `ejercicio`, `nombre_comercial`, `nombre_fiscal`, `pais`, `session_iva`)
VALUES (1, YEAR(CURDATE()), 'FURGONOVA', 'FURGONOVA', 'España', '21');

-- Rol administrador: el permiso 1 (administracion) concede todos los demás
INSERT IGNORE INTO `roles` (`id`, `nombre`, `descripcion`) VALUES
(1, 'Administrador', 'Control total de la aplicación'),
(2, 'Oficina', 'Gestión de clientes, reservas y flota'),
(3, 'Taller', 'Gestión de mantenimientos de la flota');
INSERT IGNORE INTO `roles_permisos` (`rol_id`, `permiso_id`) VALUES (1, 1);

-- Usuario administrador inicial. Cambiar la contraseña tras el primer acceso.
INSERT IGNORE INTO `usuarios` (`id_usuario`, `nombre`, `user`, `clave`, `activo`, `admin`, `id_rol`, `color`)
VALUES (1, 'Administrador', 'admin', '$2y$10$Zkc447hDO2I/ter8pd5JpunlVX.G0tJs9d7vWUQbhDGkoZIyY4J7G', 's', 's', 1, '#1f6feb');

-- Tipos de IVA
INSERT IGNORE INTO `tipos_iva` (`id_iva`, `descripcion`, `valor`, `recargo`) VALUES
(1, 'IVA general 21%', 21.00, 5.20),
(2, 'IVA reducido 10%', 10.00, 1.40),
(3, 'IVA superreducido 4%', 4.00, 0.50),
(4, 'Exento 0%', 0.00, 0.00);

-- Tipos de cliente
INSERT IGNORE INTO `tipos_cliente` (`id_tipo_cliente`, `nombre`, `descripcion`) VALUES
(1, 'PARTICULAR', ''),
(2, 'EMPRESA', ''),
(3, 'AUTÓNOMO', '');

-- Motivos de cancelación de reservas
INSERT IGNORE INTO `motivos_cancelacion` (`id`, `descripcion`) VALUES
(1, 'CANCELADA POR EL CLIENTE CON ANTELACIÓN'),
(2, 'CANCELADA POR EL CLIENTE EL MISMO DÍA'),
(3, 'NO SE PRESENTA A LA RECOGIDA'),
(4, 'VEHÍCULO NO DISPONIBLE (AVERÍA)'),
(5, 'DOCUMENTACIÓN DEL CONDUCTOR NO VÁLIDA'),
(6, 'ABIERTA POR ERROR');

-- Preferencias de contacto
INSERT IGNORE INTO `preferencias_contacto` (`id`, `descripcion`) VALUES
(1, 'WHATSAPP'),
(2, 'TELÉFONO'),
(3, 'EMAIL');

-- Fuentes de captación
INSERT IGNORE INTO `fuentes_captacion` (`id`, `descripcion`) VALUES
(1, 'REDES SOCIALES'),
(2, 'BUSCADOR / WEB'),
(3, 'PLATAFORMA DE ALQUILER'),
(4, 'RECOMENDACIÓN'),
(5, 'CLIENTE HABITUAL'),
(6, 'CAMPAÑA DE PUBLICIDAD');

-- Festivos nacionales 2027 (añadir los autonómicos y locales desde Personal > Festivos)
INSERT IGNORE INTO `festivos` (`id`, `nombre`, `fecha`, `tipo`) VALUES
(1, 'Año Nuevo', '2027-01-01', 'nacional'),
(2, 'Epifanía del Señor', '2027-01-06', 'nacional'),
(3, 'Viernes Santo', '2027-03-26', 'nacional'),
(4, 'Fiesta del Trabajo', '2027-05-01', 'nacional'),
(5, 'Asunción de la Virgen', '2027-08-15', 'nacional'),
(6, 'Fiesta Nacional de España', '2027-10-12', 'nacional'),
(7, 'Todos los Santos', '2027-11-01', 'nacional'),
(8, 'Día de la Constitución', '2027-12-06', 'nacional'),
(9, 'Inmaculada Concepción', '2027-12-08', 'nacional'),
(10, 'Navidad', '2027-12-25', 'nacional');
