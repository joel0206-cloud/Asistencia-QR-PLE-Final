# Intervención: primera fase funcional del Portal Docente

- Fecha: 2026-11-04
- Alcance: consulta de grupos, alumnos asignados, perfil e indicadores del docente.
- Autorización: solicitud explícita de implementar la primera fase sin asistencia QR, asistencia manual, historial, reportes ni exportaciones.

## Cambios realizados

1. El inicio docente muestra métricas reales de grupos activos, alumnos inscritos y periodos relacionados con el docente autenticado.
2. Se incorporó el listado de grupos con búsqueda, filtros de periodo y nivel, paginación y estado vacío.
3. Se incorporó el detalle de alumnos por grupo, con búsqueda y paginación.
4. Se incorporó el perfil del docente en modo consulta.
5. El menú activa Inicio, Mis grupos y Perfil; los módulos de asistencia, historial y reportes permanecen pendientes.
6. Las consultas usan PDO preparado y restringen cada resultado a `numero_docente` de la sesión. El detalle devuelve 404 sin datos cuando la asignación no pertenece al docente.

## Datos y seguridad

- No se modificaron tablas, migraciones ni registros.
- Coordinación conserva la administración de docentes, grupos, asignaciones e inscripciones.
- No se agregaron dependencias ni exportaciones.

## Comprobaciones ejecutadas

- `php -l` en las nuevas vistas y componentes docentes: aprobado.
- `node --check assets/js/docente/global/panel_docente.js`: aprobado.
- `git diff --check`: pendiente de advertencias preexistentes ajenas en módulos de Coordinación; la advertencia introducida en el CSS docente fue corregida.

## Verificación pendiente

- Prueba manual autenticada en navegador con un docente que tenga grupos, uno sin grupos y un acceso directo a una asignación de otro docente.
- Prueba visual de escritorio, móvil y temas claro/oscuro.
