---
name: navegacion-nav-sistema
description: Estandariza la navegación semántica (<nav>) y el Menú Universal RBAC (/menu.php) en los portales del sistema ASISTENCIA QR (Coordinador, Docente y Alumno) y protege las pantallas de acceso (index.php, login.php, matricula.php, activar_cuenta.php) de barras de navegación de portal. Utilizar siempre al crear, modificar o auditar menús, sidebars, breadcrumbs, pestañas, cabeceras o vistas de cualquier rol.
---

# Skill: Navegación NAV Estándar y Menú Universal RBAC — ASISTENCIA QR

## 1. Objetivo

Garantizar que todas las vistas de los portales autenticados (**Coordinador**, **Docente** y **Alumno**) reutilicen exclusivamente la arquitectura de navegación oficial según su rol (RBAC), manteniendo consistencia visual, aislamiento estricto de permisos por rol, semántica (`<nav>`), accesibilidad (`aria-label`, `aria-current="page"`) y rutas relativas válidas, sin introducir barras de navegación de portal en las pantallas públicas de acceso y activación.

---

## 2. Alcance Obligatorio (Dónde Aplica y Dónde NO Aplica)

### 2.1. Dónde SÍ aplica la NAV de portal
La navegación estándar y reutilizable aplica **únicamente** a los portales autenticados con aislamiento por rol:

1. **Portal Coordinador (Rol 1 — `coordinador/` y submódulos `coordinador/*/`):**
   - Menú lateral universal RBAC: `/menu.php` apoyado en `includes/menus/menu_config.php`, `includes/menus/menu_helpers.php`, `assets/css/compartido/menu.css` y `assets/js/compartido/menu.js` (`<nav class="sidebar-nav" aria-label="Navegación principal">`).
   - Migas de pan en vistas secundarias: `<nav class="breadcrumb-nav" aria-label="Ruta de navegación">`.
2. **Portal Docente (Rol 2 — `docentes/` y submódulos `docentes/*/`):**
   - Menú lateral universal RBAC: `/menu.php` incluido desde `docentes/Cabecera.php` (`<nav class="sidebar-nav" aria-label="Navegación principal">`).
   - Cabecera y migas de pan compartidas: `docentes/Cabecera.php` (`<nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">`).
3. **Portal Alumno (Rol 3 — `estudiante/`):**
   - Componente superior compartido: `estudiante/menu.php` (`<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">`).

> **Prohibición de menús locales eliminados:** Los antiguos archivos `coordinador/menu.php` y `docentes/menu.php` fueron eliminados tras la migración al Menú Universal RBAC (`/menu.php`). Nunca recrearlos.

### 2.2. Dónde NO aplica la NAV de portal (Exclusión Estricta)
- **NO debe agregarse NAV de portal** en las pantallas públicas de bienvenida, acceso o consulta:
  - `index.php` (Pantalla principal de bienvenida: sin barra de navegación superior).
  - `login.php` (Inicio de sesión: conserva únicamente su enlace contextual `Volver` hacia `index.php`).
  - `matricula.php` (Consulta/búsqueda de matrícula: conserva únicamente su enlace contextual `Volver` hacia `index.php`).
- **`activar_cuenta.php`** pertenece al flujo de acceso/activación de estudiante: **no debe tener NAV de portal** salvo indicación expresa futura del usuario (conserva únicamente su enlace contextual `Volver` hacia `matricula.php`).

---

## 3. Reglas Técnicas, RBAC y de Accesibilidad

1. **Componente único y restricciones por rol (RBAC):**
   - Prohibido crear menús alternativos, barras de navegación distintas o bloques `<div class="top-nav-bar">` / `<aside class="sidebar">` manuales dentro de cada vista.
   - En Coordinador y Docente se utiliza únicamente `/menu.php`. Toda modificación de opciones, iconos o permisos por rol se realiza en `includes/menus/menu_config.php` respetando `'roles_permitidos' => [1]` (Coordinador) o `'roles_permitidos' => [2]` (Docente).
   - En Alumno (`estudiante/`) se utiliza `estudiante/menu.php`. Si se agrega una nueva pantalla en `estudiante/`, el enlace se registra únicamente en `estudiante/menu.php`.
2. **Semántica HTML y ARIA:**
   - Usar la etiqueta semántica `<nav>` con un atributo `aria-label` claro y descriptivo (`"Navegación principal"`, `"Ruta de navegación"`, `"Navegación del portal estudiantil"`).
   - En pestañas internas de módulo, usar `<nav ... role="tablist" aria-label="...">` con botones `role="tab"` y `aria-selected`.
3. **Estado activo y ubicación actual:**
   - Definir antes del `require`/`require_once` la variable de sección activa (`$seccionActiva` en Coordinador/Docente o `$seccionActivaAlumno` en Alumno) o permitir la autodetección de `includes/menus/menu_helpers.php` / `estudiante/menu.php`.
   - El enlace correspondiente a la pantalla actual debe presentar la clase visual `.active` y el atributo `aria-current="page"`.
4. **Rutas relativas seguras y protección de acceso directo:**
   - Respetar el cálculo dinámico de rutas relativas (`menuGlobalCalcularRaiz()` en `menu_helpers.php`) para soportar vistas en la raíz del portal o en subcarpetas.
   - Todo archivo de componente de navegación debe bloquear la ejecución directa por URL devolviendo `HTTP 404` (`if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }`).
5. **Conservación de la lógica de negocio:**
   - Al ajustar la navegación, no modificar el esquema de base de datos, sesiones, tokens CSRF, consultas PDO ni la lógica de asistencia (QR o manual).

---

## 4. Procedimiento antes de Crear o Modificar Vistas / Navegación

1. **Inspeccionar componentes existentes:**
   - Revisar `/menu.php`, `includes/menus/menu_config.php`, `includes/menus/menu_helpers.php`, `docentes/Cabecera.php`, `estudiante/menu.php` y `docs/NAVEGACION_ESTANDAR.md` antes de tocar cualquier vista.
2. **Verificar el tipo de pantalla y rol:**
   - Si la pantalla pertenece a `coordinador/`, `docentes/` o `estudiante/`, integrar el componente de navegación oficial correspondiente y su guardián de rol (`auth_coordinador.php`, `auth_docente.php` o `requerirRol(3)`).
   - Si la pantalla es `index.php`, `login.php`, `matricula.php` o `activar_cuenta.php`, **no insertar NAV de portal**.
3. **Comprobar rutas y estado activo:**
   - Verificar que todos los `href` resuelvan a rutas reales del proyecto (no inventar módulos ni rutas inexistentes).
   - Confirmar que el ítem activo reciba `aria-current="page"` y que la sintaxis PHP valide sin errores (`php -l`).
4. **Informar resultados:**
   - Al finalizar, reportar los archivos modificados, el componente reutilizado y distinguir entre validaciones de sintaxis ejecutadas y pruebas visuales pendientes en navegador.
