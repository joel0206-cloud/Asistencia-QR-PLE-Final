# Contexto del proyecto ASISTENCIA QR

Antes de planificar o modificar el proyecto, abre y lee manualmente:

- `docs/ai-context/PROJECT.md`
- `docs/ai-context/ROADMAP.md`
- `docs/ai-context/CURRENT_STATE.md`, si existe

Este archivo no presupone que Gemini cargue automáticamente documentos ni que
interprete referencias con sintaxis `@`. La disponibilidad y carga efectiva de
estas instrucciones dependen del entorno donde se invoque el asistente.

## Uso de la memoria

- Consulta `docs/ai-context/decisions/` cuando una tarea dependa de una decisión
  técnica previa.
- Consulta únicamente las entradas pertinentes de `docs/ai-context/worklog/`.
- Revisa `git status` y los cambios existentes antes de escribir.
- Distingue hechos comprobados, decisiones documentadas, estado actual de Git
  y propuestas. No confundas una vista o enlace con un flujo funcional.
- No actualices estados sin evidencia del código o de pruebas ejecutadas.
- Para una intervención significativa autorizada, crea una entrada nueva en
  `worklog/`; no reemplaces ni borres entradas históricas.
- No guardes contraseñas, tokens, secretos ni datos personales en la memoria.
- Las tareas descritas como pendientes en el roadmap no están autorizadas por el
  solo hecho de aparecer allí.

## Navegación NAV estándar del sistema

Antes de crear, modificar o auditar menús, sidebars, breadcrumbs, pestañas o vistas de usuario, consulta obligatoriamente `AGENTS.md` (sección 12) y `.agents/skills/navegacion-nav-sistema/SKILL.md`:

- **Dónde aplica (Menú Universal RBAC):** La navegación NAV estándar y reutilizable aplica **SOLO** a los portales autenticados con restricciones por rol:
  - **Coordinador (Rol 1):** `/menu.php` (`includes/menus/menu_config.php`, `includes/menus/menu_helpers.php`, `assets/css/compartido/menu.css`, `assets/js/compartido/menu.js`) con `<nav class="sidebar-nav" aria-label="Navegación principal">` y `<nav class="breadcrumb-nav" aria-label="Ruta de navegación">`.
  - **Docente (Rol 2):** `/menu.php` (incluido desde `docentes/Cabecera.php`) con `<nav class="sidebar-nav" aria-label="Navegación principal">` y `<nav class="breadcrumb-nav teacher-breadcrumb" aria-label="Ruta de navegación">`.
  - **Alumno (Rol 3):** `estudiante/menu.php` (`<nav class="top-nav-bar student-nav" aria-label="Navegación del portal estudiantil">`).
- **Dónde NO aplica:** **NO debe haber NAV de portal** en las pantallas de acceso o consulta (`index.php`, `login.php`, `matricula.php`) ni en `activar_cuenta.php` (flujo de activación), salvo indicación expresa futura.
- **Criterios técnicos:** Reutilizar siempre el componente compartido del portal (sin duplicar menús ni crear variantes distintas por vista), usar `<nav>` semántico con `aria-label` descriptivo, mantener el estado activo con `.active` y `aria-current="page"`, y conservar las rutas relativas y convenciones del proyecto.

## Auditoría de Rendimiento y Pruebas de Carga

Antes de realizar auditorías de rendimiento, pruebas de carga, estrés, concurrencia o perfiles de base de datos, consulta obligatoriamente `.agents/skills/performance-testing/SKILL.md` y respeta la política de aislamiento en la base de datos de pruebas (`control_asistencia_ingles_test`), sin ejecutar pruebas de carga ni operaciones destructivas sin autorización previa del usuario.
