# Bitácora de Trabajo - Paginación Universal y Desglose de Sesiones en Historial de Alumnos y Docentes

**Fecha:** 21 de noviembre de 2026  
**Módulo:** Historial de Periodos Escolares (`coordinador/historial/`)  
**Archivos Afectados:**
- `coordinador/historial/ConsultasHistorial.php`
- `coordinador/historial/Detalle.php`
- `coordinador/historial/ExportadorHistorial.php`

---

## 1. Contexto y Requerimiento
El usuario solicitó:
1. Integrar el componente de paginación universal tipo cápsula (`includes/paginacion.php`) con el límite institucional de 5 registros por página en la vista detallada del historial de periodos escolares archivados (`coordinador/historial/Detalle.php`).
2. Dividir/mostrar las sesiones de clase y asistencias de los alumnos acorde al grupo de inglés al que pertenecieron durante dicho ciclo escolar cerrado, incorporando además un filtro contextual por grupo de inglés.

---

## 2. Cambios Implementados

### A. Consultas SQL (`ConsultasHistorial.php`)
- **Métricas de sesiones y asistencias por alumno:**
  - `total_sesiones_grupo`: conteo de sesiones finalizadas registradas para el grupo de inglés asignado en ese periodo.
  - `total_asistencias_alumno`: total de asistencias del alumno en dichas sesiones de su grupo.
  - `total_faltas_alumno` y `total_retardos_alumno`: métricas detalladas para el desglose.
- **Paginación y conteo:**
  - `contarAlumnosPeriodoHistorial(...)` y `obtenerAlumnosPeriodoHistorial(...)` con soporte de `$limite`, `$desplazamiento` y `$filtroGrupo`.
  - `contarDocentesPeriodoHistorial(...)` y `obtenerDocentesPeriodoHistorial(...)` con conteo de sesiones impartidas por el docente y soporte de paginación.
  - `obtenerGruposPeriodoHistorial(...)` para poblar el selector de grupos del periodo.

### B. Vista de Detalle (`Detalle.php`)
- **Paginación de 5 registros por página:**
  - Integración de `calcularParametrosPaginacion($totalRegistros, $pagina, 5)` y `renderizarPaginacion(...)`.
  - Inclusión del contenedor `.table-footer` con información del rango visible (`Mostrando X–Y de Z alumnos/asignaciones`), cápsula de navegación `< Anterior 1 2 Siguiente >` y pie institucional.
  - Ajuste de numeración correlativa (`$i = $paginacion['desplazamiento'] + 1`).
- **Desglose de sesiones por grupo:**
  - Columna **Sesiones Grupo**: muestra el total de sesiones impartidas a ese grupo con badge distintivo.
  - Columna **Asistencias**: muestra las asistencias y porcentaje relativo a su grupo (`X / Y (Z%)`) con badge adaptativo (`asist-optima`, `asist-regular`, `asist-critica`) y tooltip descriptivo con faltas y retardos.
- **Filtro contextual por Grupo de Inglés:**
  - Nuevo selector `<select name="grupo">` con los grupos del periodo para filtrar y consultar alumnos de un grupo específico.

### C. Exportador Histórico (`ExportadorHistorial.php`)
- Incorporación de las columnas `Sesiones Grupo`, `Asistencias Alumno` y `% Asistencia` en los reportes exportables a Excel (.xlsx) y CSV (.csv).

---

## 3. Verificaciones Realizadas
- Sintaxis PHP validada con `php -l` en los 3 archivos.
- Ejecución de pruebas de renderizado comprobando que la página 1 muestra 5 registros (filas 1 a 5) y la página 2 muestra los 5 restantes (filas 6 a 10).
- Verificación del filtro por grupo de inglés con persistencia en la paginación y exportaciones.
