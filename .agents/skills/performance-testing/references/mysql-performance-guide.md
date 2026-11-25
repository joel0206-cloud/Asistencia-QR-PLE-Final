# Guía de Auditoría y Optimización de Rendimiento en MySQL

En **ASISTENCIA QR**, MySQL es la fuente de verdad y el punto donde converge la concurrencia crítica (por ejemplo, decenas de alumnos escaneando códigos QR en el mismo minuto).

---

## 1. Detección de Consultas Lentas con EXPLAIN y EXPLAIN ANALYZE

Para analizar el plan de ejecución de cualquier consulta:

```sql
EXPLAIN FORMAT=TREE
SELECT s.id_sesion, s.estado, s.fecha_hora_inicio, g.nombre_grupo
FROM sesiones_asistencia s
JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
JOIN grupos g ON g.id_grupo = ad.id_grupo
WHERE s.id_sesion = 1 AND ad.numero_docente = 'MAT212LO';
```

En MySQL 8.0+:
```sql
EXPLAIN ANALYZE
SELECT DISTINCT a.matricula
FROM asignaciones_alumno aa
JOIN alumnos a ON a.matricula = aa.matricula
JOIN asignaciones_docente ad ON ad.id_grupo = aa.id_grupo AND ad.id_periodo = aa.id_periodo
WHERE ad.id_asignacion_docente = 28 AND a.estado = 'Activo';
```

### Indicadores Clave en la Salida de EXPLAIN:
- **`type: ALL` (Alerta Roja):** Escaneo de tabla completa. Requiere agregar o corregir un índice.
- **`type: ref` o `eq_ref` (Óptimo):** Búsqueda directa por índice.
- **`Using filesort` / `Using temporary`:** Ordenamiento en disco o tabla temporal; optimizable con índices compuestos alineados a `ORDER BY` y `GROUP BY`.

---

## 2. Puntos Críticos de Bloqueo en ASISTENCIA QR

### Transacciones con `FOR UPDATE`:
Los módulos de asistencia utilizan bloqueos pesimistas para prevenir condiciones de carrera:
1. `docentes/clases/CrudClases.php` bloquea la sesión y la asignación.
2. `docentes/clases/RegistrarAsistencia.php` bloquea cada fila de `asistencias` a actualizar.
3. `estudiante/procesar_asistencia.php` bloquea la sesión activa mientras registra la asistencia.

### Reglas para Prevenir Bloqueos (Deadlocks) y Contención:
- **Transacciones ultra cortas:** Nunca realizar llamadas de red, hashes lentos de contraseñas ni operaciones I/O dentro de un bloque `beginTransaction() ... commit()`.
- **Índices en Claves Foráneas:** Asegurar que `asistencias.id_sesion` y `asistencias.matricula` cuenten con índices B-Tree para que los bloqueos de fila no se degraden a bloqueos de tabla.
- **Diagnóstico de Bloqueos Activos:**
```sql
SHOW FULL PROCESSLIST;
SHOW ENGINE INNODB STATUS;
```

---

## 3. Lista de Índices de Alto Rendimiento en ASISTENCIA QR

Verificar periódicamente que las siguientes tablas conserven sus índices clave:

1. **`asistencias`:**
   - `PRIMARY KEY (id_asistencia)`
   - `KEY (id_sesion, matricula)` -> Esencial para verificar asistencia preexistente sin escaneo completo.
   - `KEY (id_sesion, estado_asistencia)` -> Acelera el conteo del monitor en vivo `EstadoSesionLive.php`.
2. **`sesiones_asistencia`:**
   - `PRIMARY KEY (id_sesion)`
   - `KEY (id_asignacion_docente, estado)` -> Acelera la búsqueda de sesión activa de clase.
3. **`asignaciones_alumno`:**
   - `KEY (id_grupo, id_periodo, matricula)` -> Acelera la validación de inscripción del alumno.
