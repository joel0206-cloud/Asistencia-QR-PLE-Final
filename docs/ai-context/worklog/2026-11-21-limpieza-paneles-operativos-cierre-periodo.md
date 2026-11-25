# Registro de Trabajo: Limpieza de Paneles Operativos al Cerrar Periodo y Corrección de Consultas

**Fecha:** 2026-11-21
**Responsable:** Asistente IA Antigravity
**Alcance:** Módulos de Niveles, Grupos, Asignaciones, Historial y Periodos Escolares (`coordinador/`).

---

## 1. Contexto y Requerimiento
Al dar por terminado y archivado un periodo escolar:
1. En el módulo de **Niveles** (`coordinador/niveles/`): Todos los niveles deben restablecerse y mostrarse como **Activos** y con **0 grupos vinculados**.
2. En el módulo de **Grupos** (`coordinador/grupos/`): La tabla operativa debe quedar limpia (0 grupos en catálogo operativo), ya que los grupos del periodo cerrado pasan a pertenecer exclusivamente al **Historial**.
3. En el módulo de **Asignaciones** (`coordinador/asignaciones/`): La tabla operativa debe mostrar únicamente las asignaciones del periodo en curso activo; al estar cerrado, debe quedar vacía (0 asignaciones operativas), permitiendo crear nuevas asignaciones desde cero en el siguiente ciclo.
4. En el módulo de **Historial** (`coordinador/historial/`): Debe conservarse intacto todo el registro histórico de periodos cerrados, incluyendo grupos, docentes asignados, alumnos inscritos con su desglose por grupo de inglés, asistencias y porcentaje.
5. **Corrección de error de columna generada (3105) y colisión de parámetros PDO (HY093):** Se eliminó cualquier asignación directa a la columna virtual generada `asignacion_activa` y se corrigieron las cláusulas `LIKE` y `OR` en `ConsultasAsignaciones.php` y `ConsultasHistorial.php` para evitar duplicidad de nombres en consultas preparadas nativas.

---

## 2. Archivos Modificados
- [coordinador/periodos/CrudPeriodos.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/periodos/CrudPeriodos.php):
  - Actualización atómica en cierre de periodo: cálculo seguro de `fecha_fin` sin tocar la columna calculada `asignacion_activa`.
  - Restablecimiento automático de los 10 niveles a estado `'Activo'`.
  - Purgado de grupos huérfanos sin asignaciones para mantener limpio el catálogo.
- [coordinador/niveles/ConsultasNiveles.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/niveles/ConsultasNiveles.php):
  - Conteo y listado de grupos vinculados restringidos a grupos del ciclo activo actual (`p.estado = 'Activo'`). Al cerrarse el ciclo, los niveles muestran 0 grupos.
- [coordinador/grupos/ConsultasGrupos.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/grupos/ConsultasGrupos.php):
  - Filtrado del catálogo operativo para excluir grupos de periodos cerrados (`NOT EXISTS ... WHERE p.estado = 'Cerrado'`).
- [coordinador/asignaciones/ConsultasAsignaciones.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/ConsultasAsignaciones.php):
  - Restricción del listado y estadísticas operativas al periodo activo (`p.estado = 'Activo'`).
  - Optimización de búsqueda de texto mediante `CONCAT_WS` para evitar error `HY093`.
- [coordinador/historial/ConsultasHistorial.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/historial/ConsultasHistorial.php):
  - Corrección de parámetro de año en `contarPeriodosHistorial` y `obtenerPeriodosHistorial` usando `:anio IN (...)`.

---

## 3. Pruebas y Verificación
- **Prueba de Niveles:** Total: 10, Activos: 10, Inactivos: 0, Con grupos: 0. Los 10 niveles aparecen activos y con 0 grupos.
- **Prueba de Grupos:** Total en catálogo operativo: 0. Estado vacío limpio para el nuevo ciclo.
- **Prueba de Asignaciones:** Total en catálogo operativo: 0. Estado vacío limpio para el nuevo ciclo.
- **Prueba de Historial:** Periodo ID 11 "Noviembre- Diciembre 2026" intacto con 2 grupos, 2 docentes y 10 alumnos con sus métricas.
