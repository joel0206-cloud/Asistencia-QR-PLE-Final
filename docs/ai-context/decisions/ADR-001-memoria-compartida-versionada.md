# ADR-001: Memoria técnica compartida mediante Git

- Fecha: 2026-10-18
- Estado: Aceptada para preparación local
- Decisor: responsable del proyecto
- Implementación: Codex

## Contexto

Gemini y Codex necesitan consultar el mismo contexto técnico de ASISTENCIA QR.
Las instrucciones locales existentes están excluidas de Git, por lo que no se
propagan a otros clones ni constituyen por sí solas una memoria compartida.

## Decisión

- Mantener la memoria común bajo `docs/ai-context/`.
- Separar información estable (`PROJECT.md`), planificación (`ROADMAP.md`),
  decisiones y entradas de trabajo.
- Crear una entrada de bitácora independiente por intervención significativa.
- Crear `GEMINI.md` en la raíz como punto de entrada versionable para Gemini.
- No modificar `.gitignore`, `AGENTS.md`, `.agents/` ni `.gemini/` en esta fase.
- Dejar la integración automática de Codex pendiente de una autorización
  específica sobre el versionado de `AGENTS.md`.

## Motivos

- Git proporciona historial, revisión y resolución explícita de conflictos.
- Los archivos separados reducen la duplicación y el riesgo de que dos agentes
  sobrescriban una bitácora completa.
- Un archivo de entrada pequeño evita cargar todo el historial en cada solicitud.
- Se preserva la decisión previa de retirar configuraciones de agentes hasta que
  el responsable autorice un cambio específico.

## Consecuencias

- Gemini podrá cargar automáticamente el contexto común cuando reconozca el
  `GEMINI.md` raíz.
- Codex podrá leer la documentación si se le indica expresamente, pero no tendrá
  una referencia automática versionada mientras `AGENTS.md` siga ignorado.
- La memoria solo se compartirá entre equipos después de ser revisada y añadida
  a Git; esta tarea no incluye commit ni push.
- Mantener la documentación actualizada será una responsabilidad explícita de
  cada intervención autorizada.

