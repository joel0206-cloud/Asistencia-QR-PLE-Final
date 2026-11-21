# Bitácora de Intervención: Implementación del Módulo de Asignaciones Académicas

**Fecha:** 2026-10-23  
**Alcance:** Módulo de Asignaciones (`coordinador/asignaciones/`), tarjeta en Panel Principal (`PanelCoordinador.php`), navegación en Menú Lateral (`menu.php`), capa CRUD, consultas, modales accesibles y exportaciones oficiales (XLSX, PDF, CSV).

---

## 1. Verificación Previa del Esquema de Base de Datos

Antes de realizar cualquier modificación, se ejecutó una inspección exhaustiva de la base de datos MySQL (`control_asistencia_ingles`):
1. **Inspección de duplicados en producción:**
   - Se ejecutó consulta de agregación sobre `asignaciones_docente` (`GROUP BY id_grupo, id_periodo HAVING COUNT(*) > 1`).
   - **Resultado:** 0 registros duplicados encontrados.
2. **Estructura e índices existentes comprobados:**
   - La tabla `asignaciones_docente` ya disponía de la columna virtual almacenada `asignacion_activa` y el índice de unicidad `UNIQUE KEY uq_grupo_periodo_docente_activo (id_grupo, id_periodo, asignacion_activa)`.
   - La tabla `asignaciones_alumno` ya disponía de la columna virtual `asignacion_activa` y el índice de unicidad `UNIQUE KEY uq_alumno_periodo_asignacion_activa (matricula, id_periodo, asignacion_activa)`.
   - Por tanto, la integridad de unicidad requerida ("un solo maestro activo por grupo y periodo", y "un alumno en un solo grupo activo por periodo") ya estaba garantizada y respaldada a nivel de motor de base de datos sin necesidad de alterar destructivamente el esquema.

---

## 2. Archivos Creados y Modificados

### Archivos Creados / Refactorizados:
- [coordinador/asignaciones/Index.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/Index.php):
  - Vista principal completa, estructurada y limpia (eliminando la versión minificada).
  - Breadcrumbs accesibles, 4 tarjetas de estadísticas (`stats-grid`), barra de búsqueda en vivo, filtros por periodo, nivel y estado.
  - Botones de exportación oficiales respetando filtros (Excel, PDF y CSV).
  - Tabla de resultados con periodo escolar, nivel/grupo, maestro con contacto completo, conteo de alumnos y badges de estado.
  - Modales accesibles (`modalDocente` y `modalAlumnos`) con navegación por teclado y soporte de tecla ESC.
- [coordinador/asignaciones/ConsultasAsignaciones.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/ConsultasAsignaciones.php):
  - Consultas preparadas PDO con soporte para búsqueda combinada (nombre docente, nivel, grupo, correo institucional).
  - Consultas optimizadas para listar periodos, niveles y grupos activos.
  - Endpoint de consulta relacional para obtener alumnos inscritos activos y alumnos disponibles (con carrera, grupo académico, semestre y teléfono).
- [coordinador/asignaciones/CrudAsignaciones.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/CrudAsignaciones.php):
  - Transacciones atómicas y seguras (`beginTransaction()`, `commit()`, `rollBack()`) con soporte para transacciones anidadas.
  - Validación de periodos escolares cerrados (inmutabilidad).
  - Validación de unicidad de docente por grupo y periodo.
  - Reasignación de docentes conservando el historial (desactiva el actual e inserta el nuevo).
  - Inscripción de alumnos validando disponibilidad.
  - Baja de alumnos mediante `fecha_fin = CURDATE()` conservando historial.
  - Cambio de grupo cerrando asignación previa e iniciando nueva en el grupo destino.
- [coordinador/asignaciones/Procesar.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/Procesar.php):
  - Controlador bajo patrón POST/Redirect/GET (PRG).
  - Validación de token CSRF.
  - Despacho estandarizado de notificaciones flash (`notificarCreacionExitosa`, `notificarActualizacionExitosa`, `notificarActivacionExitosa`, `notificarDesactivacionExitosa`, `notificarError`).
- [coordinador/asignaciones/ExportadorAsignaciones.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/asignaciones/ExportadorAsignaciones.php):
  - Generación de CSV con marca BOM UTF-8 y sanitización de inyección de fórmulas.
  - Generación de Excel XLSX auténtico en memoria empaquetado en ZIP.
  - Generación de PDF 1.4 auténtico en formato carta horizontal landscape con tipografía Helvetica institucional.
- [assets/css/coordinador/asignaciones/asignaciones.css](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/asignaciones/asignaciones.css):
  - Diseño moderno, pulido y responsive acorde a la paleta institucional Rosa del sistema.
- [assets/js/coordinador/asignaciones/asignaciones.js](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/js/coordinador/asignaciones/asignaciones.js):
  - Interacciones seguras, escape HTML contra XSS, carga asíncrona de alumnos, confirmaciones y gestión de modales.

### Integración en Navegación y Panel Principal:
- [coordinador/PanelCoordinador.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/PanelCoordinador.php):
  - Incorporación de métrica en tiempo real `$totalAsignaciones` consultando `asignaciones_docente WHERE estado = 'Activa'`.
  - Tarjeta de acceso directo `#cardAsignaciones` en la cuadrícula de tarjetas (`cards-grid`).
- [assets/css/coordinador/global/panel_coordinador.css](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/assets/css/coordinador/global/panel_coordinador.css):
  - Estilos temáticos para `.card-icon-box.asignaciones`.
- [coordinador/menu.php](file:///c:/Users/ANGEL/Desktop/ASISTENCIA%20QR/coordinador/menu.php):
  - Enlace al submódulo `coordinador/asignaciones/Index.php` plenamente integrado y activo con tooltip accesible.

---

## 3. Pruebas Ejecutadas y Resultados

Se implementó y ejecutó una suite de pruebas de integración transaccional con reversión automática (rollback al 100%):
1. **Validación de inmutabilidad en periodos cerrados:** Rechaza asignaciones en periodos escolares con estado 'Cerrado' -> **Aprobada [OK]**
2. **Creación de asignación activa:** Registra docente en grupo y periodo activo -> **Aprobada [OK]**
3. **Restricción de unicidad docente:** Impide asignar un segundo docente activo al mismo grupo y periodo -> **Aprobada [OK]**
4. **Docente multi-grupo:** Permite que un mismo docente imparta diferentes grupos en el mismo periodo -> **Aprobada [OK]**
5. **Reasignación de docente:** Desactiva asignación anterior y genera una nueva conservando el historial -> **Aprobada [OK]**
6. **Inscripción de alumnos:** Inscribe alumnos activos verificando que el grupo tenga maestro activo -> **Aprobada [OK]**
7. **Restricción de alumno en un solo grupo por periodo:** Impide doble inscripción del mismo alumno en el mismo periodo -> **Aprobada [OK]**
8. **Cambio de grupo de alumno:** Cierra asignación con `fecha_fin = CURDATE()` y crea la nueva en grupo destino conservando historial -> **Aprobada [OK]**
9. **Baja de alumno:** Registra `fecha_fin = CURDATE()` conservando el registro histórico -> **Aprobada [OK]**
10. **Desactivación y activación:** Manejo de estados de asignación docente -> **Aprobada [OK]**
11. **Exportación CSV:** Genera archivo con BOM UTF-8 y datos reales -> **Aprobada [OK]**
12. **Exportación XLSX:** Genera archivo OpenXML ZIP válido -> **Aprobada [OK]**
13. **Exportación PDF:** Genera documento PDF 1.4 estructurado -> **Aprobada [OK]**
14. **Sintaxis PHP (`php -l`):** 0 errores de sintaxis en todos los archivos modificados -> **Aprobada [OK]**
15. **Protección de base de datos:** Ningún dato de producción fue alterado ni eliminado durante las pruebas.

---

## 4. Corrección Post-Despliegue

- **Causa:** En `ConsultasAsignaciones.php` (`obtenerDetalleAlumnosAsignacion()`), se referenciaba directamente `c.nombre_carrera` en lugar de `c.nombre AS nombre_carrera` (debido a que en la tabla `carreras` la columna se llama `nombre`). Esto provocaba un error `PDOException 1054 Unknown column 'c.nombre_carrera'` al solicitar el modal de alumnos vía AJAX (`GET /coordinador/asignaciones/Index.php?api=alumnos&id=9`).
- **Solución:** Se corrigieron ambas consultas preparadas (`inscritos` y `disponibles`) utilizando el alias correcto `c.nombre AS nombre_carrera`.
- **Prueba:** Se verificó la ejecución directa de la consulta para el ID 9 con `config/conexion.php`, confirmando respuesta exitosa con datos de alumnos y su carrera sin errores.

---

## 5. Estandarización Visual de Módulos y Exportaciones

- **Amplitud visual unificada:** Se ajustaron los contenedores de `Alumnos`, `Asignaciones`, `Periodos` y `Docentes` a ancho fluido al 100% con espaciado responsivo (`clamp(1rem, 2.2vw, 2.5rem)`). A petición expresa, `Niveles` y `Grupos` conservaron su ancho centrado original (`max-width: 1400px`).
- **Botones de Exportación Oficiales:** Se unificó el diseño de botones de exportación (Excel verde, PDF rojo, CSV slate con íconos vectoriales SVG limpios) en una clase global en `panel_coordinador.css`.
- **Desacoplamiento de herramientas y tablas:** Se separaron las barras de herramientas flotantes (`toolbar-card`) de los contenedores de tabla (`table-card`).
- **Próximo objetivo autorizado:** Panel de docentes y sus funciones académicas/asistenciales.
