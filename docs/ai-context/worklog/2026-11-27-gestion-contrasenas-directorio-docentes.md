# Bitácora de Trabajo: Visualización y Cambio de Contraseñas de Docentes desde Coordinación

**Fecha:** 2026-11-27  
**Módulo:** Coordinación - Gestión de Docentes (`coordinador/docentes/`) y Portal Docente (`docentes/CambiarContrasena.php`)  
**Responsable:** Antigravity  

---

## 1. Contexto y Requerimiento
El usuario solicitó:
1. Agregar una columna/campo en el Directorio de Docentes donde el Coordinador pueda consultar la contraseña del docente.
2. Quitar la opción/tarjeta efímera de credenciales que se mostraba temporalmente al dar de alta un maestro en el formulario individual (`FormularioRegistro.php`).
3. Permitir que el Coordinador pueda cambiar o asignar una nueva contraseña a cualquier docente directamente desde el Directorio.
4. Mantener la seguridad criptográfica: el sistema continúa autenticando a los docentes mediante `contrasena_hash` (bcrypt), mientras que la columna `contrasena_visible` permite al Coordinador auditar o proporcionar las credenciales.
5. Sincronizar el campo `contrasena_visible` cuando el docente actualice su propia contraseña en su portal (`docentes/CambiarContrasena.php`).

---

## 2. Cambios Implementados

### Base de Datos
- Se ejecutó migración DDL agregando la columna `contrasena_visible VARCHAR(255) NULL DEFAULT NULL AFTER contrasena_hash` en la tabla `usuarios`.
- Se actualizó `database/control_asistencia_ingles.sql` para reflejar la columna en el volcado estructural.

### Backend (`coordinador/docentes/`)
- `ConsultasDocentes.php`: Se incluyó `contrasena_visible` en la consulta `obtenerDocentes(...)`.
- `CrudDocentes.php`:
  - En `procesarAltaIndividual`: se inserta `:contrasena_visible => $contrasenaCreada` junto con `contrasena_hash`.
  - Se implementó la función `procesarCambioContrasenaDocente(PDO $pdo)` que valida CSRF, longitud (6-72 caracteres), y actualiza de forma atómica tanto `contrasena_hash` (bcrypt) como `contrasena_visible`.
- `ImportacionDocentes.php`: Al importar docentes vía archivo CSV, se inserta `:contrasena_visible => $doc['contrasena_plana']`.
- `AltaDocentes.php`:
  - Se atiende la acción `accion_cambiar_contrasena_docente` ejecutando `procesarCambioContrasenaDocente` con notificación toast `notificarActualizacionExitosa`.
  - Al completar un alta individual, se redirige inmediatamente al listado (`#listado`) con la notificación estándar.
  - Se incluyó el modal `ModalCambiarContrasenaDocente.php`.

### Vistas y Componentes
- `FormularioRegistro.php`: Se retiró la sección con la tarjeta de credenciales provisionales (`#alertaAltaExitosaDocente`), unificando la experiencia con notificaciones toast.
- `DirectorioDocentes.php`:
  - Se agregó la cabecera `Contraseña` a la tabla.
  - En cada fila se renderiza el componente interactivo con valor enmascarado `••••••••`, botón de ojo (mostrar/ocultar) y botón de copiado rápido al portapapeles. Para registros previos sin clave visible se muestra la insignia `No disponible`.
  - Se agregó en la columna de Acciones el botón con icono de llave (`.btn-table-action.key`) para abrir el modal de cambio de contraseña.
- `ModalCambiarContrasenaDocente.php`: Modal accesible que permite al Coordinador asignar una nueva contraseña al docente seleccionado con validaciones de seguridad y toggle de visibilidad.
- `docentes/CambiarContrasena.php`: Al cambiar la clave desde el portal docente, se actualiza simultáneamente `contrasena_visible`.

### Estilos y Frontend
- `assets/css/coordinador/alta_docentes.css` y `assets/css/compartido/modo_oscuro.css`:
  - Reglas visuales para `.ad-pass-toggle-wrap`, `.ad-pass-dots`, `.ad-pass-plain`, `.btn-table-action.key` y `.ad-pass-badge-legacy` en Tema Claro y Oscuro.
- `assets/js/coordinador/alta_docentes.js`:
  - Lógica para mostrar/ocultar y copiar contraseñas por fila.
  - Apertura, control accesible y cierre del modal `modalCambiarContrasenaDocente`.
