# Bitácora: Consolidación y Depuración de Estilos CSS Duplicados del Sidebar (Fase 4B)

**Fecha:** 2026-11-20  
**Rol / Autor:** Antigravity / Gemini  
**Módulos intervenidos:** `assets/css/compartido/menu.css`, `assets/css/coordinador/global/panel_coordinador.css`, `assets/css/docente/global/panel_docente.css`

---

## 1. Objetivo

Ejecutar la **Fase 4B** de consolidación arquitectónica de estilos CSS en el sistema **ASISTENCIA QR**:
1. Trasladar al archivo central `menu.css` cualquier regla faltante específica de submódulos (`.sidebar .nav-link-pending`).
2. Remover los bloques históricos y duplicados del sidebar en `panel_coordinador.css` y `panel_docente.css`.
3. Preservar al 100% las estructuras de layout de página (`.dashboard-wrapper`, `.main-content`, `.main-content.sidebar-collapsed`, `.top-header`, etc.).
4. Garantizar la ausencia de regresiones visuales o funcionales en los portales de Coordinador y Docente.

---

## 2. Acciones Ejecutadas

### 2.1. Centralización de Reglas Faltantes en `menu.css`
- Se incorporaron las reglas `.sidebar .nav-link-pending` y su estado `:hover` en `assets/css/compartido/menu.css` utilizando las variables temáticas `--menu-hover-bg` y `--menu-text-bright`, garantizando que cualquier opción pendiente del menú conserve su estilo original verde menta suave (`#A7C9B4`).

### 2.2. Depuración en `panel_coordinador.css`
- **Bloque Principal del Menú:** Se eliminaron las líneas históricas 215 a 585 (371 líneas de reglas redundantes para `.sidebar`, `.brand`, `.brand-text`, `.sidebar.collapsed`, `.sidebar-floating-tooltip`, `.sidebar-nav`, `.nav-item a`, `.sidebar-footer`, `.logout-link`, etc.), reemplazándolas por un comentario apuntador hacia `menu.css`.
- **Estructura Conservada:** Se conservó intacto el contenedor `.main-content` y su estado colapsado `.main-content.sidebar-collapsed { margin-left: var(--sidebar-collapsed-width); }`, así como las variables en `:root` y los estilos de cabecera superior `.top-header`.
- **Overlay y Drawer Móvil:** Se removieron las definiciones redundantes de `.sidebar-overlay` y `.sidebar` en `@media (max-width: 860px)`, manteniendo intactos `.main-content`, `.menu-toggle-btn` y `.action-toast`.
- **Reducción:** -396 líneas (-8,560 bytes).

### 2.3. Depuración en `panel_docente.css`
- **Bloque Principal del Menú:** Se eliminaron las líneas históricas 127 a 542 (416 líneas de reglas redundantes para `.sidebar`, `.brand`, `.teacher-profile`, `.sidebar-nav`, `.nav-link-item`, `.logout-link`, `.sidebar.collapsed`, `.sidebar-floating-tooltip`, etc.), reemplazándolas por un comentario apuntador hacia `menu.css`.
- **Estructura Conservada:** Se agrupó formalmente `.main-content.sidebar-collapsed { margin-left: var(--sidebar-collapsed-width, 76px); }` junto a `.main-content`, conservando el layout de escritorio y responsive.
- **Overlay y Drawer Móvil:** Se removieron las definiciones redundantes de `.sidebar-overlay` y las reglas del sidebar en `@media (max-width: 860px)`, manteniendo intactos `.main-content, .main-content.sidebar-collapsed { margin-left: 0 !important; }`, `.menu-toggle-btn` y `.action-toast`.
- **Reducción:** -439 líneas (-9,624 bytes).

---

## 3. Métricas de Consolidación

| Archivo | Líneas Previas | Líneas Nuevas | Reducción Neta | Bytes Reducidos |
|---|---|---|---|---|
| `assets/css/compartido/menu.css` | 607 | 618 | +11 líneas | +236 B |
| `assets/css/coordinador/global/panel_coordinador.css` | 2,240 | 1,844 | -396 líneas | -8,560 B |
| `assets/css/docente/global/panel_docente.css` | 2,248 | 1,809 | -439 líneas | -9,624 B |
| **TOTAL** | **5,095** | **4,271** | **-824 líneas** | **-17,948 B** |

---

## 4. Evidencia de Pruebas

1. **Balance de Llaves CSS `{}`:**
   - `menu.css`: 66 abiertas / 66 cerradas (`Balance: True`).
   - `panel_coordinador.css`: 225 abiertas / 225 cerradas (`Balance: True`).
   - `panel_docente.css`: 312 abiertas / 312 cerradas (`Balance: True`).
2. **Suite Funcional Integral PHP (`test_post_eliminacion_integral.php`):**
   - 377 aserciones ejecutadas con 0 errores (resolución de rutas, RBAC, hashes `?v=`, enlaces físicos existentes).
3. **Suites Unitarias y de Coexistencia DOM/JS:**
   - `test_fase2a_coordinador.mjs`: 12 vistas de Coordinador integradas, 0 listeners duplicados, funciones de panel intactas.
   - `test_fase2b_docente.mjs`: `Cabecera.php` integrada, 0 listeners duplicados, funciones de panel intactas.
