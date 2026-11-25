# Estado actual verificable de ASISTENCIA QR

Fecha de inspección: 2026-10-25.

Este documento es una fotografía breve del árbol de trabajo. Debe consultarse
junto con `git status --short`; no sustituye inspeccionar el código antes de
modificarlo.

## Git observado

- Rama: `main`.
- HEAD corto: `5f9be46`.
- Hay trabajo preexistente que debe preservarse.
- El índice contiene seis renombrados de recursos de Coordinador.
- Hay cambios unstaged en archivos funcionales, entre ellos recursos, módulos
  de Coordinador, autenticación, `index.php` y eliminaciones heredadas.
- Hay archivos sin seguimiento, incluidos módulos de Coordinador, recursos del
  Portal Docente, documentación, `database/`, `AGENTS.md`, `GEMINI.md` y
  `README.md`.

Consulta el detalle actual con `git status --short`, `git diff` y
`git diff --cached` antes de editar. No atribuyas esos cambios a una tarea sin
comparar su fecha, diff y alcance.

## Entradas y roles comprobados

- `index.php` redirige el rol docente a `docentes/panel_docente.php`.
- `docentes/panel_docente.php` usa `includes/auth_docente.php`, que exige el
  rol 2 mediante la autenticación compartida.
- `coordinador/PanelCoordinador.php` usa la protección de Coordinador (rol 1).
- Las notificaciones flash se comparten desde `includes/notificaciones.php`.

## Portal Docente

- La raíz `docentes/` contiene como PHP de entrada `menu.php` y
  `panel_docente.php`.
- El menú muestra Inicio, Mis grupos, Pasar asistencia, Historial, Reportes y
  Perfil. Solo Inicio tiene navegación activa.
- Mis grupos, Pasar asistencia, Historial, Reportes y Perfil se muestran como
  «Próximamente» y no tienen flujo funcional ni consultas MySQL en el código
  docente inspeccionado.
- `docentes/clases/Index.php` es una ruta futura reservada. No existe
  `docentes/clases.php` y no debe restaurarse.

## Módulos y discrepancias conocidas

- El árbol contiene módulos de períodos y asignaciones bajo `coordinador/`;
  no deben describirse como directorios vacíos. Esta fotografía no ejecutó sus
  flujos.
- Existe `database/control_asistencia_ingles.sql` y scripts bajo
  `database/migrations/`; no existe `database/schema.sql`.
- Algunos worklogs históricos mencionan `database/schema.sql`; se conservan
  como registro histórico, pero no describen el árbol observado en esta fecha.
- Las instrucciones para asistentes no prueban por sí solas que Codex o Gemini
  las carguen automáticamente. Cada entorno debe confirmar cómo incorpora
  `AGENTS.md` o `GEMINI.md`.

## Validaciones de esta fase documental

- Se revisaron estado y diffs de Git, el árbol relevante, referencias a rutas
  docentes y los documentos de contexto.
- No se ejecutaron migraciones, consultas ni escrituras MySQL.
- No se probaron HTTP, navegador ni flujos funcionales.
- No se modificaron archivos PHP, CSS, JavaScript, configuración, SQL ni
  ADR-002 durante esta fase.

## Próxima comprobación obligatoria

Antes de una nueva fase, revisar el estado Git vigente y la autorización
expresa. Una entrada marcada como pendiente o propuesta en `ROADMAP.md` no
autoriza su implementación.
