# ASISTENCIA QR — Sistema de Control de Asistencia Escolar

Sistema web desarrollado en PHP nativo y MySQL para la gestión académica, administración de niveles, grupos, docentes y control de asistencias mediante código QR para el programa de inglés.

El proyecto está diseñado para ejecutarse localmente en entorno **Windows**, compartiendo el código y la documentación mediante GitHub sin depender de servidores remotos.

---

## 1. Requisitos del Sistema

* **PHP:** Versión 8.2 o superior.
  * Extensiones requeridas: `pdo`, `pdo_mysql`, `mbstring`, `zlib`, `session`, `json`, `filter`.
* **Base de Datos:** MySQL 8.0+ o MariaDB 10.6+.
* **Servidor Web:** Servidor integrado de PHP (desarrollo local) o Apache (mediante XAMPP / Laragon).
* **Compatibilidad para Escáner de Código QR y Cámara:**
  * El escaneo de QR en vivo (`assets/js/docente/clases.js` y `assets/js/estudiante/lector_qr_alumno.js`) utiliza las APIs nativas del navegador `navigator.mediaDevices.getUserMedia` y `BarcodeDetector` (`formats: ['qr_code']`), sin librerías externas.
  * **Navegadores recomendados para lectura QR por cámara:** **Google Chrome** o **Microsoft Edge** (escritorio o Android) ejecutándose en contexto seguro (`http://localhost`, `http://127.0.0.1` o `HTTPS`).
  * **Respaldo incluido:** En navegadores que no implementan `BarcodeDetector` de forma nativa (como Firefox o Safari) o en equipos sin cámara/permisos, tanto la vista del docente (`docentes/clases/Sesion.php`) como la del estudiante (`estudiante/asistencia.php`) incluyen un campo de captura manual de matrícula/token QR para registrar la asistencia sin bloquear la operación.

---

## 2. Instalación y Configuración en Windows

### Paso 1: Entorno de ejecución
Puedes utilizar **XAMPP**, **Laragon** o una instalación de PHP y MySQL nativa en Windows:
1. Asegúrate de tener activos los servicios de **Apache** y **MySQL** en tu panel de control (XAMPP o Laragon).
2. Verifica en tu archivo `php.ini` que las extensiones `pdo_mysql`, `mbstring` y `zlib` se encuentren habilitadas (sin punto y coma `;` al inicio de la línea).

### Paso 2: Preparar una base de datos de desarrollo
1. Abre phpMyAdmin (`http://localhost/phpmyadmin/`) o tu cliente MySQL preferido (HeidiSQL, MySQL Workbench, consola PowerShell/CMD):
   ```sql
   CREATE DATABASE control_asistencia_ingles CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. El repositorio no contiene `database/schema.sql`. El archivo disponible es
   `database/control_asistencia_ingles.sql` y también hay scripts en
   `database/migrations/`.
3. Antes de importar cualquiera de esos archivos, revísalo y obtén autorización
   para el entorno correspondiente. Esta documentación no declara que exista un
   esquema limpio ni autoriza importar datos en una base de producción.

### Paso 3: Iniciar la aplicación
* **Opción A (XAMPP / Laragon):**
  * Ubica la carpeta del proyecto en `htdocs/ASISTENCIA QR` (en XAMPP) o en `www/ASISTENCIA QR` (en Laragon).
  * Accede desde tu navegador a `http://localhost/ASISTENCIA%20QR/`.
* **Opción B (Servidor integrado de PHP):**
  * Desde PowerShell o CMD, navega a la raíz del proyecto y ejecuta:
    ```powershell
    php -S localhost:8000
    ```
  * Accede desde tu navegador a `http://localhost:8000/`.

### Paso 4: Inicializar la cuenta de Coordinador
Accede a:
```
http://localhost:8000/config/inicializar_coordinador.php
```
*(o `http://localhost/ASISTENCIA%20QR/config/inicializar_coordinador.php` según el servidor utilizado).*

Úsalo únicamente después de disponer de una base de desarrollo autorizada y
con el esquema requerido. No se documenta aquí una cuenta ni una contraseña de
desarrollo.

---

## 3. Transferencia y Respaldo de Datos entre Computadoras

Cada equipo mantiene su propia base de datos MySQL local independiente. Para mover catálogos o información entre equipos de forma segura:

1. **Exportar únicamente datos específicos desde la PC de origen (PowerShell / CMD):**
   ```powershell
   mysqldump -u root -p control_asistencia_ingles niveles grupos > respaldo_catalogos.sql
   ```
2. **Transferir el archivo mediante un medio seguro privado** (memoria USB, red local o almacenamiento privado cifrado). **NUNCA subas archivos .sql con datos reales o personales a GitHub.**
3. **Importar en la PC de destino:**
   ```powershell
   mysql -u root -p control_asistencia_ingles < respaldo_catalogos.sql
   ```

---

## 4. Reglas de Desarrollo y Memoria Compartida

* **Directrices para Agentes (Codex / Gemini):**
  * `AGENTS.md` contiene reglas operativas para los entornos que lo soporten.
  * `GEMINI.md` es un punto de entrada conciso; no se asume carga automática
    de sus referencias.
  * Consulta siempre `docs/ai-context/PROJECT.md` y `docs/ai-context/ROADMAP.md` antes de planificar tareas.
  * Consulta `docs/ai-context/CURRENT_STATE.md`, si existe, y confirma el
    estado presente con `git status` antes de modificar archivos.
* **Seguridad de Datos y Control de Versiones (`.gitignore`):**
  * No subir archivos `.env` reales con contraseñas (solo se versiona `.env.example`).
  * No subir el archivo candado `config/.coord_instalado.lock` ni otros `config/*.lock`.
  * No subir respaldos locales (`respaldo_*.sql`, `database/respaldo_*`, `backup_*.sql`, `dump_*.sql`).
  * Revisar antes de publicar cambios en `database/control_asistencia_ingles.sql` que no incluya sentencias `INSERT INTO usuarios` con cuentas o hashes locales no autorizados.
  * Respeta las reglas de notificaciones flash estandarizadas y el patrón PRG.
* **Numeración de tablas (Coordinador, Docente y futuros portales de Alumnos y Jefatura):**
  * La columna de posición visible se titula `#` y enumera consecutivamente los resultados de la búsqueda y los filtros actuales. En la primera página comienza en `#1`; en las siguientes, en `desplazamiento + 1`.
  * Los identificadores reales de MySQL permanecen en consultas, enlaces y operaciones. Si deben mostrarse, usan una columna con su nombre de negocio, como `Matrícula` o `Código`; nunca se sustituyen por el número visual.
  * Esta convención no autoriza la creación de los portales futuros.
* **Acciones en tablas para todos los roles, incluidos futuros paneles de Estudiantes y Jefatura:**
  * Las etiquetas de datos y estado de las tablas, fuera de `Acciones`, usan fondo transparente y borde del color de su texto; los estados activos son verdes y los inactivos o cerrados son rojos.
  * Los controles de `Acciones` usan un fondo suave, borde e icono del color de la acción en temas claro y oscuro. Editar o reasignar usa azul; ver alumnos, rosa; activar, verde; desactivar o dar de baja, rojo. Al pasar el cursor el fondo conserva el color con mayor intensidad.
  * Reutilizar las clases y estilos compartidos de `assets/css/compartido/modo_oscuro.css` y mantener nombres y etiquetas accesibles de cada acción. Esta regla no autoriza crear los paneles futuros.

---

## 5. Estándar Obligatorio de Navegación (`<nav>`) por Portal

Para mantener consistencia visual, semántica y de accesibilidad en todo el sistema, **es obligatorio reutilizar los componentes oficiales de navegación de cada portal** (documentación detallada en `docs/NAVEGACION_ESTANDAR.md` y `docs/ai-context/decisions/ADR-003-estandar-navegacion-portales.md`):

### Componentes Oficiales

| Portal | Componente Compartido | Etiqueta `<nav>` y `aria-label` | Estilos Base |
| :--- | :--- | :--- | :--- |
| **Coordinador** | `coordinador/menu.php` | `<nav class="sidebar-nav" aria-label="Navegación principal">` + `<nav class="breadcrumb-nav" aria-label="Ruta de navegación">` | `assets/css/coordinador/global/panel_coordinador.css` |
| **Docente** | `docentes/menu.php` + `docentes/Cabecera.php` | `<nav class="sidebar-nav" aria-label="Navegación principal">` + `<nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">` | `assets/css/docente/panel_docente.css` |
| **Alumno** | `estudiante/menu.php` | `<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">` | `assets/css/compartido/global/login.css` |
| **Públicas** | `includes/nav_publico.php` | `<nav class="top-nav-bar public-nav" aria-label="Navegación de acceso">` | `assets/css/compartido/global/login.css` |

### Reglas para No Crear Otra Variante
1. **Prohibido escribir menús manuales en las vistas:** No insertes `<div class="top-nav-bar">`, `<aside class="sidebar">` ni barras de enlaces propias dentro de un archivo de vista. Usa siempre `require_once` hacia el componente compartido de su portal.
2. **Semántica y estado activo:** Todos los menús usan `<nav>` con `aria-label` descriptivo y marcan la opción activa con `.active` y `aria-current="page"`.
3. **Cambios centralizados en componentes compartidos:** Si necesitas añadir, renombrar o ajustar un enlace de navegación (por ejemplo, una nueva sección en el portal de `estudiante/`), haz el cambio **únicamente en el componente compartido** (`estudiante/menu.php`, `coordinador/menu.php`, `docentes/menu.php` o `includes/nav_publico.php`) para que todas las vistas del portal se actualicen al instante.

### Ejemplos Rápidos de Inclusión (`require_once`)

* **Portal del Alumno (`estudiante/*.php`):**
  ```php
  <?php
  // Opcional: $seccionActivaAlumno = 'informacion' | 'asistencia'; (se autodetecta por archivo si se omite)
  require_once __DIR__ . '/menu.php';
  ?>
  ```
* **Pantallas Públicas (`index.php`, `login.php`, `matricula.php`, `activar_cuenta.php`):**
  ```php
  <?php require_once __DIR__ . '/includes/nav_publico.php'; ?>
  ```
* **Portal Docente (`docentes/*.php` y submódulos):**
  ```php
  <?php
  $seccionActiva = 'grupos'; // 'inicio' | 'grupos' | 'asistencia' | 'historial' | 'perfil'
  $migas = [['texto' => 'Inicio', 'url' => '../panel_docente.php'], ['texto' => 'Mis grupos', 'url' => null]];
  require __DIR__ . '/../Cabecera.php'; // Incluye automáticamente docentes/menu.php y el <nav> de migas
  ?>
  ```
* **Portal Coordinador (`coordinador/*.php` y submódulos):**
  ```php
  <?php
  $seccionActiva = 'alumnos';
  require_once __DIR__ . '/../menu.php';
  ?>
  ```

---

## 6. Estado Actual del Proyecto y Pendientes

* **Conexión desacoplada:** Actualmente `config/conexion.php` mantiene los valores por defecto locales (`root` sin contraseña). Queda pendiente evaluar de forma segura la integración transparente con `.env` sin romper las instalaciones existentes.
* **Portal Coordinador (`coordinador/PanelCoordinador.php`):**
  * **Implementados:** Gestión de Docentes (`coordinador/docentes/`), Asignaciones Académicas e Inscripciones (`coordinador/asignaciones/`), Alumnos e Importación Masiva (`coordinador/alumnos/`), Carreras (`coordinador/carreras/`), Niveles (`coordinador/niveles/`), Grupos (`coordinador/grupos/`), Periodos Escolares (`coordinador/periodos/`), Historial de Periodos (`coordinador/historial/`) y Cambio de Contraseña (`coordinador/CambiarContrasena.php`).
  * **Pendientes en menú:** `Control de Asistencias` y `Reportes y Métricas`.
* **Portal Docente (`docentes/panel_docente.php`):**
  * **Implementados:**
    * **Mis grupos:** Directorio de grupos asignados y detalle de alumnos inscritos (`docentes/grupos/Index.php` y `docentes/grupos/DetalleGrupo.php`).
    * **Clases y Pase de Asistencia (Manual y QR):** Apertura, gestión y finalización de sesiones de clase con selección de modalidad inicial (**Manual** o **Escáner QR**), alternancia en vivo durante la sesión, monitor de sincronización en tiempo real y exportación a Excel/CSV (`docentes/grupos/Index.php?tab=asistencia`, `docentes/clases/Index.php`, `docentes/clases/Sesion.php`, `docentes/clases/CrudClases.php`, `docentes/clases/RegistrarAsistencia.php`, `docentes/clases/EstadoSesionLive.php` y `docentes/clases/ExportadorSesion.php`). No existe ni debe restaurarse `docentes/clases.php`.
    * **Historial:** Consulta filtrada de sesiones e historial de asistencias con exportación (`docentes/historial/Index.php` y `docentes/historial/ExportadorHistorialDocente.php`).
    * **Perfil:** Consulta de información del docente y cambio de contraseña (`docentes/perfil/Index.php`).
  * **Pendiente en menú:** `Reportes` (marcado como `Próximamente`).
* **Portal Estudiantil (`estudiante/`):**
  * **Implementados:** Consulta de datos académicos y credencial QR (`estudiante/mi_informacion.php`) y registro de asistencia en sesiones abiertas mediante cámara (`BarcodeDetector`) o confirmación manual de matrícula (`estudiante/asistencia.php` y `estudiante/procesar_asistencia.php`).
