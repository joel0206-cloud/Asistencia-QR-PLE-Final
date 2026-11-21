# Intervención: Módulo de Asignaciones

- **Fecha:** 2026-10-23
- **Alcance:** módulo de coordinación para asignar docentes y alumnos a grupos por periodo.

## Evidencia de integridad

- La consulta de solo lectura sobre `asignaciones_docente` no encontró pares duplicados activos de `id_grupo` e `id_periodo`.
- Con autorización expresa se aplicó en la base principal una restricción única para un docente activo por grupo y periodo, mediante la columna generada `asignacion_activa`.
- La unicidad de alumnos se ajustó a `matricula`, `id_periodo` y asignación activa, preservando el historial entre periodos.
- No se insertaron, actualizaron ni eliminaron datos de producción durante las verificaciones.

## Implementación

- Se añadió `coordinador/asignaciones/` con consultas, validaciones de CSRF, operaciones transaccionales y vista de gestión.
- Se integró el enlace en el menú centralizado de coordinación.
- Las operaciones verifican periodo, nivel, grupo y docente activos; las bajas y cambios de grupo conservan historial.

## Validación ejecutada

- `php -l` aprobó los archivos PHP del módulo y el menú central.
- Se confirmó en MySQL la existencia de los dos índices únicos nuevos y la columna generada.
- `git diff --check` no reportó errores de espacios.

## Pendientes

- La base `control_asistencia_ingles_test` no replica las columnas y claves del esquema principal; no se ejecutaron pruebas de integración con escrituras ni validación visual autenticada.
- Las exportaciones de asignaciones no se implementaron en esta intervención y requieren una fase específica para XLSX, PDF y CSV.
