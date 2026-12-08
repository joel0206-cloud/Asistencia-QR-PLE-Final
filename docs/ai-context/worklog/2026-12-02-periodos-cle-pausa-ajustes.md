# Periodos Escolares: catálogo CLE, estado Pausado y cierre pospuesto

- **Fecha:** 2026-12-02
- **Rama:** `main` (HEAD `0cb4609`)
- **Alcance autorizado:** completar la implementación pendiente de Periodos Escolares (catálogo CLE, estado `Pausado`, soporte multiperiodo) y propagar la aceptación de `Pausado` a los flujos de Docente, Alumno, Asignaciones, Historial, Panel y Niveles.
- **Restricciones respetadas:** sin cambios de esquema ni de datos existentes; sin descartar cambios locales previos; sin commit ni push.

## 1. Estado de Git observado antes de intervenir

`git status --short` mostró cambios locales previos (incluidos módulos de Alumnos, `includes/reportes_academicos_helper.php`, `coordinador/periodos/ExportadorPeriodos.php`) y 4 archivos sin seguimiento de esta tarea:

- `coordinador/periodos/IniciarPeriodo.php`
- `coordinador/periodos/TerminarPeriodo.php`
- `database/migrations/20261202_periodos_cle_pausa_cierre_up.sql`
- `database/migrations/20261202_periodos_cle_pausa_cierre_down.sql`

Todos se preservaron. No se revirtió trabajo ajeno a esta tarea.

## 2. Reglas funcionales implementadas

1. `Pausado` significa **cierre pospuesto**:
   - Bloquea nuevas asignaciones de docentes e inscripciones de alumnos.
   - Permite que docentes y alumnos existentes sigan registrando/consultando asistencia.
   - Permite dar de baja alumnos.
   - No se aplica la restricción de `fecha_fin` mientras el periodo esté en pausa (solo `Cerrado` bloquea).
2. Los selectores operativos de Asignaciones e Historial muestran **periodos vigentes** (`Activo` + `Pausado`); las altas nuevas de docente usan solo `Activo`.
3. Los niveles vinculados al periodo se muestran como pista no bloqueante (se permite recursamiento).
4. El bloqueo por pausa usa el mensaje: `El periodo escolar se encuentra en pausa. Reanude el periodo para realizar nuevas asignaciones o inscripciones.`
5. Notificaciones conforme al estándar: crear/iniciar verde, reanudar verde, editar/pausar amarillo, terminar rojo, error rojo; PRG con `redirigirPRG()`.
6. El comentario de "modo pruebas" en `coordinador/periodos/CrudPeriodos.php` se conservó (restricción de fechas pasadas desactivada).

## 3. Archivos modificados por área

### Periodos Escolares (Coordinador)
- `assets/js/coordinador/periodos.js` (reescritura completa: búsqueda automática, modales, crear/editar/pausar/reanudar/iniciar/terminar, expansión de tarjetas CLE, recálculo de años con bisiestos, bloqueo de nombres duplicados, confirmaciones, recarga por BFCache).
- `assets/css/coordinador/periodos.css` (bloque CLE/Pausado/cierre, botón `.btn-success`).
- `assets/css/compartido/modo_oscuro.css` (variantes oscuras CLE).
- `assets/css/compartido/mobile.css` (reglas responsivas CLE).
- `coordinador/periodos/ConsultasPeriodos.php`, `CrudPeriodos.php`, `Index.php`, `Crear.php`, `Editar.php`, `Estado.php`, `IniciarPeriodo.php`, `TerminarPeriodo.php`.

### Asignaciones
- `coordinador/asignaciones/ConsultasAsignaciones.php`: listados, conteos y estadísticas con `IN ('Activo','Pausado')`; `obtenerPeriodosOperativos()`; `obtenerNivelesVinculadosPeriodosAsignaciones()`.
- `coordinador/asignaciones/CrudAsignaciones.php`: bloqueo de pausa en `validarContextoAsignable()`; baja de alumno permitida en `Activo`/`Pausado`.
- `coordinador/asignaciones/InscripcionCsv.php`: bloqueo de inscripción en `Pausado`.
- `coordinador/asignaciones/Index.php` y `assets/js/coordinador/asignaciones.js`: selector de periodos vigentes y pista `#periodoNivelesHint`.
- `assets/css/coordinador/asignaciones.css`: estilos `.periodo-niveles-hint`.

### Docente
- `docentes/ConsultasDocente.php`, `docentes/clases/ConsultasClases.php`, `CrudClases.php`, `Index.php`, `RegistrarAsistencia.php`, `Sesion.php`.
- `docentes/grupos/Index.php` (etiqueta de periodo `Activo`/`En Pausa`/`Concluido`), `docentes/grupos/DetalleGrupo.php` (aviso "Periodo en Pausa · Actividades Habilitadas").
- `docentes/historial/ConsultasHistorial.php`: `obtenerPeriodoActivoDocente()` acepta `Activo`/`Pausado`; nueva `obtenerPeriodosVigentesDocente()`; filtro `soloActivos` con `IN ('Activo','Pausado')`; `estadoPeriodo` admite `Vigente`/`Activo`/`Pausado`/`Cerrado`.
- `docentes/historial/Index.php`: selector de periodo vigente en Historial de Clases y Reportes; filtros y exportaciones con `id_periodo`.
- `docentes/historial/ExportadorHistorialDocente.php`: `tab=clases` exporta `Vigente` y lee `id_periodo`.
- `docentes/historial/DetalleSesion.php`.

### Alumno
- `estudiante/mi_informacion.php`.
- `estudiante/asistencia/ConsultasAsistencia.php`, `index.php` (periodo por defecto acepta `Pausado`), `RegistrarAsistencia.php`.

### Historial, Panel y Niveles (Coordinador)
- `coordinador/historial/ConsultasHistorial.php`: `obtenerPeriodoActivoCoordinador()` acepta vigentes; nueva `obtenerPeriodosVigentesCoordinador()`; helper `condicionesEstadoPeriodoHistorial()` (`Vigente` = `Activo` + `Pausado`).
- `coordinador/historial/Index.php`: selector de periodo vigente en pestaña Ciclo Activo y Reportes; filtros, badges y exportaciones con `id_periodo`.
- `coordinador/historial/ExportadorHistorial.php`: estado por defecto `Vigente`.
- `coordinador/PanelCoordinador.php`: conteo de periodos y asignaciones vigentes.
- `coordinador/niveles/ConsultasNiveles.php`: conteos con periodos `Activo` + `Pausado`.

## 4. Verificaciones ejecutadas (resultados reales)

### Sintaxis PHP
`php -l` sobre todos los archivos PHP modificados de esta tarea: **sin errores** (salida `PHP-LINT-DONE` sin `FAIL`).

Archivos verificados: `coordinador/asignaciones/{ConsultasAsignaciones,CrudAsignaciones,InscripcionCsv,Index}.php`, `coordinador/periodos/{ConsultasPeriodos,CrudPeriodos,Index,Crear,Editar,Estado,IniciarPeriodo,TerminarPeriodo}.php`, `coordinador/historial/{ConsultasHistorial,ExportadorHistorial,Index}.php`, `coordinador/PanelCoordinador.php`, `coordinador/niveles/ConsultasNiveles.php`, `docentes/ConsultasDocente.php`, `docentes/clases/{ConsultasClases,CrudClases,Index,RegistrarAsistencia,Sesion}.php`, `docentes/grupos/{Index,DetalleGrupo}.php`, `docentes/historial/{ConsultasHistorial,Index,DetalleSesion,ExportadorHistorialDocente}.php`, `estudiante/mi_informacion.php`, `estudiante/asistencia/{ConsultasAsistencia,index,RegistrarAsistencia}.php`.

### Sintaxis JavaScript
- `node --check assets/js/coordinador/periodos.js` → exit 0.
- `node --check assets/js/coordinador/asignaciones.js` → exit 0.

### Referencias HTML/CSS/JS
- IDs usados por `periodos.js` (`btnAbrirIniciarPeriodo`, `formTerminarPeriodo`, `modalToggleEstadoPeriodo`, `edit_id_periodo`, `toggleEstadoIconPause`, etc.): todos presentes en PHP.
- Clases CLE (`cle-template-card`, `cle-template-checkbox`, `cle-levels-checkbox-grid`, `btn-terminate-action`, `btn-custom-period`, `pausado-pill`, `periodo-niveles-hint`, etc.): presentes en CSS.
- `periodos.js` cubre las dos variantes de modal existentes (`.modal-overlay` + `.modal-card` y `.modal-backdrop` + `.modal-content`).

### Artefactos de `Activo` residual
Búsqueda sobre `coordinador/`, `docentes/`, `estudiante/` e `includes/`: **no queda** `p.estado = 'Activo'` ni filtros de periodo equivalentes que excluyan `Pausado`. Las apariciones restantes de `'Activo'` corresponden a estados de grupo, de alumno, de asignación docente (`ad.estado = 'Activa'`) o a altas nuevas (que por diseño solo aceptan periodos `Activo`).

### Prueba transaccional en MySQL (ROLLBACK)
Script temporal fuera del proyecto: `C:\Users\ANGEL\AppData\Local\Temp\opencode\test_periodos_pausa.php`. Base: `control_asistencia_ingles_test`.

Resultado final: **12/12 pruebas OK**, sin cambios persistentes:
- Existen `catalogo_periodos_cle`, `catalogo_periodo_niveles`, `periodo_escolar_niveles`.
- Existe `periodos_escolares.id_plantilla_cle`.
- Insert temporal en `Pausado` y consultas de vigentes funcionan.
- `ORDER BY FIELD(estado, 'Activo','Pausado')` funciona en MySQL.
- Consulta de periodos vigentes por docente devuelve filas.
- Consulta de niveles con periodos vigentes funciona.
- `ROLLBACK` confirmado y registro temporal ausente al final.

**Defecto encontrado y corregido durante la prueba:** MySQL rechaza `SELECT DISTINCT ... ORDER BY FIELD(p.estado, ...)` con el error 3065 (expresión del `ORDER BY` no incluida en el `SELECT`). Se corrigieron `obtenerPeriodosVigentesDocente()` y `obtenerPeriodosDocenteParaReportesActivo()` en `docentes/historial/ConsultasHistorial.php` reemplazando `DISTINCT` por `GROUP BY` explícito, y se re-ejecutó la prueba con resultado OK.

## 5. Pruebas pendientes (no ejecutadas)

Requieren navegador y sesión real; no pueden darse por verificadas todavía:

1. Iniciar, pausar, reanudar y terminar periodos desde la UI del Coordinador, verificando notificaciones y PRG.
2. Crear/editar periodo y comprobar el bloqueo de nombres duplicados y el recálculo de años.
3. Intentar una nueva asignación de docente y una inscripción en periodo `Pausado` y confirmar el mensaje de bloqueo.
4. Registrar asistencia como docente y consultar como alumno en un periodo `Pausado`.
5. Cambiar entre varios periodos vigentes en Historial de Coordinador y Docente, y validar que los filtros y exportaciones (XLSX/PDF/CSV) respetan el periodo seleccionado.
6. Revisar la vista responsiva (móvil/tablet) y el tema oscuro de Periodos y sus modales.

## 6. Notas

- No se modificó el esquema ni se alteraron datos existentes.
- El diagnóstico de `CURRENT_STATE.md`, `PROJECT.md` y `ROADMAP.md` puede estar desactualizado respecto a este trabajo.
- Este documento no incluye credenciales ni datos sensibles.
