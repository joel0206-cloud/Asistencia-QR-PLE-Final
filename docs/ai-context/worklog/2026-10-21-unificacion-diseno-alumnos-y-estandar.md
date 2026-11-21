# Bitácora de Intervención: Unificación de Diseño de Alumnos y Estándar Institucional

- **Fecha:** 21 de Octubre de 2026
- **Autor:** Antigravity / Gemini
- **Alcance:** Corrección de estilos en Alumnos, resolución de overflow en menú colapsado y formalización del estándar de desarrollo

---

## 1. Contexto y Objetivos

El usuario solicitó:
1. Eliminar la barra de desplazamiento horizontal innecesaria que aparecía en el sidebar colapsado.
2. Unificar el diseño del módulo de Alumnos con el patrón visual institucional establecido en Docentes, Niveles y Grupos (botones de acción con icono y texto: Editar en azul, Desactivar en rojo, Activar en verde; tabla, tarjetas de indicadores, modales y filtros).
3. Asegurar la estandarización de notificaciones transversales respetando la matriz de colores (verde para creación/activación, amarillo para edición/actualización, rojo para desactivación/eliminación/errores) y el flujo PRG.
4. Formalizar el estándar para futuros módulos sin alterar Docentes, Niveles ni Grupos, ni modificar el esquema o los datos de MySQL.

---

## 2. Archivos Modificados

### A. Estilos Globales
- **`assets/css/coordinador/global/panel_coordinador.css`:**
  - Se eliminó el desbordamiento horizontal en el sidebar colapsado agregando `overflow-x: hidden !important;` en `.sidebar`, `.sidebar.collapsed`, `.sidebar-nav` y `.sidebar-footer`.
  - Se ocultaron los tooltips inactivos mediante `visibility: hidden;` en los pseudo-elementos `::after` y `::before` de los enlaces, activándolos solo en hover (`visibility: visible;`).
  - Se configuró scrollbar vertical delgado (`width: 5px`, transparente con thumb suave).
  - Se añadieron las clases visuales de iconos para tarjetas: `.card-icon-box.alumnos` (teal/turquesa) y `.card-icon-box.periodos` (rosa).

### B. Módulo de Alumnos
- **`assets/css/coordinador/alumnos/alumnos.css`:**
  - Se reestructuró y unificó con los módulos de Grupos y Niveles.
  - Se crearon las clases `.btn-table-action.edit`, `.btn-table-action.toggle-activate` y `.btn-table-action.toggle-deactivate` con icono SVG y texto visible.
  - Se estilizó la celda `.table-actions-cell` con ancho flexible, padding balanceado y estados `:hover`.
  - Se homogeneizaron las tarjetas de métricas (`.tarjeta-metrica`, `.stat-chip`), barra de búsqueda y filtros (`.toolbar-alumnos`), tabla y encabezados (`.tabla-alumnos`) y modales (`.modal-alumnos`, `.modal-contenido`, `.btn-danger`, `.btn-success`, `.btn-secondary`).
- **`coordinador/alumnos/Index.php`:**
  - Se ajustó el ancho de la columna "Acciones" a `220px`.
  - Se actualizaron los botones de acción para mostrar icono y texto:
    - Alumno activo: botón **Editar** (azul) y botón **Desactivar** (rojo).
    - Alumno inactivo: botón **Editar** (azul) y botón **Activar** (verde).
  - Se adaptó el modal de confirmación con icono de advertencia, botón `.btn-danger` para desactivación y `.btn-secondary` para cancelar.
- **`assets/js/coordinador/alumnos/alumnos.js`:**
  - Se sincronizaron las clases dinámicas del botón de confirmación en el modal (`.btn-danger` en desactivación y `.btn-success` en activación).

---

## 3. Archivos Creados (Documentación de Estándar)

- **`docs/ai-context/decisions/ADR-002-estandar-institucional-modulos.md`:**
  - Especificación formal para futuros módulos: botones de acción (icono + texto + colores institucionales), modales accesibles (prohibición de `window.confirm()`), matriz de colores de notificaciones transversales (`includes/notificaciones.php`), flujo PRG y directrices de seguridad (PDO, CSRF, integridad histórica).

---

## 4. Estado de Validación y Pruebas

- **Comprobación sintáctica PHP (`php -l`):**
  - `coordinador/alumnos/Index.php`: Sin errores sintácticos (`No syntax errors detected`).
- **Comprobación sintáctica JavaScript (`node -c`):**
  - `assets/js/coordinador/alumnos/alumnos.js`: Sintaxis 100% válida.
  - `assets/js/coordinador/global/panel_coordinador.js`: Sintaxis 100% válida.
- **Pruebas de red y servidor web:**
  - Servidor PHP local en `http://localhost:8000`: Respondiendo adecuadamente HTTP 302 hacia autenticación para solicitudes no autenticadas, y sirviendo estilos CSS con código HTTP 200 OK.
- **Prueba en navegador:**
  - Se intentó automatización mediante Playwright (`browser_subagent`), pero el sandbox no pudo descargar el binario del driver debido a error HTTP 404 en los repositorios de Azure CDN de Playwright. Queda pendiente la verificación visual directa por parte del usuario en su navegador habitual.
- **Base de datos:**
  - Se mantuvo 100% intacta, sin alteración de datos existentes, sin cambios de esquema y sin ejecución de DDL.
- **Módulos de referencia:**
  - Docentes, Niveles y Grupos no fueron modificados ni refactorizados.

---

## 5. Corrección de Métricas Estadísticas de Alumnos

- **Causa raíz:** En `coordinador/alumnos/ConsultasAlumnos.php`, la función `obtenerEstadisticasAlumnos()` retornaba las claves `'total'`, `'activos'`, `'inactivos'` y `'con_asignacion'`. Sin embargo, `coordinador/alumnos/Index.php` consumía `$stats['total_alumnos']`, `$stats['alumnos_activos']`, `$stats['alumnos_inactivos']` y `$stats['carreras_representadas']`. Al no coincidir las claves, el operador `?? 0` evaluaba a `0`. Además, la cuarta tarjeta no incluía en SQL la consulta de `COUNT(DISTINCT id_carrera)`.
- **Archivos corregidos:**
  - `coordinador/alumnos/ConsultasAlumnos.php`: Se actualizó la consulta SQL para calcular `COUNT(*) AS total`, `SUM(CASE WHEN estado = 'Activo' THEN 1 ELSE 0 END) AS activos`, `SUM(CASE WHEN estado = 'Inactivo' THEN 1 ELSE 0 END) AS inactivos` y `COUNT(DISTINCT id_carrera) AS carreras_representadas`. Se retornan tanto las claves canónicas como los alias descriptivos para compatibilidad total.
  - `coordinador/alumnos/Index.php`: Se aseguraron los enlaces bidireccionales con fallback (`$stats['total'] ?? $stats['total_alumnos'] ?? 0`, etc.).
- **Pruebas ejecutadas:**
  - `php -l`: Sintaxis 100% válida en ambos archivos.
  - Script de validación en runtime: Comprobó coincidencia exacta de métricas con el estado de la BD (`total = 1`, `activos = 1`, `inactivos = 0`, `carreras_representadas = 1`), suma matemática `activos + inactivos == total`, e independencia total de los filtros de búsqueda en el listado.

