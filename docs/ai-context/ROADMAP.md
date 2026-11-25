# Plan de desarrollo de ASISTENCIA QR

Última revisión: 2026-11-06.

Este documento separa el estado comprobado de las propuestas. Una tarea
pendiente no queda autorizada por aparecer aquí.

## Estados

- **En preparación:** cambio autorizado, todavía no integrado en Git.
- **Pendiente:** trabajo identificado sin autorización de implementación.
- **Bloqueado:** requiere una decisión, dependencia o autorización previa.
- **Verificación pendiente:** código presente que aún requiere pruebas indicadas.
- **Completado:** criterios de aceptación demostrados y registrados.

## Prioridad 0 — Memoria y preservación

### MEM-001 — Documentación compartida versionable

- Estado: **En preparación**.
- Alcance: `docs/ai-context/` con memoria, roadmap, decisiones y bitácora.
- Dependencias: revisión humana y posterior incorporación mediante Git.
- Criterios de aceptación:
  - Los documentos no contienen secretos ni datos personales.
  - Git no los ignora.
  - El estado de los módulos distingue evidencia, parcialidad y pendientes.
  - `git diff --check` no reporta errores.
- Autorización: concedida para la preparación local; no se autorizó commit ni push.

### MEM-002 — Punto de entrada para Gemini

- Estado: **En preparación**.
- Alcance: `GEMINI.md` versionable en la raíz con referencias a la memoria común.
- Dependencias: utilizar una versión de Gemini compatible con contexto
  jerárquico e importaciones Markdown.
- Criterios de aceptación:
  - `GEMINI.md` no está ignorado.
  - Importa la memoria general y el roadmap sin duplicarlos.
  - Indica cómo consultar decisiones y bitácoras específicas.
- Autorización: concedida para la preparación local; no se autorizó commit ni push.

### MEM-003 — Integración de instrucciones Codex y soporte multiplataforma

- Estado: **En preparación**.
- Alcance: `AGENTS.md` y `.agents/skills/` preparados para enlazar a
  `docs/ai-context/` y conservar las directrices operativas de desarrollo.
- Criterios de aceptación:
  - Codex recibe instrucciones versionables para leer `PROJECT.md`, `ROADMAP.md` y las reglas del proyecto.
  - Las reglas locales existentes se preservan íntegramente.
  - Se incorpora la skill `accidental-data-loss-prevention` localmente.
  - `git diff --check` no reporta errores.
- Autorización: concedida para preparación local (2026-10-18); no se autorizó commit ni push.

### MEM-004 — Sincronización documental de contexto compartido (Fase 1.2)

- Estado: **En preparación**.
- Alcance autorizado: sincronizar `AGENTS.md`, `GEMINI.md`, `README.md`,
  `PROJECT.md`, `ROADMAP.md` y crear `CURRENT_STATE.md`, sin alterar código,
  configuración, SQL ni ADR-002.
- Objetivo: separar arquitectura estable, ruta autorizada y fotografía
  verificable del árbol de trabajo.
- Criterios de aceptación:
  - Las rutas docentes vigentes identifican `docentes/panel_docente.php` y
    `docentes/menu.php`.
  - Se declara que `docentes/clases/Index.php` es futuro y que
    `docentes/clases.php` no debe restaurarse.
  - Las discrepancias de instalación, módulos y estado Git quedan explícitas.
  - No se presupone carga automática de instrucciones por Codex o Gemini.
- Autorización: concedida exclusivamente para documentación; sin autorización
  para implementar módulos pendientes ni realizar commit o push.

## Prioridad 1 — Verificación de lo implementado

### QA-001 — Flujo autenticado en navegador

- Estado: **Pendiente**.
- Dependencias: entorno web local, cuentas de prueba autorizadas y MySQL.
- Alcance propuesto: inicio/cierre de sesión, roles, navegación y descargas.
- Criterios de aceptación:
  - Accesos permitidos y denegados coinciden con los roles.
  - No se exponen errores internos ni datos no autorizados.
  - Los resultados quedan registrados en una entrada nueva de `worklog/`.
- Autorización: pendiente.

### QA-002 — Pruebas de regresión de módulos administrativos

- Estado: **Pendiente**.
- Dependencias: datos de prueba recuperables y alcance acordado.
- Alcance propuesto: docentes, niveles y grupos.
- Criterios de aceptación:
  - CRUD, validaciones, CSRF, PRG, búsqueda, filtros y estados comprobados.
  - Exportaciones comparadas con los listados filtrados.
  - No se alteran datos fuera del conjunto de prueba autorizado.
- Autorización: pendiente.

## Prioridad 2 — Funcionalidades incompletas

### NAV-001 — Navegación actual y compatibilidad (fase 1)

- Estado: **Verificación pendiente**; correcciones locales aplicadas.
- Autorización: plan de navegación aprobado por conversación el 2026-11-06,
  exclusivamente para esta fase y sus comprobaciones sin escrituras de datos.
- Alcance: rutas actuales y antiguas, menús, migas, pestañas, búsquedas y acceso
  de Coordinador y Docente; continuidad del destino provisional del alumno.
- Evidencia: 730 comprobaciones HTTP/destinos locales, 118 aserciones JavaScript
  con DOM simulado, consultas MySQL de solo lectura y sintaxis aprobada.
- Pendiente: navegador real, teclado/foco, lector de pantalla, móvil/escritorio
  y temas claro/oscuro. El host de navegador y el canal nativo no estuvieron
  disponibles; no se declara aceptación funcional completa.
- Detalle: [bitácora de fase 1](worklog/2026-11-06-navegacion-modular-fase-1.md).

### NAV-002 — Gestión de Docentes en Index.php (fase 2)

- Estado: **Pendiente**, requiere revisión de NAV-001 y autorización posterior.
- Migrar controlador/vista a `coordinador/docentes/Index.php` y conservar la
  separación de consultas, operaciones, formularios y exportadores.
- Compatibilidad de `AltaDocentes.php`: autorización antes de redirigir GET/HEAD
  con 302 y parámetros; POST delegado una sola vez, cuerpo intacto y PRG a la
  nueva ruta. Conservar los cuatro fragmentos y `tab=asignaciones`.
- Actualizar enlaces explícitos, acciones, retornos, exportaciones y detección
  de página actual por módulo. No depender del índice automático del servidor.
- Validar CSRF, PRG, mensajes de consumo único y descargas filtradas CSV/XLSX/PDF.
  Las pruebas de escritura requieren una base de pruebas autorizada.
- No iniciada: no se creó `coordinador/docentes/Index.php` en esta intervención.

### PORT-001 — Alumno y Jefatura (propuestas)

- Estado: **Pendiente**, sin autorización de desarrollo.
- Alumno: mantener `estudiante/mi_informacion.php` como destino provisional;
  diseñar el portal completo en una fase posterior.
- Jefatura: `jefatura/` propuesta, sin crear rutas ni guardias todavía. El rol
  4 existe en el catálogo activo consultado el 2026-11-06, aunque no figura en
  el volcado guardado. No asignar identificadores nuevos a partir del volcado.
- Definir carreras autorizadas y permisos por recurso antes de implementar.

### Otros módulos pendientes

Diseño de filtros autorizado por conversación (2026-11-06): aplicado en 11
barras mediante CSS compartido. Estado: **Verificación pendiente** de interfaz
real; PHP, CSS y diff comprobados. Esta tarea no autoriza NAV-002.
Detalle: [bitácora de filtros](worklog/2026-11-06-diseno-compartido-filtros.md).

El orden es una recomendación basada en dependencias técnicas, no una
autorización de desarrollo.

1. **Periodos escolares** — Implementado en el árbol de trabajo. Requiere
   validación e integración antes de declararse verificado en el entorno actual.
2. **Alumnos y carreras** — Implementado en el árbol de trabajo. Sus pruebas
   funcionales no forman parte de esta fase documental.
3. **Asignaciones de docentes y alumnos** — Implementado en el árbol de trabajo.
   Requiere validación e integración; es una dependencia de las clases docentes.
4. **Clases y sesiones de asistencia** — Pendiente. Requieren asignaciones activas.
5. **Registro QR de asistencia** — Pendiente. Requiere definir seguridad,
   generación, caducidad y validación del código.
6. **Reportes generales** — Pendiente. Requieren datos confiables de asistencia.
7. **Configuración administrativa** — Pendiente. Requiere definir opciones y
   permisos antes de implementar.

## Autorizaciones pendientes

- Decidir si `AGENTS.md` volverá a ser un archivo versionado.
- Autorizar cualquier modificación de `.gitignore` relacionada con agentes.
- Validar el objetivo funcional completo del flujo QR.
- Aprobar una fase concreta antes de desarrollar cualquiera de los módulos
  pendientes.
- Definir datos y cuentas de prueba antes de pruebas que escriban en MySQL.
