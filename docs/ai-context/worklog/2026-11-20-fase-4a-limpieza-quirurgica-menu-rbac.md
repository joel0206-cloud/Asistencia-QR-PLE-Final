# Bitácora: Limpieza Quirúrgica del Menú Global RBAC (Fase 4A)

**Fecha:** 2026-11-20  
**Rol / Autor:** Antigravity / Gemini  
**Módulos intervenidos:** `menu.php`, `assets/css/compartido/menu.css`, `assets/css/compartido/mobile.css`, `assets/css/coordinador/global/panel_coordinador.css`, `assets/js/coordinador/global/panel_coordinador.js`

---

## 1. Objetivo

Ejecutar la **Fase 4A** de depuración quirúrgica de bajo riesgo en el sistema de navegación global centralizada RBAC:
1. Eliminar selectores y reglas `.coordinator-profile` en `panel_coordinador.css`, `menu.css` y `mobile.css`.
2. Eliminar reglas contradictorias y obsoletas `.collapse-sidebar-btn` en `panel_coordinador.css`.
3. Eliminar regla huérfana `.brand-icon-mobile` en `mobile.css`.
4. Eliminar listener huérfano `.feature-item-pending` en `panel_coordinador.js`.
5. Depurar la pseudo-clase inexistente `:not(#btnToggleSidebar)` de los selectores de tooltips en `panel_coordinador.js`.
6. Simplificar la llamada redundante de `obtenerVersionRecurso()` en `menu.php`.

---

## 2. Archivos Intervenidos (5)

* `menu.php`: Simplificados 2 bloques ternarios anidados de versionado para invocar directamente `obtenerVersionRecurso()`.
* `assets/css/compartido/menu.css`: Podado `.coordinator-profile` de los selectores agrupados de perfil en sidebar y sidebar colapsado.
* `assets/css/compartido/mobile.css`: Eliminadas las reglas `.brand-icon-mobile` y `.sidebar.collapsed .coordinator-profile`.
* `assets/css/coordinador/global/panel_coordinador.css`: Eliminadas 2 reglas `.collapse-sidebar-btn` y 2 reglas `.coordinator-profile`.
* `assets/js/coordinador/global/panel_coordinador.js`: Eliminado el bucle de listeners `pendingFeatureItems` y depurado `:not(#btnToggleSidebar)` en los eventos de tooltips.

---

## 3. Límites Respetados

* **Fase 4B Diferida:** Los bloques extensos de CSS de sidebars en `panel_coordinador.css` y `panel_docente.css` se mantuvieron 100% intactos para una fase posterior con auditoría visual.
* **Archivos Protegidos:** `panel_docente.css`, `panel_docente.js`, `menu.js`, `modo_oscuro.*`, `estudiante/` y los archivos de autenticación `includes/auth*.php` permanecieron completamente inalterados.
* **Copia de seguridad:** Respaldados los 5 archivos con manifiesto SHA-256 en `scratch/backup_fase4a/manifest_pre_fase4a.json`.

---

## 4. Evidencia de Pruebas

* `php -l menu.php`: 0 errores de sintaxis.
* `node --check assets/js/coordinador/global/panel_coordinador.js`: 0 errores de sintaxis.
* Balance de llaves `{}`: Comprobado en `menu.css` (64/64), `mobile.css` (240/240) y `panel_coordinador.css` (277/277).
* Suite Integral Post-Eliminación (`test_post_eliminacion_integral.php`): 377 aserciones aprobadas sin errores.
* Suites DOM de Coordinador y Docente (`test_fase2a_coordinador.mjs`, `test_fase2b_docente.mjs`): Aprobadas sin listeners duplicados ni regresiones.
