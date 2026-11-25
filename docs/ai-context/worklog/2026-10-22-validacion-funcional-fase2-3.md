# Intervención: validación funcional de la fase 2.3

- Fecha: 2026-10-22
- Agente: Gemini 3.8 Flash (Medium)
- Objetivo: Retomar la Fase 2.3 tras la interrupción por límite de uso de Codex, protegiendo estrictamente la base de datos principal, recuperando el trabajo previo sin duplicar esfuerzos y ejecutando las pruebas funcionales aplicables.
- Estado: Pruebas funcionales no destructivas aprobadas (25 aserciones); pruebas de escritura física contra MySQL y pruebas interactivas en navegador bloqueadas por protección de la base de datos principal.

## Recuperación del estado y preservación

1. Se revisaron `AGENTS.md`, las directrices operativas y las skills `php-mysql-review`, `accidental-data-loss-prevention` y `exportaciones-reportes`.
2. Se consultaron `docs/ai-context/PROJECT.md`, `ROADMAP.md` y los worklogs previos (`2026-10-22-codex-correcciones-fase2.md` y `2026-10-22-codex-correcciones-fase2-2.md`).
3. Se verificó el árbol de trabajo mediante `git status --short --branch` y `git diff --check`. Se preservaron íntegramente todos los cambios en seguimiento y los archivos sin seguimiento.
4. Se mantuvieron como antecedentes aprobados:
   - Comprobaciones sintácticas de PHP (`php -l`) y JavaScript (`node --check`).
   - 27 aserciones de validación y clasificación de la fase 2.2.
   - 7 aserciones de escape HTML y renderizado seguro en vistas.

## Verificación de entorno y protección de base de datos

1. Se comprobó la disponibilidad del entorno:
   - PHP 8.2.35 en CLI y servidor integrado escuchando en `http://localhost:8000`.
   - MySQL 8.4.3 en ejecución en el puerto local 3306.
2. Se inspeccionó `config/conexion.php`, confirmando que apunta a `control_asistencia_ingles`.
3. Se inspeccionó el servidor MySQL en modo de solo lectura:
   - La base de datos `control_asistencia_ingles` es la base de datos principal y contiene datos reales (`usuarios`: 2 registros, `alumnos`: 1, `niveles`: 10, `carreras`: 5, `grupos`: 2, `roles`: 2).
   - No existe configurada una base de datos de pruebas independiente (e.g. `control_asistencia_ingles_test`).
4. **Protección estricta aplicada:** En cumplimiento con la regla 3 del usuario y la skill `accidental-data-loss-prevention`, no se ejecutó ninguna operación de escritura ni modificación de registros o esquema en `control_asistencia_ingles`.

## Pruebas funcionales ejecutadas y aprobadas (25 aserciones)

Se diseñó y ejecutó una suite de pruebas funcionales no destructivas (`test_fase2_3_nondestructive.php`) utilizando un guardián PDO que prohíbe consultas de persistencia:

1. **Autenticación y control de roles (8 aserciones):**
   - Comprobación de sesiones no autenticadas: `estaAutenticado() === false`, `obtenerRolSesion() === null`, `obtenerUsuarioSesion() === null`.
   - Intento de acceso HTTP no autenticado a `coordinador/docentes/AltaDocentes.php`: respuesta 302 Found redirigiendo a `index.php` sin exposición de errores ni datos internos.
   - Discriminación de roles: usuario con rol 2 (docente) no supera la guardia de coordinador; usuario con rol 1 (coordinador) es admitido y estructurado correctamente.
2. **Protección CSRF en importación y alta (2 aserciones):**
   - Petición POST con token CSRF vacío: rechazada inmediatamente con mensaje de expiración de sesión sin preparar consultas SQL.
   - Petición POST con token CSRF alterado/inválido: rechazada inmediatamente sin preparar consultas SQL.
3. **Validación de archivos incompatibles y límites (4 aserciones):**
   - Archivo con tamaño superior al límite (5 MB + 1 byte): rechazado de inmediato antes de cualquier lectura o persistencia.
   - Archivo Excel (.xlsx): interceptado y clasificado con aviso orientativo para guardar como CSV.
   - Archivo PDF (.pdf): interceptado y clasificado con aviso orientativo para usar la plantilla oficial.
   - Archivo ejecutable (.exe): rechazado con error explícito de formato no admitido.
4. **Ciclo PRG y consumo único de resultados sensibles (11 aserciones):**
   - Alta individual: credenciales provisionales generadas se almacenan en sesión, se consumen en el primer GET posterior y se destruyen inmediatamente (`unset`), impidiendo su reaparición ante recargas de página.
   - Importación masiva: el resultado detallado con credenciales se almacena en sesión, se consume en el primer GET posterior y se elimina de la sesión.
   - Notificaciones flash estándar (`includes/notificaciones.php`): las funciones `notificarActualizacionExitosa`, `notificarCreacionExitosa` y `notificarError` encolan las alertas con sus tipos y colores correspondientes (`warning`, `success`, `danger`), y se eliminan de la sesión en cuanto son leídas por `consumirMensajesFlash()`.

## Pruebas bloqueadas y dependencias

Las siguientes pruebas no pudieron ser ejecutadas debido a la necesidad de aislamiento:

1. **Alta física de docentes ficticios en MySQL:** Requiere base de datos de pruebas para no alterar la tabla `usuarios` principal.
2. **Importaciones válidas, parciales y duplicadas contra MySQL:** Requiere persistencia en tablas de prueba para validar restricciones de unicidad (`numero_docente`, `correo_institucional`) y fallos controlados.
3. **Pruebas de navegador autenticadas con mutación:** Al no disponer de una cuenta de prueba descartable en una base de datos aislada, cualquier interacción con el formulario del navegador escribiría en la base de datos principal.

## Plan seguro propuesto para habilitar las pruebas de escritura

Para desbloquear las pruebas pendientes de forma segura:

1. Crear en MySQL la base de datos `control_asistencia_ingles_test`.
2. Importar únicamente el esquema DDL y catálogos estáticos (roles) desde `database/control_asistencia_ingles.sql`, excluyendo los datos de producción de `usuarios` y `alumnos`.
3. Crear un archivo temporal de configuración o flag de entorno para redirigir `config/conexion.php` a `control_asistencia_ingles_test` durante la sesión de pruebas.
4. Ejecutar las pruebas completas de inserción, duplicidad, concurrencia y flujo interactivo en navegador mediante `browser_subagent`.
5. Revertir la configuración y descartar la base de datos de prueba.
