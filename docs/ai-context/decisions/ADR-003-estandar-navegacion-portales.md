# ADR-003: Estándar Obligatorio de Navegación Semántica (`<nav>`) por Portal

- **Fecha:** 2026-11-14
- **Estado:** Aceptada
- **Alcance:** Todos los portales del sistema (`coordinador/`, `docentes/`, `estudiante/` y pantallas públicas de acceso)

---

## 1. Contexto

El sistema ASISTENCIA QR está dividido en cuatro ámbitos de interfaz:
1. Portal de Coordinación (`coordinador/`).
2. Portal de Docentes (`docentes/`).
3. Portal Estudiantil (`estudiante/`).
4. Pantallas públicas de acceso y activación (`index.php`, `login.php`, `matricula.php`, `activar_cuenta.php`).

Mientras que los portales de Coordinador y Docente contaban con componentes centralizados (`coordinador/menu.php`, `docentes/menu.php` y `docentes/Cabecera.php`), las vistas del estudiante y las pantallas públicas utilizaban contenedores `<div class="top-nav-bar">` manuales en cada archivo. Para permitir el trabajo colaborativo en paralelo sin que distintos integrantes creen variantes de navegación incompatibles, se estandariza un único componente `<nav>` reutilizable por portal.

---

## 2. Decisión y Reglas Obligatorias

1. **Componente único por portal (prohibido crear variantes locales):**
   - **Coordinador:** `coordinador/menu.php` (`<nav class="sidebar-nav" aria-label="Navegación principal">`) y `<nav class="breadcrumb-nav" aria-label="Ruta de navegación">`.
   - **Docente:** `docentes/menu.php` (`<nav class="sidebar-nav" aria-label="Navegación principal">`) e inclusión vía `docentes/Cabecera.php` (`<nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">`).
   - **Alumno:** `estudiante/menu.php` (`<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">`).
   - **Públicas:** `includes/nav_publico.php` (`<nav class="top-nav-bar public-nav" aria-label="Navegación de acceso">`).

2. **Criterios de accesibilidad y semántica:**
   - Todo bloque de navegación debe emplear la etiqueta `<nav>` con un atributo `aria-label` claro y único por región.
   - El ítem o enlace que corresponda a la vista actual debe incluir la clase `.active` y el atributo `aria-current="page"`.

3. **Mantenimiento centralizado:**
   - Cualquier ajuste en enlaces, iconos, rutas o etiquetas de navegación debe realizarse exclusivamente en el archivo compartido del portal (`coordinador/menu.php`, `docentes/menu.php`, `estudiante/menu.php` o `includes/nav_publico.php`) y en su hoja CSS correspondiente (`panel_coordinador.css`, `panel_docente.css` o `login.css`).
   - Queda prohibido copiar y pegar el marcado `<nav>` dentro de vistas individuales.

---

## 3. Referencia de Implementación

Consultar la guía completa de integración y ejemplos de `require_once` en `docs/NAVEGACION_ESTANDAR.md`.
