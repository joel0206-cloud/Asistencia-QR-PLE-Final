# Intervención: correcciones residuales de la fase 2.2

- Fecha: 2026-10-22
- Agente: Codex
- Objetivo: corregir los hallazgos residuales autorizados en la edición e
  importación de Docentes sin modificar el esquema ni los datos de MySQL.
- Estado: implementación y comprobaciones sin MySQL completadas; validación
  funcional autenticada en navegador y MySQL pendiente.

## Preservación y alcance

Antes de editar se revisaron las instrucciones, las tres skills pertinentes,
la memoria, el roadmap, la decisión técnica relacionada, el worklog de la fase
2, `git status` y los diffs afectados. El árbol ya contenía múltiples cambios
versionados y archivos sin seguimiento; se conservaron. No se ejecutaron
operaciones destructivas, migraciones, commit ni push.

## Archivos funcionales modificados

- `assets/js/coordinador/docentes/alta_docentes.js`
- `coordinador/docentes/AltaDocentes.php`
- `coordinador/docentes/CrudDocentes.php`
- `coordinador/docentes/FormularioImportacion.php`
- `coordinador/docentes/FuncionesDocentes.php`
- `coordinador/docentes/ImportacionDocentes.php`

También se actualizaron `docs/ai-context/PROJECT.md` y esta entrada de worklog.

## Cambios realizados

1. El modal de cambio de estado de Docentes conserva su estructura visual, pero
   ahora inserta el nombre y el número con `textContent` y nodos de texto.
2. La selección y el arrastre rechazan antes del envío extensiones distintas de
   CSV/TXT, más de un archivo y tamaños superiores a 5 MB. PHP conserva las
   mismas validaciones como autoridad.
3. La detección de cabecera compara las seis columnas de la plantilla oficial,
   normalizadas por mayúsculas y espacios. Una fila distinta se procesa como
   dato, aunque contenga fragmentos como `id` o `docente`.
4. La regla de 3 a 30 caracteres y caracteres `[A-Z0-9_-]` del alta individual
   se movió a una función compartida y se aplica también a la importación.
5. El resultado diferencia `exito`, `parcial`, `vacio`, `sin_cambios`,
   `sin_validos` y `error`. Los fallos de preparación, verificación o inserción
   no se presentan como éxito y los detalles internos solo se envían al log.
6. El resumen usa las notificaciones centrales con el mismo mensaje que el
   panel detallado. El detalle, las credenciales creadas y los errores por fila
   permanecen en la sesión hasta el primer GET posterior al PRG.
7. No se añadió una transacción global: se preservó el comportamiento existente
   de inserción por fila, por lo que una importación parcial conserva sus altas.

## Comprobaciones ejecutadas

- `php -l` en los cinco archivos PHP modificados: sin errores.
- `node --check` en `assets/js/coordinador/docentes/alta_docentes.js`: sin errores.
- 18 comprobaciones PHP sin base de datos: cabecera oficial y normalizada,
  conservación de `ID-001` y `DOCENTE01`, rechazo de falsos encabezados, regla
  del número docente y seis clasificaciones del resultado: aprobadas.
- 11 comprobaciones del procesador con PDO SQLite exclusivamente en memoria:
  archivo vacío, todas las filas inválidas, resultado parcial, inserciones de
  `ID-001` y `DOCENTE01`, duplicado, fallo total simulado, extensión incompatible
  y tamaño superior a 5 MB: aprobadas.
- Disponibilidad de MySQL: no se encontró un servicio MySQL/MariaDB y el puerto
  local 3306 no estaba accesible.

SQLite se utilizó solo como doble temporal para ejecutar el flujo del servidor;
no demuestra por sí solo compatibilidad funcional con MySQL.

## Casos funcionales pendientes

En un entorno aislado, con navegador, sesión autenticada y datos recuperables:

1. Abrir la confirmación con un nombre normal y con texto como
   `<img src=x onerror=alert(1)>`, comillas, acentos y una cadena larga. El texto
   debe mostrarse literalmente, el modal debe conservar su estructura y no debe
   ejecutarse HTML o JavaScript.
2. Seleccionar y arrastrar CSV/TXT válidos. La previsualización debe mostrar el
   nombre y tamaño y habilitar el botón. Repetir con XLSX/PDF, múltiples archivos
   y un archivo mayor de 5 MB; deben rechazarse con un mensaje claro.
3. Importar un archivo vacío, uno sin filas válidas, uno válido y uno parcial.
   El tipo, color, contadores y detalle deben coincidir y nunca debe mostrarse
   éxito con cero altas.
4. Probar números inválidos y duplicados contra MySQL. La importación debe usar
   la misma regla que el alta individual y respetar las restricciones reales.
5. Enviar un token CSRF inválido y acceder sin permiso de coordinador. La
   operación debe rechazarse sin escrituras ni exposición de detalles internos.
6. Recargar después de cada importación. El POST no debe repetirse y el panel
   detallado, las credenciales provisionales y la notificación deben consumirse
   una sola vez.

## Riesgos residuales

- Falta validar los eventos de selección y arrastre en los navegadores objetivo.
- Falta comprobar contra MySQL las restricciones reales, duplicados concurrentes
  y fallos de conexión durante una importación parcial.
- La importación sigue sin una transacción global por decisión de preservación;
  un fallo posterior no revierte docentes creados en filas anteriores.
- ERR-05 y la separación entre respaldo y esquema limpio no forman parte de esta
  intervención y permanecen pendientes de decisión.

## Confirmaciones de seguridad

- No se modificaron SQL de esquema, datos, cuentas ni contraseñas reales.
- No se cambiaron permisos, autenticación, helpers CSRF, exportaciones ni otros
  módulos.
- No se instalaron dependencias ni se eliminaron archivos.
