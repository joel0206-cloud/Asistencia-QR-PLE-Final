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

Selecciona el escenario que corresponda e importa los scripts **en el orden exacto indicado**:

### Opción A: Instalación limpia desde cero (recomendada para producción)

Incluye todas las tablas base, catálogo de grupos académicos, periodos CLE (`Activo`, `Pausado`, `Cerrado`) y tablas operativas de la PLE sin entregas ni actividades de prueba:

1. `database/control_asistencia_ingles.sql` — Esquema base (11 tablas base + catálogos iniciales de `roles` 1–2 y `niveles` 1–10).
   - **Paso previo recomendado antes de continuar:** Si vas a inicializar el sistema limpio en producción, vacía los registros de demostración de `grupos` y `usuarios`, y asegúrate de poblar tu catálogo de `carreras` conservando `id_carrera = 1` (ISC) e `id_carrera = 2` (IGE), ya que el paso 4 inserta grupos académicos vinculados por llave foránea a ambos IDs.
2. `database/migrations/20261023_asignaciones_integridad_up.sql` — Restricciones de unicidad e integridad para asignaciones activas de alumnos y docentes por periodo.
3. `database/migrations/20261116_sincronizar_esquema_horarios_y_roles_up.sql` — Agrega roles `3 = Alumno` y `4 = Jefatura`, campos de activación/contacto en `alumnos` y columnas de horario (`dias_semana`, `hora_inicio`, `hora_fin`) en `asignaciones_docente`.
4. `database/migrations/20261122_grupos_academicos_up.sql` — Agrega `codigo_terminacion` en `carreras`, crea `grupos_academicos` con grupos iniciales y vincula `id_grupo_academico` en `alumnos`.
5. `database/migrations/20261202_periodos_cle_pausa_cierre_up.sql` — Homologa niveles `A2-4` y `A2-5`, crea `catalogo_periodos_cle`, `catalogo_periodo_niveles` y `periodo_escolar_niveles`, amplía `periodos_escolares.estado` a `('Activo','Pausado','Cerrado')` y agrega `id_plantilla_cle`.
6. `database/ple_migraciones/01_esquema_ple.sql` — Crea las 6 tablas de la PLE (`temas`, `actividades`, `material`, `entregas`, `calificaciones`, `registros`).
7. `database/ple_migraciones/02_entregas_tardias_extensiones.sql` — Agrega `permite_entrega_tardia` en `actividades` y crea la tabla `extensiones_tarea`.

> **Scripts que NO deben ejecutarse en una instalación nueva:**
> - `database/migrations/20261101_renombrar_usuarios_numero_identificador_up.sql` (solo fue para esquemas heredados anteriores; `control_asistencia_ingles.sql` ya utiliza `numero_identificador`).
> - Ninguno de los archivos `*_down.sql` ni `*_verify.sql`.

### Opción B: Entorno de pruebas o demostración con datos precargados

Si deseas levantar el sistema con datos de ejemplo de alumnos, grupos, sesiones y actividades PLE:

1. `database/control_asistencia_ingles_ple.sql` — Volcado completo con 20 tablas (esquema base + PLE + `grupos_academicos` + `extensiones_tarea`) y datos de muestra.
   - *(Si utilizas **MariaDB** y aparece error de colación desconocida, reemplaza `utf8mb4_0900_ai_ci` por `utf8mb4_unicode_ci` en el archivo antes de importarlo).*
2. `database/migrations/20261202_periodos_cle_pausa_cierre_up.sql` — **Obligatorio** también en esta opción, ya que el volcado de demostración no incluye el catálogo CLE ni el estado `Pausado` en `periodos_escolares`.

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

Si realizaste una **instalación limpia (Opción A)** sin usuarios registrados en la tabla `usuarios`, puedes crear la cuenta inicial de Coordinador mediante `config/inicializar_coordinador.php`:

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
