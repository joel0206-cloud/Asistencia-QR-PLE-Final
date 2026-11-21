# Entrada de Trabajo: Centralización del Menú Lateral, Corrección de FOUC y Tooltips Flotantes

- **Fecha:** 2026-10-22
- **Autor / Agente:** Gemini 3.8 Flash (Pair Programming)
- **Alcance:** Menú lateral del Coordinador ([`coordinador/menu.php`](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/menu.php)) y su integración en los módulos del sistema.

---

## 1. Diagnóstico y Causa Raíz

1. **Parpadeo y expansión/contracción involuntaria al navegar:**
   - Anteriormente, el estado del menú solo se guardaba en `localStorage` (inaccesible para PHP antes de renderizar el HTML).
   - El servidor siempre generaba el HTML del `<aside class="sidebar">` y `<main class="main-content">` en estado expandido (270px).
   - Al cargar la página, un script en `DOMContentLoaded` le aplicaba la clase `collapsed` milisegundos después de que el navegador ya había pintado el menú expandido.
   - Dado que `.sidebar` y `.main-content` tienen transiciones CSS activas (`transition: all 0.25s`), cada navegación provocaba una contracción visible que daba la impresión de abrirse y cerrarse solo.

2. **Falla y recorte de los tooltips existentes:**
   - En `panel_coordinador.css`, las clases `.sidebar.collapsed` y `.sidebar-nav` tienen `overflow-x: hidden !important;`.
   - Los tooltips estaban implementados mediante pseudo-elementos `::after` posicionados en `left: calc(100% + 14px)`.
   - Debido al recorte de desbordamiento horizontal (`overflow-x: hidden`), los tooltips quedaban completamente invisibles/recortados.

---

## 2. Solución Implementada

1. **Centralización en `coordinador/menu.php`:**
   - Ubicación directa en la raíz de `coordinador/` (al mismo nivel que `PanelCoordinador.php`). Se prescinde de subcarpetas redundantes de includes dentro de coordinador.
   - Cálculo dinámico y seguro de rutas relativas según la ubicación del script en ejecución (`PanelCoordinador.php` vs submódulos `coordinador/{modulo}/`).
   - Auto-detección de `$seccionActiva` (`inicio`, `docentes`, `alumnos`, `niveles`, `grupos`, `periodos`).
   - Fallbacks seguros para datos del perfil del coordinador (`$nombreCoordMostrar`, `$inicialesCoordMostrar`).
   - Marcado de los 10 accesos institucionales con atributos accesibles y `data-tooltip`.

2. **Persistencia Sincronizada Servidor/Cliente (Cero FOUC):**
   - Al alternar el colapso del sidebar en `panel_coordinador.js`, el estado se guarda simultáneamente en `document.cookie` (`asistencia_qr_sidebar_collapsed=true/false; path=/; max-age=31536000; SameSite=Lax`) y en `localStorage`.
   - `menu.php` lee directamente `$_COOKIE['asistencia_qr_sidebar_collapsed']` e inyecta la clase `collapsed` en el `<aside>` y `sidebar-collapsed` en el `<main>` desde el servidor en el milisegundo cero.
   - Clase `.preload` en `<body>` y `#dashboardWrapper` que desactiva temporalmente las transiciones CSS durante la carga inicial de página y se retira en el primer `requestAnimationFrame`.

3. **Tooltips Flotantes Inmunes a Overflow:**
   - Elemento desacoplado `#sidebarFloatingTooltip` con `position: fixed; z-index: 99999;` en el DOM.
   - Controladores para `mouseenter`, `mouseleave`, `focusin` y `focusout` sobre `.nav-link-item`, `.logout-link` y `#collapseSidebarBtn`.
   - Posicionamiento dinámico mediante `getBoundingClientRect()` a la derecha del icono con flecha indicadora y contraste de alta visibilidad sobre fondo oscuro institucional.
   - Desactivación automática cuando el sidebar está expandido o en pantallas móviles.

---

## 3. Módulos Integrados

1. [PanelCoordinador.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/PanelCoordinador.php)
2. [AltaDocentes.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/docentes/AltaDocentes.php)
3. [Index.php (Alumnos)](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/alumnos/Index.php)
4. [Index.php (Niveles)](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/niveles/Index.php)
5. [Index.php (Grupos)](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/grupos/Index.php)
6. [Index.php (Periodos)](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/periodos/Index.php)

---

## 4. Pruebas Realizadas y Resultados

- **Sintaxis PHP:** `php -l` ejecutado en todos los archivos modificados con 0 errores.
- **Sintaxis JavaScript:** `node --check` ejecutado en `assets/js/coordinador/global/panel_coordinador.js` con 0 errores.
- **Pruebas HTTP Reales (cURL en servidor local :8000 con sesión activa):**
  - **Prueba 1 (Modo Expandido):** 6/6 módulos respondieron HTTP 200, sidebar expandido en servidor, `sidebar-collapsed` ausente, 10/10 tooltips presentes. (PASS)
  - **Prueba 2 (Modo Contraído):** 6/6 módulos respondieron HTTP 200, `<aside>` renderizado directamente con clase `collapsed`, `<main>` renderizado directamente con `sidebar-collapsed`, botón con `aria-expanded="false"`, 10/10 tooltips presentes. (PASS)
