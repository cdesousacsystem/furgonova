# Base de datos de Furgonova

Scripts para crear la BD desde cero. Se ejecutan **en este orden**:

| Script | Contenido |
|---|---|
| `00_estructura.sql` | Estructura de las tablas que usa la aplicación (sin datos). |
| `01_datos_referencia.sql` | Provincias, municipios y formas de pago (códigos Facturae). |
| `02_datos_base.sql` | Empresa (`generales`), roles, usuario `admin` y catálogos de entorno. |
| `03_permisos.sql` | Permisos de la aplicación. |
| `04_tablas_transitorias.sql` | Tablas de la clínica que el código heredado todavía consulta. Se crean vacías y se eliminarán al limpiar ese código (Fases 4 y 5). |
| `05_clientes.sql` | Fase 1: `clientes` a InnoDB/utf8 con tipo de documento y nacionalidad, tabla `clientes_conductores` y sus permisos. Retira tablas y permisos que ya no se usan. |
| `06_flota.sql` | Fase 2: `tipos_vehiculo` (con 4 tipos de partida), `vehiculos` y permisos del menú Flota. |
| `07_mantenimiento.sql` | Fase 3: `tipos_mantenimiento` (con 6 tipos de partida, entre ellos la ITV), `mantenimientos` y permisos del grupo Mantenimiento. |
| `08_reservas.sql` | Fase 4: `reservas` (cliente, conductor, vehículo, fechas, precio, fianza, km y combustible a la salida y a la vuelta) y permisos del menú Reservas. |
| `09_quitar_carga_vehiculos.sql` | Quita de `vehiculos` la carga útil y el volumen de carga, y los m³ de las descripciones de serie de los tipos. |
| `10_tarifas_extras.sql` | Fase 5a: km incluidos por día, precio del km de más, del litro de combustible y capacidad del depósito en `tipos_vehiculo` (y su copia en `reservas`), catálogo `extras_alquiler` (con 5 de partida), `reservas_extras` y permisos de Extras de alquiler. |
| `11_presupuestos_alquiler.sql` | Fase 5d: `presupuestos_alquiler` y sus líneas (alquiler, extras y líneas libres con descuento e IVA), `reservas_cargos` (otros cargos de la reserva) con `reservas.total_cargos`, y el permiso del submenú Presupuestos. |
| `12_presupuestos_sin_cliente.sql` | Presupuestos sin cliente: `presupuestos_alquiler.codigo_cliente` admite NULL y se añaden los datos de contacto (`contacto_nombre`, `contacto_telefono`, `contacto_email`). |
| `13_presupuestos_envio_email.sql` | Envío del presupuesto en PDF por email: `presupuestos_alquiler.fecha_envio` y `email_envio` (último envío). |
| `14_calendarios.sql` | Permisos del Calendario de tareas (Inicio) y del Calendario de la flota (Flota). |

Las fases siguientes añadirán sus scripts con números correlativos (`15_…`). Los scripts de fase (`05` en adelante) también se pueden ejecutar sobre una BD ya instalada para actualizarla.

## Instalación

```sh
mysql -uroot -p -e "CREATE DATABASE furgonova CHARACTER SET utf8 COLLATE utf8_general_ci;"
for f in [0-9][0-9]_*.sql; do
  mysql -uroot -p --default-character-set=utf8 furgonova < "$f"
done
```

Los scripts usan `CREATE TABLE IF NOT EXISTS` e `INSERT IGNORE`: volver a ejecutarlos no borra datos.

Después, copiar `includes/config.example.php` a `includes/config.php` y rellenar la conexión.

## Requisitos del servidor

- El código heredado inserta cadenas vacías en columnas numéricas y omite columnas `NOT NULL`:
  necesita **`sql_mode` vacío** (como el MySQL 5.7 de desarrollo). Con el modo estricto fallarán altas y ediciones.
- El usuario inicial es `admin`. Cambiar su contraseña tras el primer acceso (Personal > Usuarios).
