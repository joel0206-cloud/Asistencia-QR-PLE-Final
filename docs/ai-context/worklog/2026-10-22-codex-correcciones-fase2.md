# Intervención: correcciones funcionales y de seguridad de la fase 2

- Fecha: 2026-10-22
- Agente: Codex
- Objetivo: corregir de forma localizada los hallazgos ERR-01, ERR-02, ERR-03,
  ERR-04, ERR-09 y ERR-10, sin modificar el esquema ni los datos de MySQL.
- Estado: cambios implementados con validación estática; pruebas funcionales en
  navegador y MySQL pendientes.

## Estado previo preservado

El árbol ya contenía 12 archivos versionados modificados y 35 archivos sin
seguimiento. Se inspeccionaron los diffs de los archivos afectados y se
conservaron los cambios previos de navegación, exportaciones, diseño y memoria.
No se ejecutaron operaciones destructivas, migraciones, commit ni push.

## Archivos funcionales modificados

- `assets/js/coordinador/grupos/grupos.js`
- `coordinador/alumnos/CrudAlumnos.php`
- `assets/js/coordinador/docentes/alta_docentes.js`
- `coordinador/docentes/FormularioImportacion.php`
- `coordinador/docentes/ImportacionDocentes.php`
- `coordinador/docentes/AltaDocentes.php`

## Cambios realizados

1. El nombre de Grupo se construye con nodos DOM y `textContent`; ya no se
   concatena dentro de `innerHTML`.
2. La edición de Alumnos no incluye `estado` en el `UPDATE`, por lo que no puede
   activar o desactivar registros fuera del flujo específico de estado.
3. Los identificadores de la zona de importación de Docentes se alinearon con
   el HTML real, incluyendo la previsualización y el formulario.
4. La interfaz y los mensajes de importación anuncian CSV/TXT, que son los
   formatos realmente procesados. Las solicitudes directas de XLS/XLSX o PDF
   mantienen el aviso de conversión existente y no se procesan como compatibles.
5. La contraseña provisional del alta individual se conserva en una variable
   de sesión de consumo único, se muestra tras una redirección 303 y no aparece
   en la URL ni en mensajes de log.
6. El resultado de importación, incluidas las credenciales provisionales de los
   registros creados, usa el mismo patrón de sesión de consumo único y PRG.

## Verificaciones ejecutadas

- `php -l`: 52 de 52 archivos PHP sin errores.
- `node --check`: 6 de 6 archivos JavaScript sin errores.
- Comprobaciones estáticas dirigidas:
  - el modal de Grupos no asigna el nombre mediante `innerHTML`;
  - la edición de Alumnos no actualiza `estado`;
  - los cinco identificadores de importación coinciden entre HTML y JavaScript;
  - la interfaz y el error genérico anuncian solamente CSV/TXT;
  - los resultados sensibles se guardan, consumen y eliminan de la sesión;
  - el alta y la importación terminan en `redirigirPRG()` hacia su pestaña.
- Disponibilidad de MySQL: puerto 3306 no accesible.

## Pendientes y limitaciones

- Probar en navegador la selección, arrastre, previsualización y eliminación de
  archivos CSV/TXT.
- Ejecutar altas e importaciones con datos temporales recuperables en MySQL.
- Confirmar que las credenciales provisionales se muestran una sola vez después
  del PRG y desaparecen al recargar.
- Verificar visualmente el modal de Grupos con acentos, texto largo y una cadena
  que contenga etiquetas HTML.
- ERR-05 no se modificó: hace falta decidir si
  `database/control_asistencia_ingles.sql` es un respaldo con datos o si debe
  crearse y mantenerse un `database/schema.sql` limpio. Cambiar el volcado o
  permitir al inicializador modificar un coordinador existente excedería la
  preservación autorizada de cuentas y datos.

## Preservación

- No se modificó el esquema ni se escribieron registros en MySQL.
- No se cambiaron consultas de selección, filtros, permisos o exportaciones.
- No se instalaron dependencias.
- No se eliminaron archivos, cuentas, hashes ni datos.
