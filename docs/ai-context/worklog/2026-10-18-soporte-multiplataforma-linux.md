# Intervención: Homologación Multiplataforma Windows y Linux

- Fecha: 2026-10-18
- Agente: Codex / Gemini
- Objetivo: Preparar el repositorio para desarrollo en Windows y Linux, habilitando la memoria técnica compartida para Gemini y Codex, documentando requisitos e incluyendo el esquema DDL verificado sin credenciales ni datos reales.
- Estado: Preparación local completada; pendiente de revisión y commit humano.

## Estado previo preservado

Se mantuvieron intactos y sin alteraciones los 7 archivos funcionales que ya estaban modificados en el árbol de trabajo:
- `assets/css/coordinador/docentes/alta_docentes.css`
- `assets/js/coordinador/docentes/alta_docentes.js`
- `coordinador/docentes/AltaDocentes.php`
- `coordinador/docentes/ArchivosDocentes.php`
- `coordinador/docentes/ConsultasDocentes.php`
- `coordinador/docentes/DirectorioDocentes.php`
- `coordinador/niveles/ExportadorNiveles.php`

## Archivos creados

1. `README.md`: Documentación de instalación, extensiones PHP, creación de BD y ejecución en Windows y Linux.
2. `.env.example`: Plantilla de variables de entorno segura para MySQL local.
3. `database/schema.sql`: DDL estructural de las 11 tablas comprobadas con semilla de roles.
4. `.agents/skills/accidental-data-loss-prevention/SKILL.md`: Skill local de prevención de borrado accidental.

## Archivos modificados

1. `.gitignore`: Des-ignorados `AGENTS.md` y `.agents/`; ignorados explícitamente `.env`, `.env.local` y `.env.*.local`.
2. `AGENTS.md`: Agregada sección 8 de enlace hacia `docs/ai-context/` preservando íntegras las secciones 1 a 7 de reglas operativas.
3. `docs/ai-context/ROADMAP.md`: Actualizado estado de MEM-003 a "En preparación".

## Pruebas y Comprobaciones Ejecutadas

1. `database/schema.sql`: Verificado mediante ejecución y creación exitosa en una base de datos temporal independiente en MySQL local (`TEST_DB_OK`), eliminada inmediatamente tras la prueba sin tocar la base real.
2. `git diff --check`: Ejecutado sin reportar errores de sintaxis Git ni espacios en blanco finales espurios.
3. `php -l`: Verificado sobre scripts PHP sin modificaciones no autorizadas.
4. Protección de secretos: Confirmado que `.env` real no existe ni se encuentra en seguimiento.
5. Preservación estricta: Ningún commit, push ni reseteo ejecutado.
