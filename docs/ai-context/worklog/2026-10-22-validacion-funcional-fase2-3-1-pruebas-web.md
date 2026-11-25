# Intervención: Validación funcional HTTP y web (Fase 2.3.1)

- Fecha: 2026-10-22
- Agente: Gemini 3.8 Flash (Medium)
- Objetivo: Ejecutar las pruebas funcionales web y HTTP del módulo de docentes en un servidor secundario aislado (puerto 8001) conectado a `control_asistencia_ingles_test`, manteniendo intacta la base de datos principal y el servidor del puerto 8000.
- Estado: 26 aserciones de pruebas funcionales HTTP aprobadas al 100%; base de datos principal 100% intacta; limpieza estricta por ID exacto verificada; pruebas de navegador automatizado registradas con limitación de red en el entorno (descarga de Playwright 404), distinguidas claramente de las pruebas HTTP.

## Condiciones previas verificadas

1. **Revisión de estado y directrices:**
   - Se ejecutó `git status --short --branch` y se revisaron los diffs. Se preservaron íntegramente todos los archivos en seguimiento y sin seguimiento.
   - Se leyeron `AGENTS.md`, la skill `accidental-data-loss-prevention` y `docs/ai-context/PROJECT.md`.
2. **Conmutación segura de base de datos en `config/conexion.php`:**
   - Se modificó únicamente la asignación de base de datos a `$db = getenv('DB_NAME') ?: 'control_asistencia_ingles';`.
   - Se mantuvo intacto el valor predeterminado, credenciales (`root`, password vacío), host y charset.
   - Se comprobó mediante `verify_connection_switch.php` que la conexión habitual (sin `DB_NAME`) selecciona `control_asistencia_ingles` y que al definir la variable de entorno selecciona `control_asistencia_ingles_test`.
3. **Servidores aislados:**
   - Servidor del puerto 8000 (PID 21212) conservado intacto sin reinicios.
   - Servidor de pruebas iniciado en el puerto 8001 con la variable de entorno `DB_NAME=control_asistencia_ingles_test` asignada exclusivamente a dicho subproceso.
4. **Verificación de base de datos activa antes de pruebas:**
   - Se verificó mediante `SELECT DATABASE()` que el proceso de prueba y el servidor web estuvieran apuntando a `control_asistencia_ingles_test`.

## Resultados de las pruebas funcionales HTTP (26 aserciones aprobadas)

Se ejecutó la suite `test_fase2_3_http.php` contra `http://localhost:8001`, evaluando los 10 casos autorizados:

1. **Caso 1 — Inicio de sesión del coordinador ficticio (3 aserciones):**
   - Página de login responde HTTP 200 OK.
   - Extracción y validación de token CSRF.
   - POST con credenciales válidas (`coordinador.test@itsjc.edu.mx` / `CoordTest2026!`) responde con redirección HTTP 302 hacia `coordinador/PanelCoordinador.php` y regeneración segura de sesión (`session_regenerate_id`).
2. **Caso 2 — Guardias de autenticación y roles (3 aserciones):**
   - Acceso sin cookie de sesión a `coordinador/docentes/AltaDocentes.php` bloqueado con HTTP 302 hacia `index.php`.
   - Acceso con cookie de sesión de coordinador responde HTTP 200 OK.
   - Renderizado completo de la interfaz de Gestión de Docentes.
3. **Caso 3 — Alta individual de docente por HTTP (3 aserciones):**
   - Obtención de token CSRF para alta.
   - POST de registro individual exitoso con redirección PRG (HTTP 303 hacia `AltaDocentes.php#individual`).
   - Persistencia física de `TEST-WEB-001` verificada en MySQL `control_asistencia_ingles_test`.
4. **Caso 4 — Rechazo de duplicados por HTTP (2 aserciones):**
   - POST con número de docente duplicado (`TEST-WEB-001`): respondido con HTTP 200 y mensaje en formulario `"Ya existe un usuario con el número de docente proporcionado."`.
   - POST con correo institucional duplicado: respondido con HTTP 200 y mensaje `"El correo institucional ingresado ya está registrado por otro docente o usuario."`.
5. **Caso 5 — Protección CSRF por HTTP (1 aserción):**
   - POST con token CSRF inválido o alterado: rechazado de inmediato por validación de seguridad.
6. **Caso 6 — Importación CSV por HTTP (multipart/form-data) (6 aserciones):**
   - Importación de CSV válido con 2 docentes (`TEST-WEB-010`, `TEST-WEB-011`): responde HTTP 303 PRG hacia `#masivo`.
   - Verificación de inserción física de ambos docentes en MySQL de pruebas.
   - Importación de CSV vacío (únicamente encabezado): responde HTTP 303 PRG y muestra aviso `"El archivo no contiene filas de datos para procesar."`.
   - Importación de CSV parcial (1 válido `TEST-WEB-020`, 1 duplicado `TEST-WEB-001`, 1 con formato inválido de teléfono): responde HTTP 303 PRG.
   - Verificación de persistencia física de `TEST-WEB-020` en MySQL.
7. **Caso 7 — Patrón POST/Redirect/GET (1 aserción):**
   - Todas las peticiones POST exitosas respondieron con redirección HTTP 302/303, evitando el reenvío de formularios.
8. **Caso 8 — Consumo único de credenciales provisionales y resultados sensibles (2 aserciones):**
   - Tras la redirección, el primer GET muestra el bloque de resultados con el detalle de la importación y credenciales provisionales.
   - El segundo GET (recarga manual) destruye el bloque de alerta de importación y credenciales de la sesión (`unset`), impidiendo su exposición ante recargas.
9. **Caso 9 — Notificaciones flash y detalle de errores por fila (2 aserciones):**
   - Primer GET renderizó la notificación flash estándar de advertencia (`toast-warning`) informando que se registraron docentes y otros fueron omitidos.
   - Se presentó en la vista el detalle específico de la fila omitida (Fila 4 con teléfono celular no válido).
10. **Caso 10 — Ausencia de errores PHP y trazas (1 aserción):**
    - Se comprobó que ninguna de las respuestas HTML expuso avisos PHP (`Notice`, `Warning`, `Fatal error`) ni trazas SQL (`SQLSTATE`).

## Limpieza de datos y preservación de base principal

- **Identificadores exactos registrados y eliminados:** `TEST-WEB-001`, `TEST-WEB-010`, `TEST-WEB-011`, `TEST-WEB-020`.
- **Verificación previa a la limpieza:** Se verificó mediante `SELECT DATABASE()` que la conexión activa apuntaba exactamente a `control_asistencia_ingles_test`.
- **Eliminación:** Ejecutada con `DELETE FROM usuarios WHERE numero_docente IN (...)`, eliminando exactamente los 4 registros creados.
- **Verificación de la base principal:** Se comparó el recuento de filas de todas las tablas de `control_asistencia_ingles` antes y después de la intervención, comprobando que permaneció **100% INTACTA**.
- **Cierre de servidor secundario:** El proceso del servidor secundario en el puerto 8001 fue finalizado una vez concluidas las pruebas. El servidor en el puerto 8000 permanece en ejecución.

## Distinción de pruebas en navegador real

- Se ejecutó un subagente de navegador para intentar realizar la navegación interactiva Playwright sobre `http://localhost:8001`.
- La herramienta falló al intentar descargar el binario de Playwright (error HTTP 404 en los servidores de Azure Edge debido a restricciones de red del entorno de ejecución).
- Por tanto, se documenta formalmente:
  * **Pruebas HTTP / cURL:** 26 aserciones ejecutadas y APROBADAS.
  * **Pruebas en navegador automatizado:** PENDIENTES de ejecución directa en el navegador del usuario o resolución de red del driver Playwright.
