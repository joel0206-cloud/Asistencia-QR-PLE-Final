# ADR-002: Estándar Institucional para Módulos de ASISTENCIA QR

- **Fecha:** 2026-10-21
- **Estado:** Aceptada
- **Módulos de Referencia:** Docentes, Niveles, Grupos
- **Módulo Unificado en esta Fase:** Alumnos

---

## 1. Contexto

La aplicación ASISTENCIA QR cuenta con módulos consolidados (`Docentes`, `Niveles`, `Grupos`) que establecieron un lenguaje visual, mecanismos de confirmación y flujos de notificación transversal. Para evitar fragmentación visual y disparidad de comportamientos entre módulos actuales y futuros (como Periodos Escolares, Asignaciones, Asistencia, etc.), se formaliza este estándar técnico e institucional.

---

## 2. Decisión y Especificaciones Obligatorias

### A. Botones de Acciones en Tablas y Directorios

1. **Estructura y Composición:**
   - Todo botón de acción en tablas debe incluir **icono SVG representativo** y **etiqueta de texto descriptiva** (no usar botones de solo icono sin texto en acciones principales).
   - Ancho mínimo sugerido para la columna "Acciones": `200px` a `220px`.
   - Contenedor flexible con alineación centrada y espaciado consistente: `.table-actions-cell { display: flex; align-items: center; justify-content: center; gap: 0.5rem; }`.

2. **Paleta y Clases Institucionales:**
   - **Editar:** Botón azul institucional.
     - Clase CSS: `.btn-table-action.edit`
     - Color de texto/icono: `#2563eb` (azul medio)
     - Fondo: `#eff6ff` (azul muy suave)
     - Borde: `1px solid #bfdbfe`
     - Hover: fondo `#dbeafe`, borde `#93c5fd`, color `#1d4ed8`
   - **Activar:** Botón verde institucional.
     - Clase CSS: `.btn-table-action.toggle-activate`
     - Color de texto/icono: `#059669` (verde esmeralda)
     - Fondo: `#ecfdf5` (verde muy suave)
     - Borde: `1px solid #a7f3d0`
     - Hover: fondo `#d1fae5`, borde `#6ee7b7`, color `#047857`
   - **Desactivar:** Botón rojo institucional.
     - Clase CSS: `.btn-table-action.toggle-deactivate`
     - Color de texto/icono: `#dc2626` (rojo)
     - Fondo: `#fef2f2` (rojo muy suave)
     - Borde: `1px solid #fecaca`
     - Hover: fondo `#fee2e2`, borde `#fca5a5`, color `#b91c1c`

3. **Regla de Visualización por Estado:**
   - **Registro Activo:** Mostrar botón **Editar** y botón **Desactivar**.
   - **Registro Inactivo:** Mostrar botón **Editar** y botón **Activar**.

---

### B. Confirmaciones de Cambio de Estado y Eliminación

1. **Prohibición de Diálogos Nativos:**
   - Queda estrictamente prohibido el uso de `window.confirm()`, `window.alert()` o cuadros de diálogo nativos del navegador.

2. **Modal Institucional Accesible:**
   - Toda acción que mute el estado o elimine información debe abrir un modal de confirmación estructurado con el diseño institucional.
   - El modal debe incorporar:
     - Cabecera con título claro e icono descriptivo de advertencia (`modal-alumnos-icon-warning` o equivalente temático).
     - Cuerpo con texto explícito indicando la acción exacta y el nombre o identificador del registro afectado.
     - Advertencia contextual sobre el alcance del cambio (por ejemplo, suspensión de acceso o revocación de asignaciones).
     - Botón de cancelación (`.btn-secondary`) que cierre el modal sin ejecutar peticiones al servidor.
     - Botón de acción con color semántico:
       - Para **Desactivar / Eliminar:** Botón rojo (`.btn-danger`, `#dc2626`).
       - Para **Activar:** Botón verde (`.btn-success`, `#059669`).
   - Accesibilidad obligatoria: soporte para cierre con tecla `Escape`, clic sobre el overlay y foco accesible.

3. **Ejecución y Flujo del Envío:**
   - El envío hacia el servidor se efectúa exclusivamente cuando el usuario confirma dentro del modal.
   - El formulario debe incluir obligatoriamente el token CSRF (`csrf_token`) y el identificador del registro.

---

### C. Notificaciones Transversales y Mensajes Flash

1. **Reutilización Exclusiva del Sistema Central:**
   - No se deben construir sistemas independientes de notificación por módulo.
   - Toda notificación se canaliza a través de `includes/notificaciones.php`, estilizada por `assets/css/coordinador/global/panel_coordinador.css` y controlada por `assets/js/coordinador/global/panel_coordinador.js`.

2. **Matriz Obligatoria de Colores y Clases:**

| Operación | Color Semántico | Clase Visual CSS | Función en `notificaciones.php` |
|---|---|---|---|
| Crear registro exitosamente | Verde | `toast-success` | `notificarCreacionExitosa($tipo, $nombre)` |
| Activar registro | Verde | `toast-success` | `notificarActivacionExitosa($tipo, $nombre)` |
| Actualizar / Editar registro | Amarillo / Ámbar | `toast-warning` | `notificarActualizacionExitosa($tipo, $nombre)` |
| Desactivar registro | Rojo | `toast-danger` | `notificarDesactivacionExitosa($tipo, $nombre)` |
| Eliminar registro (si aplica) | Rojo | `toast-danger` | `notificarEliminacionExitosa($tipo, $nombre)` |
| Error de validación u operación | Rojo | `toast-danger` | `notificarError($mensaje)` |

3. **Patrón Post/Redirect/Get (PRG) y Flash Único:**
   - Toda petición POST que altere estado debe concluir con una redirección HTTP mediante `redirigirPRG($url)`.
   - Las notificaciones flash residen en `$_SESSION['flash_notification']` y se eliminan inmediatamente tras ser consumidas en la vista mediante `renderizarContenedorNotificaciones()`.
   - Si una operación es rechazada por fallas de validación en el servidor, no debe emitirse notificación de éxito; debe emitirse `notificarError()` o registrarse en la lista de errores del formulario.

---

### D. Seguridad, Integridad y Base de Datos

1. **Protección CSRF:**
   - Todo formulario POST debe incluir un campo oculto con `csrf_token` generado con `bin2hex(random_bytes(32))`.
   - La validación en el controlador debe utilizar `hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')`.

2. **Consultas PDO y Sentencias Preparadas:**
   - Todas las consultas a MySQL deben ejecutarse mediante PDO con parámetros vinculados (`execute([':param' => $valor])`).
   - Jamás concatenar variables externas directamente en sentencias SQL.

3. **Integridad de Datos y Registros Históricos:**
   - Priorizar el **borrado lógico** (`estado = 'Inactivo'`) sobre el borrado físico (`DELETE`), con el fin de preservar la trazabilidad de asistencias y asignaciones históricas.
   - No alterar el esquema de base de datos ni eliminar tablas/columnas sin autorización expresa.

4. **Prevención de Exposición de Errores:**
   - En caso de excepción (`PDOException`), registrar el detalle en el log del servidor (`error_log`) y devolver al usuario un mensaje comprensible y seguro sin exponer nombres de tablas, columnas o consultas SQL.

---

## 3. Consecuencias y Guía para Nuevos Módulos

- Al construir o refactorizar un módulo (ej. Periodos Escolares, Asignaciones, Asistencias):
  1. Utilizar los estilos base de `panel_coordinador.css`.
  2. Implementar los botones de la tabla con las clases `.btn-table-action.edit`, `.toggle-activate` y `.toggle-deactivate`.
  3. Vincular los formularios de cambio de estado al modal institucional de confirmación.
  4. Emitir las alertas con las funciones específicas de `includes/notificaciones.php`.
  5. Asegurar el flujo PRG en cada controlador de escritura.
