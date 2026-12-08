# Guía de Instalación y Despliegue — ASISTENCIA QR + PLE

Esta guía describe los pasos verificados para instalar, configurar y desplegar el sistema **ASISTENCIA QR + Plataforma de Lenguas Extranjeras (PLE)** tanto en entorno local Windows (Laragon / XAMPP) como en servidor de producción Linux con Apache.

---

## 1. Requisitos previos del servidor

- **PHP:** 8.0 o superior (recomendado **PHP 8.2+**).
- **Extensiones PHP requeridas:**
  - `pdo_mysql`: Conexión a MySQL / MariaDB mediante PDO.
  - `gd` (con soporte WebP): Procesamiento y optimización a WebP de fotografías de alumnos.
  - `zip`: Generación de libros `.xlsx` con PhpSpreadsheet.
  - `mbstring`: Manejo seguro de cadenas UTF-8.
  - `fileinfo` (`finfo`): Validación real de tipo MIME en archivos subidos (`uploads/`).
  - `xml` y `dom`: Requeridas por `phpoffice/phpspreadsheet`.
- **Base de datos:** MySQL 8.0+ (o MariaDB 10.6+).
- **Servidor web:** Apache 2.4+ con `mod_rewrite` y `AllowOverride All` habilitado (indispensable para aplicar las reglas de seguridad de `uploads/.htaccess`).
- **Composer 2.x:** Para instalar las dependencias PHP declaradas en `composer.json`.
- **HTTPS (o `localhost`):** Los navegadores modernos exigen contexto seguro (`https://` o `http://localhost`) para autorizar la cámara en el escáner QR docente.

---

## 2. Instalación de dependencias (`vendor/`)

El directorio `vendor/` no se versiona en Git. En la raíz del proyecto, ejecuta:

- **Entorno de desarrollo / local:**
  ```bash
  composer install
  ```
- **Entorno de producción:**
  ```bash
  composer install --no-dev --optimize-autoloader
  ```

Esto instalará `phpoffice/phpspreadsheet` (`^5.11`) y generará `vendor/autoload.php`.

---

## 3. Configuración de la base de datos (`config/conexion.php`)

El archivo `config/conexion.php` establece:

- Zona horaria de PHP en `America/Mexico_City`.
- Zona horaria de sesión MySQL con `SET time_zone = '-06:00'`.
- Nombre de base de datos obtenido desde la variable de entorno `DB_NAME` o, si no está definida, `plataforma_asistencia_ple_ingles` por defecto.
- Parámetros `$host`, `$user`, `$password` y `$charset = 'utf8mb4'`.

> **Importante:** El archivo `.env.example` incluido en la raíz sirve como referencia de parámetros locales; `config/conexion.php` únicamente consulta `getenv('DB_NAME')` y no analiza archivos `.env` automáticamente. Ajusta directamente `$host`, `$db`, `$user` y `$password` en `config/conexion.php` (o define `DB_NAME` en el entorno de Apache/PHP) según tu servidor.

### Creación de la base de datos vacía

```sql
CREATE DATABASE `plataforma_asistencia_ple_ingles`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

*(Si usas otro nombre, asegúrate de configurarlo en `config/conexion.php` o en la variable de entorno `DB_NAME`).*

---

## 4. Importación del esquema SQL (`database/`)

La carpeta `database/` contiene un **único script oficial de instalación limpia**:

- **`database/instalacion_limpia_asistencia_ple.sql`**

Este script está listo para ejecutarse desde cero en una base de datos vacía (compatible con **MySQL 8.0+** y **MariaDB 10.6+**, codificación `utf8mb4` y zona horaria `-06:00`) e incluye:

- La estructura completa de las **23 tablas** del sistema (Asistencia QR + módulo PLE + periodos CLE + grupos académicos), con sus llaves primarias, foráneas, índices y contadores `AUTO_INCREMENT` reiniciados.
- **Únicamente los catálogos institucionales esenciales** (`roles`, `niveles`, `carreras`, `catalogo_periodos_cle`, `catalogo_periodo_niveles` y `grupos_academicos`), sin usuarios de prueba ni registros operativos.

### Formas de importación

- **Desde línea de comandos (MySQL / MariaDB):**
  ```bash
  mysql -u root -p --default-character-set=utf8mb4 plataforma_asistencia_ple_ingles < database/instalacion_limpia_asistencia_ple.sql
  ```
- **Desde phpMyAdmin o HeidiSQL:**
  1. Selecciona la base de datos vacía (`plataforma_asistencia_ple_ingles`).
  2. Abre la pestaña **Importar** (o **Cargar archivo SQL**).
  3. Selecciona `database/instalacion_limpia_asistencia_ple.sql` y ejecuta la importación.

---

## 5. Despliegue en Windows local y servidor Linux/Apache

### Entorno local Windows (Laragon / XAMPP)

1. Ubica el proyecto en la carpeta pública del servidor local (por ejemplo `C:\laragon\www\Asistencia-QR` o `C:\xampp\htdocs\Asistencia-QR`).
2. Verifica en `php.ini` que estén habilitadas las extensiones `pdo_mysql`, `gd`, `zip`, `mbstring` y `fileinfo`.
3. Ejecuta `composer install` en la raíz del proyecto.
4. Importa la base de datos desde HeidiSQL, phpMyAdmin o CLI MySQL siguiendo la sección 4.
5. Verifica la conexión en `config/conexion.php` y accede vía navegador a `http://localhost/Asistencia-QR/` (o el VirtualHost local configurado).

### Servidor de producción Linux (Ubuntu / Debian + Apache)

1. Despliega el código en el directorio raíz de tu VirtualHost (por ejemplo `/var/www/asistencia-qr`).
2. Habilita `mod_rewrite` y `AllowOverride All` en la configuración del VirtualHost para que Apache aplique `uploads/.htaccess`:

   ```apache
   <VirtualHost *:443>
       ServerName asistencia-cle.tu-dominio.edu.mx
       DocumentRoot /var/www/asistencia-qr

       <Directory /var/www/asistencia-qr>
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

3. Activa la configuración y recarga Apache:

   ```bash
   sudo a2enmod rewrite
   sudo systemctl reload apache2
   ```

4. Ejecuta `composer install --no-dev --optimize-autoloader` dentro de `/var/www/asistencia-qr`.
5. Configura `config/conexion.php` con credenciales dedicadas de MySQL (evita usar `root` sin contraseña en producción).

---

## 6. Permisos y seguridad de la carpeta unificada `uploads/`

Todas las operaciones de escritura de archivos del sistema están unificadas bajo `uploads/` mediante `config/rutas_uploads.php`:

- `uploads/alumnos/` — Fotografías de perfil de estudiantes (`.webp`).
- `uploads/materiales/` — Materiales didácticos subidos por docentes.
- `uploads/entregas/` — Evidencias y archivos de tareas entregados por estudiantes.

La función `asegurarDirectorioUpload()` crea automáticamente estos subdirectorios si no existen con permisos `0755`.

### Configuración de permisos en Linux

Asegúrate de que el usuario del servidor web (`www-data` en Debian/Ubuntu, o `apache` en RHEL/AlmaLinux) sea propietario y tenga permisos de escritura sobre `uploads/`:

```bash
sudo chown -R www-data:www-data /var/www/asistencia-qr/uploads
sudo chmod -R 755 /var/www/asistencia-qr/uploads
```

### Protección contra ejecución de código (`uploads/.htaccess`)

El archivo `uploads/.htaccess` bloquea el listado de directorios y deniega explícitamente cualquier ejecución o acceso directo a scripts (`.php`, `.phtml`, `.phar`, `.cgi`, `.pl`, `.py`, `.sh`, `.exe`):

```apache
Options -Indexes
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8|phar|cgi|pl|py|sh|exe)$">
    Require all denied
</FilesMatch>
```

---

## 7. Inicialización del Coordinador (`config/inicializar_coordinador.php`)

Tras importar `database/instalacion_limpia_asistencia_ple.sql` (donde la tabla `usuarios` inicia vacía), puedes crear la cuenta inicial de Coordinador mediante `config/inicializar_coordinador.php`:

1. Verifica que exista el rol `1` (`Coordinador`) en la tabla `roles` y que **no exista ningún usuario** con `id_rol = 1` en `usuarios`.
2. Por seguridad, este asistente web **solo responde desde `127.0.0.1` o `::1`**.
   - **En entorno local:** abre `http://localhost/Asistencia-QR/config/inicializar_coordinador.php` en tu navegador y define una contraseña de al menos 8 caracteres.
   - **En servidor Linux remoto:** accede temporalmente mediante un túnel SSH (`ssh -L 8080:127.0.0.1:80 usuario@servidor`) para abrir el asistente desde `127.0.0.1`, o inserta el registro de coordinador directamente en `usuarios` con un hash generado por `password_hash()`.
3. Al completar la creación (`numero_identificador = 'DEV-COORD-001'`, `correo_institucional = 'coordinador.dev@itsjc.edu.mx'`), el script genera automáticamente el archivo candado `config/.coord_instalado.lock`, bloqueando futuras ejecuciones.
4. En producción, cambia la contraseña tras el primer inicio de sesión o actualiza los datos institucionales del coordinador desde la base de datos, y asegúrate de conservar `config/.coord_instalado.lock` (o retirar `config/inicializar_coordinador.php` del servidor).

---

## 8. Lista de verificación post-despliegue

- [ ] `index.php`, `login.php` y `matricula.php` cargan correctamente sin errores PHP ni avisos de conexión.
- [ ] El inicio de sesión redirige según el rol (`Coordinador`, `Docente`, `Alumno`) con menú lateral/superior funcional.
- [ ] La carga de fotografía de alumno, material didáctico o entrega de tarea guarda el archivo dentro de `uploads/` sin errores de permisos.
- [ ] Un acceso HTTP directo a un archivo `.php` dentro de `uploads/` devuelve `403 Forbidden` (regla de `uploads/.htaccess` activa).
- [ ] La exportación a Excel (`.xlsx`) y PDF en Actas de Calificaciones funciona sin errores de PhpSpreadsheet ni faltantes de extensión `zip`.
- [ ] El escáner QR en el portal Docente solicita permisos de cámara correctamente bajo `https://` o `localhost`.
