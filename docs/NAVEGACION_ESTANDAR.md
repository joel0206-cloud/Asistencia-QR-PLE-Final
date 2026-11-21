# Estándar Obligatorio de Navegación Universal RBAC (`<nav>`) — ASISTENCIA QR

Este documento define la arquitectura de **navegación centralizada basada en roles (RBAC)** y semántica (`<nav>`) para los portales del sistema **ASISTENCIA QR**. Su reutilización es **obligatoria** para todo el equipo de desarrollo con el fin de evitar fragmentación visual, menús duplicados, fugas de opciones entre roles o inconsistencias de accesibilidad.

---

## 1. Arquitectura del Menú Universal RBAC

El sistema cuenta con un motor único de navegación lateral en la raíz del proyecto (`/menu.php`) para los portales administrativos y académicos, complementado por el componente superior del portal estudiantil (`estudiante/menu.php`).

> **Importante:** Los antiguos archivos locales `coordinador/menu.php` y `docentes/menu.php` fueron eliminados y consolidados en `/menu.php`. **Nunca vuelvas a crear menús locales duplicados dentro de `coordinador/` o `docentes/`.**

### Mapa de Archivos de la Infraestructura RBAC

```text
ASISTENCIA QR/
│
├── menu.php                              # Renderizador único del menú lateral RBAC (Roles 1, 2 y futuros)
│
├── includes/
│   └── menus/
│       ├── menu_config.php               # Catálogo declarativo de secciones, ítems, iconos SVG y permisos por rol
│       └── menu_helpers.php              # Resolución de rol en sesión, filtrado RBAC, rutas relativas y estado activo
│
├── assets/
│   ├── css/
│   │   └── compartido/
│   │       └── menu.css                  # Estilos unificados del sidebar, variables de identidad por rol y drawer móvil
│   └── js/
│       └── compartido/
│           └── menu.js                   # Controlador único idempotente (AbortController, colapso, tooltips, drawer)
│
├── docentes/
│   └── Cabecera.php                      # Incluye automáticamente /menu.php y renderiza las migas de pan del docente
│
└── estudiante/
    └── menu.php                          # Barra de navegación superior (<nav>) exclusiva del Portal Estudiantil (Rol 3)
```

---

## 2. Tabla de Roles y Restricciones de Acceso (RBAC)

El menú universal identifica el rol exclusivamente a través de la sesión autenticada en PHP (`obtenerRolSesion()` / `$_SESSION['id_rol']`) y filtra cada sección e ítem verificando estrictamente la lista `roles_permitidos`:

| ID Rol | Rol en el Sistema | Componente de Navegación | Identidad Visual | Estado de Integración |
| :---: | :--- | :--- | :--- | :--- |
| **1** | **Coordinador** | `/menu.php` | Rosa institucional (`--menu-accent: #d81b60`, `.sidebar--role-coordinador`) | **Activo** (12 vistas integradas) |
| **2** | **Docente** | `/menu.php` (vía `docentes/Cabecera.php`) | Verde institucional (`--menu-accent: #149447`, `.sidebar--role-docente`) | **Activo** (Todas las vistas integradas) |
| **3** | **Alumno (Estudiante)** | `estudiante/menu.php` | Púrpura/Verde oscuro (`.top-nav-bar.student-nav`) | **Activo** (Portal Estudiantil independiente) |
| **4** | **Jefatura** | `/menu.php` | Reservado en `includes/menus/menu_config.php` | **Preparado para integración futura** |

### Reglas de Aislamiento y Seguridad por Rol

1. **Separación estricta de opciones (`roles_permitidos`):**
   - Cada opción dentro de `includes/menus/menu_config.php` declara explícitamente `'roles_permitidos' => [1]` (solo Coordinador) o `'roles_permitidos' => [2]` (solo Docente).
   - La función `menuGlobalObtenerItemsPorRol($idRol)` descarta en el servidor cualquier ítem o sección que no pertenezca al rol autenticado antes de generar el HTML. Un Docente jamás verá enlaces de Coordinador ni viceversa.
2. **Fallo cerrado (Fail-Closed):**
   - Si no existe sesión autenticada o el rol no tiene configuración habilitada en `menuGlobalObtenerConfiguracionRol($idRol)`, `/menu.php` aborta silenciosamente (`return;`) sin imprimir HTML ni exponer rutas.
3. **Bloqueo de acceso directo HTTP 404:**
   - Tanto `/menu.php` como `includes/menus/menu_config.php`, `includes/menus/menu_helpers.php` y `estudiante/menu.php` bloquean la ejecución directa por URL devolviendo `HTTP 404`.
4. **El menú no sustituye el guardián de seguridad del módulo:**
   - Ocultar un enlace en el menú según el rol es obligatorio para la experiencia de usuario, pero toda vista PHP debe iniciar siempre con su guardián de servidor (`require_once .../includes/auth_coordinador.php`, `auth_docente.php` o `requerirRol(3)`).

---

## 3. Guía de Implementación por Portal para el Equipo

### A) Portal del Coordinador (Rol 1 — `coordinador/` y submódulos `coordinador/*/`)

En toda vista del Coordinador:
1. Enlazar en el `<head>` la hoja `assets/css/compartido/menu.css` (además de `panel_coordinador.css`, `modo_oscuro.css` y `mobile.css`).
2. Definir opcionalmente `$seccionActiva` antes de incluir `/menu.php` (si se omite, `menu_helpers.php` la detecta automáticamente por la ruta del script).
3. Incluir `/menu.php` dentro de `.dashboard-wrapper`:

```php
<?php
// Claves válidas en Coordinador:
// 'inicio' | 'docentes' | 'asignaciones' | 'alumnos' | 'carreras' | 'niveles' | 'grupos' | 'periodos' | 'historial' | 'configuracion'
$seccionActiva = 'alumnos';
?>
<div class="dashboard-wrapper preload" id="dashboardWrapper">
  <?php require_once __DIR__ . '/../menu.php'; // Usar '/menu.php' si estás en la raíz de coordinador/ ?>

  <main class="main-content" id="mainContent">
    <!-- Header superior (.top-header) y migas de pan (<nav class="breadcrumb-nav" aria-label="Ruta de navegación">) -->
  </main>
</div>
```

> **Nota:** `/menu.php` inyecta automáticamente `assets/js/compartido/modo_oscuro.js` y `assets/js/compartido/menu.js` con versionado por `filemtime`, además del modal de Ajustes Generales.

---

### B) Portal del Docente (Rol 2 — `docentes/` y submódulos `docentes/*/`)

En el portal Docente, `docentes/Cabecera.php` ya carga `assets/css/compartido/menu.css` e incluye automáticamente `/menu.php`:

```php
<?php
// Claves válidas en Docente:
// 'inicio' | 'grupos' | 'asistencia' | 'historial' | 'reportes' | 'configuracion'
$seccionActiva = 'grupos';
$tituloPagina = 'Mis Grupos';
$subtituloPagina = 'Gestión de grupos y pase de lista';
$migasDocente = [
    ['texto' => 'Mis Grupos']
];

require __DIR__ . '/../Cabecera.php';
?>

<!-- Contenido del módulo docente -->

<?php require __DIR__ . '/../Pie.php'; ?>
```

---

### C) Portal del Alumno / Estudiante (Rol 3 — `estudiante/`)

El portal del estudiante utiliza su barra superior semántica `estudiante/menu.php` (`<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">`):

```php
<?php
require_once __DIR__ . '/../includes/auth.php';
$usuarioSesion = requerirRol(3);

// Claves actuales en estudiante/menu.php: 'informacion' | 'asistencia'
// (Si se omite, estudiante/menu.php la detecta automáticamente por el nombre del archivo)
$seccionActivaAlumno = 'informacion';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Vista | Portal Estudiantil</title>
  <link rel="stylesheet" href="../assets/css/compartido/global/login.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/global/login.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
</head>
<body>
  <div class="login-container" style="max-width: 520px;">
    <?= renderizarContenedorNotificaciones() ?>

    <!-- NAV Estándar del Portal Estudiantil -->
    <?php require_once __DIR__ . '/menu.php'; ?>

    <!-- Contenido propio de la pantalla del estudiante -->
  </div>
</body>
</html>
```

#### ¿Cómo agregar una nueva pantalla o apartado en el Portal Estudiantil (`estudiante/`)?
1. Crea tu archivo PHP dentro de `estudiante/` protegiéndolo al inicio con `requerirRol(3)`.
2. Abre `estudiante/menu.php` y registra el nuevo enlace `<li><a href="..." class="top-nav-link ...">` junto con su clave en `$seccionActivaAlumno`.
3. Incluye `<?php require_once __DIR__ . '/menu.php'; ?>` en tu vista. **No dupliques barras `<div class="top-nav-bar">` manuales en cada archivo.**

---

### D) ¿Cómo agregar un nuevo ítem o sección al Menú Universal RBAC (`/menu.php`)?

Si necesitas agregar un nuevo módulo para **Coordinador (Rol 1)**, **Docente (Rol 2)** o habilitar un nuevo rol como **Jefatura (Rol 4)**:

1. Abre **`includes/menus/menu_config.php`**.
2. Ubica el bloque del rol correspondiente (`1 => [...]` o `2 => [...]`) dentro de `menuGlobalObtenerDefiniciones()`.
3. Agrega el ítem dentro de la sección correspondiente definiendo:
   - `'key'`: Identificador único de la sección activa (ej. `'nuevo_modulo'`).
   - `'label'`: Texto visible en el menú.
   - `'tooltip'`: Descripción para el tooltip flotante cuando el sidebar está colapsado.
   - `'ruta'`: Ruta relativa desde la raíz del proyecto (ej. `'coordinador/nuevo_modulo/Index.php'`).
   - `'icono'`: Clave del icono SVG registrado en `menuGlobalObtenerCatalogoIconos()`.
   - `'roles_permitidos'`: Arreglo estricto con el ID del rol autorizado (ej. `[1]` o `[2]`).
   - `'match'`: Directorios, scripts o parámetros `query` para activar automáticamente `.active` y `aria-current="page"`.

---

## 4. Exclusión Obligatoria en Pantallas Públicas y de Activación

- **NO debe agregarse NAV de portal** en las pantallas públicas de bienvenida, acceso o consulta:
  - `index.php` (Pantalla principal de bienvenida: sin barra de navegación superior).
  - `login.php` (Inicio de sesión: conserva únicamente su botón contextual `Volver`).
  - `matricula.php` (Consulta de matrícula: conserva únicamente su botón contextual `Volver`).
  - `activar_cuenta.php` (Flujo de activación de cuenta: conserva únicamente su botón contextual `Volver`).
