# Intervención: memoria compartida mediante Git

- Fecha: 2026-10-18
- Agente: Codex
- Objetivo: preparar documentación técnica compartida y un punto de entrada para
  Gemini, sin modificar el código funcional ni la base de datos.
- Estado: implementación local terminada; pendiente de revisión y commit humano.

## Estado previo preservado

Antes de escribir se confirmó que el árbol ya contenía cambios pendientes en
archivos de Docentes y en el exportador de Niveles. Esos archivos no forman
parte de esta intervención y no fueron modificados.

También se comprobó que `AGENTS.md`, `.agents/` y `.gemini/` están ignorados y
que el commit `5f9be46` retiró las instrucciones de agentes del repositorio.

## Archivos creados

- `GEMINI.md`.
- `docs/ai-context/PROJECT.md`.
- `docs/ai-context/ROADMAP.md`.
- `docs/ai-context/decisions/ADR-001-memoria-compartida-versionada.md`.
- `docs/ai-context/worklog/2026-10-18-codex-memoria-compartida.md`.

## Cambios realizados

- Se documentó el propósito, arquitectura, estructura y estado comprobado de los
  módulos.
- Se separaron tareas autorizadas, pendientes y bloqueadas.
- Se registró la decisión actual de usar archivos versionados como memoria común.
- Se configuró un punto de entrada de Gemini mediante importaciones Markdown.
- No se modificaron `AGENTS.md`, `.gitignore`, skills ni archivos funcionales.

## Pruebas y comprobaciones

- `git diff --check`: aprobado, sin errores.
- `git status --short --untracked-files=all`: revisado; solo aparecen como nuevos
  los cinco documentos autorizados y se conservan los siete cambios funcionales
  que ya existían.
- `git check-ignore`: los cinco documentos nuevos no están ignorados.
- `git ls-files --others --exclude-standard`: los cinco documentos son visibles
  para su posterior incorporación a Git.
- Revisión de espacios finales: aprobada.
- Búsqueda de patrones comunes de secretos: sin hallazgos.
- Verificación de preservación: no se modificaron PHP, CSS, JavaScript,
  `.gitignore`, `AGENTS.md`, skills ni la base de datos durante esta intervención.

## Pendientes

- Revisión humana de la documentación.
- Commit y push, que no forman parte de esta autorización.
- Decisión explícita sobre el versionado de `AGENTS.md` para integrar Codex de
  forma automática.
- Validación manual del contexto cargado en Gemini mediante `/memory show` o el
  comando equivalente de la versión instalada.
