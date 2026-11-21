# Bitácora: Migración a Menú Global Centralizado RBAC (Fases 0 a 3)

**Fecha:** 2026-11-20  
**Rol / Autor:** Antigravity / Gemini  
**Módulos intervenidos:** Raíz (`/menu.php`), `includes/menus/`, `assets/css/compartido/menu.css`, `assets/js/compartido/menu.js`, Portal Coordinador (12 vistas + `panel_coordinador.css` + `panel_coordinador.js`), Portal Docente (`docentes/Cabecera.php` + `panel_docente.js`)

---

## 1. Objetivo

Unificar la navegación de los portales de **Coordinador (Rol 1)** y **Docente (Rol 2)** en un único componente centralizado `/menu.php` basado en control de acceso por roles (RBAC), conservando al 100% sus identidades visuales (Rosa/Magenta/Vino en Coordinador y Verde Institucional en Docente), rutas, preferencias de colapso por cookie/localStorage, Tema Claro/Oscuro y accesibilidad, eliminando listeners duplicados en JavaScript y removiendo los menús obsoletos `coordinador/menu.php` y `docentes/menu.php` sin afectar el módulo de Alumno (`estudiante/`).

---

## 2. Archivos Creados

1. `menu.php` — Punto único de entrada del menú global RBAC en la raíz del proyecto.
2. `includes/menus/menu_config.php` — Configuración declarativa de navegación por rol (1, 2, 3 desacoplado, 4 preparado/inactivo) y catálogo de 21 iconos SVG.
3. `includes/menus/menu_helpers.php` — Funciones auxiliares `menuGlobal*` para cálculo dinámico de profundidad relativa, validación de rutas internas, autodetección de `$seccionActiva`, reglas de `aria-current="page"` y escape HTML.
4. `assets/css/compartido/menu.css` — Hoja de estilos compartida con alcance delimitado a `.sidebar`, `.sidebar-overlay` y `.sidebar-floating-tooltip`, con soporte dual para `<a>` y `<button>` y paletas exactas por rol.
5. `assets/js/compartido/menu.js` — Controlador único e idempotente (`window.AsistenciaQRMenuGlobal`) con desconexión por `AbortController` (`destroy()`), colapso de escritorio, drawer móvil con anti-rebote táctil (450 ms), retorno de foco accesible (`focusOrigin`) y tooltips flotantes con *clamping* vertical.

---

## 3. Archivos Modificados y Eliminados

### Modificados (16):
* **Portal Coordinador (12 vistas):** `coordinador/PanelCoordinador.php`, `coordinador/CambiarContrasena.php`, `coordinador/alumnos/Index.php`, `coordinador/alumnos/ImportarAlumnos.php`, `coordinador/asignaciones/Index.php`, `coordinador/carreras/Index.php`, `coordinador/docentes/AltaDocentes.php`, `coordinador/grupos/Index.php`, `coordinador/historial/Index.php`, `coordinador/historial/Detalle.php`, `coordinador/niveles/Index.php`, `coordinador/periodos/Index.php` (actualizados para incluir `/menu.php` y enlazar `assets/css/compartido/menu.css`).
* **Portal Docente (1 plantilla maestra):** `docentes/Cabecera.php` (actualizado para incluir `/menu.php` y enlazar `assets/css/compartido/menu.css`).
* **JavaScript de Paneles (2):** `assets/js/coordinador/global/panel_coordinador.js` y `assets/js/docente/global/panel_docente.js` (desacoplados los listeners antiguos del sidebar para delegar exclusivamente en `AsistenciaQRMenuGlobal`, conservando reloj, toasts, tooltips de tablas y búsqueda automática).
* **CSS de Coordinador (1):** `assets/css/coordinador/global/panel_coordinador.css` (delimitado `.sidebar.collapsed` a `@media (min-width: 861px)` y eliminado el segundo bloque duplicado de `.sidebar.collapsed` y pseudo-tooltips `::after`/`::before`).

### Eliminados (2):
* `coordinador/menu.php`
* `docentes/menu.php`

*(El módulo `estudiante/` y los archivos `includes/auth*.php` permanecieron 100% intactos, verificado con hashes SHA-256).*

---

## 4. Evidencia de Pruebas Ejecutadas

* **Sintaxis PHP (`php -l`) y JS (`node --check`):** 0 errores en todos los archivos creados y modificados.
* **Suite Funcional e Integral PHP (Post-Eliminación):** 377 aserciones aprobadas (0 errores) verificando la resolución física de `/menu.php` en las 12 vistas de Coordinador y 7 contextos de Docente, validez de todos los atributos `href` y `src` contra archivos reales en disco, estados activos, `aria-current="page"`, protección HTTP 404 en acceso directo y bloqueo RBAC cruzado.
* **Suites Unitarias y de Coexistencia JS (Node.js v20.20.2):** 22 aserciones unitarias sobre `menu.js` + pruebas de carga conjunta `menu.js` + `panel_coordinador.js` y `menu.js` + `panel_docente.js`, confirmando exactamente 1 listener activo por control (`#collapseSidebarBtn`, `#openSidebarBtn`, `#closeSidebarBtn`, `#sidebarOverlay`).
