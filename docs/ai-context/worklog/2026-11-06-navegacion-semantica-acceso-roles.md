# Intervención: navegación semántica y acceso por rol

- Fecha: 2026-11-06.
- Alcance autorizado: migas de pan de Coordinador y Docente, estado del menú y control de acceso entre roles.

## Cambios

- Las migas existentes de Coordinador usan listas ordenadas, separadores decorativos y `aria-current="page"`; se incluyó Importación Masiva de Alumnos.
- Mis grupos, Perfil y Detalle de grupo del Docente muestran una ruta de navegación. El detalle solo usa el nombre del grupo después de verificar su pertenencia; la respuesta 404 muestra una ruta genérica.
- Las pestañas de Gestión de Docentes sincronizan la miga y el estado del menú lateral con el historial del navegador.
- La guardia común redirige GET HTML de roles autenticados a su panel y responde 403 a operaciones y peticiones API de otro rol. Los componentes visuales solicitados directamente exigen el rol y devuelven 404 al usuario autorizado.
- Se conservaron los cambios locales previos, los filtros y exportaciones existentes. No se modificó el esquema ni los datos MySQL.
- `docs/ai-context/` continúa ignorado por `.gitignore`; esta actualización documental existe localmente y no aparece en `git status`.

## Comprobaciones realizadas

- `php -l`: aprobado en los 23 archivos PHP modificados hasta esta intervención.
- `node --check assets/js/coordinador/alta_docentes.js`: aprobado.
- `git diff --check`: aprobado.
- Verificación estática de las nueve migas definidas: estructura de lista y estado actual presentes.
- Renderizado aislado de la cabecera docente: miga de grupo visible y nombre dinámico escapado correctamente.
- Prueba HTTP aislada, sin consultas MySQL: 11 casos de acceso entre roles, sesión ausente o inválida y denegación de POST/API aprobados; 6 casos de acceso directo a componentes visuales y un caso de descarga con rol equivocado aprobados.

## Pendiente

- Prueba autenticada de las vistas completas con MySQL de pruebas y verificación visual y de teclado en navegador, incluidos móvil, temas y atrás/adelante en las pestañas de Docentes.
