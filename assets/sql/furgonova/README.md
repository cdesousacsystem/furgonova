# Base de datos de Furgonova

Scripts para crear la BD desde cero. Se ejecutan **en este orden**:

| Script | Contenido |
|---|---|
| `00_estructura.sql` | Estructura de las tablas que usa la aplicación (sin datos). |
| `01_datos_referencia.sql` | Provincias, municipios y formas de pago (códigos Facturae). |
| `02_datos_base.sql` | Empresa (`generales`), roles, usuario `admin` y catálogos de entorno. |
| `03_permisos.sql` | Permisos de la aplicación. |
| `04_tablas_transitorias.sql` | Tablas de la clínica que el código heredado todavía consulta. Se crean vacías y se eliminarán al limpiar ese código (Fases 1 y 5). |

Las fases siguientes añadirán sus scripts con números correlativos (`05_…`).

## Instalación

```sh
mysql -uroot -p -e "CREATE DATABASE furgonova CHARACTER SET utf8 COLLATE utf8_general_ci;"
for f in 00_estructura.sql 01_datos_referencia.sql 02_datos_base.sql 03_permisos.sql 04_tablas_transitorias.sql; do
  mysql -uroot -p --default-character-set=utf8 furgonova < "$f"
done
```

Los scripts usan `CREATE TABLE IF NOT EXISTS` e `INSERT IGNORE`: volver a ejecutarlos no borra datos.

Después, copiar `includes/config.example.php` a `includes/config.php` y rellenar la conexión.

## Requisitos del servidor

- El código heredado inserta cadenas vacías en columnas numéricas y omite columnas `NOT NULL`:
  necesita **`sql_mode` vacío** (como el MySQL 5.7 de desarrollo). Con el modo estricto fallarán altas y ediciones.
- El usuario inicial es `admin`. Cambiar su contraseña tras el primer acceso (Personal > Usuarios).
