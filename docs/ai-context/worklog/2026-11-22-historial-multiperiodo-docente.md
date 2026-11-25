# Registro de Intervención: Historial Docente Multi-Periodo y Separación Operativa del Ciclo Escolar

- **Fecha:** 22 de noviembre de 2026
- **Módulos afectados:** Portal Docente (`docentes/historial/`, `docentes/ConsultasDocente.php`, `docentes/clases/ConsultasClases.php`, `docentes/grupos/Index.php`).
- **Motivo:** Garantizar que el docente pueda consultar todos los periodos históricos (abiertos y cerrados) en que impartió clases dentro del Historial y Reportes Académicos, manteniendo los módulos operativos (Inicio, Mis Grupos por defecto, Pasar Asistencia) estrictamente acotados al ciclo escolar activo.

## Cambios Implementados

1. **Historial de Asistencias y Reportes Académicos (`docentes/historial/ConsultasHistorial.php`):**
   - En `obtenerPeriodosHistorialDocente()` se removió la restricción de que solo aparecieran periodos con sesiones emitidas previamente, permitiendo que cualquier ciclo asignado al docente sea seleccionable.
   - En `obtenerPeriodosDocenteParaReportes()` y `obtenerGruposDocenteParaReportes()` se eliminó la condición restrictiva `AND ad.estado = 'Activa'`, permitiendo generar reportes y consultar listas de periodos cerrados y asignaciones culminadas.
   - En `obtenerSesionesHistorialDocente()` se ajustó el subconteo de alumnos por grupo para considerar asignaciones vigentes a la fecha de la sesión (`(aa.fecha_fin IS NULL OR aa.fecha_fin >= DATE(s.fecha_hora_inicio))`), evitando que los periodos cerrados muestren erróneamente 0 alumnos.

2. **Filtros Interactivos con Estado de Ciclo (`docentes/historial/Index.php`):**
   - Se añadió a los selectores de periodos el sufijo visual descriptivo `(Ciclo Activo)` o `(Concluido)`.
   - Se incorporó en el filtro de periodo un evento reactivo `onchange` que resetea el filtro de grupo y reenvía el formulario para cargar dinámicamente los grupos pertenecientes al ciclo seleccionado.

3. **Módulos Operativos Limpios al Cierre de Periodo (`docentes/ConsultasDocente.php` y `docentes/clases/ConsultasClases.php`):**
   - En `obtenerResumenDocente()` se asoció `periodos_escolares` con condición `AND p.estado = 'Activo'`, garantizando que las métricas de alumnos y grupos del día marquen 0 al terminar el ciclo escolar.
   - En `contarGruposDocente()` y `obtenerGruposDocente()` se diferenció la consulta: por defecto (`$periodo === 0`) filtra solo grupos de periodos activos; si el docente filtra explícitamente por un periodo concluido (`$periodo > 0`), se le permite auditar los grupos de dicho ciclo.
   - En `gruposDisponiblesParaClase()` se añadió `AND p.estado = 'Activo'` para no permitir iniciar sesiones de asistencia en periodos concluidos.
