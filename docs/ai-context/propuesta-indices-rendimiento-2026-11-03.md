# Propuesta condicionada de índices — rendimiento y concurrencia

**Estado:** propuesta; no ejecutar ni convertir en migración todavía.

## Hechos comprobados

- `alumnos` tiene clave primaria `matricula`; no se observó un índice de apoyo para el orden por apellidos, nombre y matrícula.
- Con tres filas, MySQL eligió escaneo completo. No justifica crear un índice sin pruebas representativas.
- La búsqueda usa `LIKE '%texto%'` y `CONCAT`; un B-tree normal no la acelera.
- `asistencias` ya tiene `uq_asistencia_sesion_alumno(id_sesion, matricula)`. No se propone una restricción QR duplicada.

## Candidatos que requieren prueba previa

| Consulta objetivo | Candidato | Evidencia necesaria | Reversión |
| --- | --- | --- | --- |
| Directorio por estado y nombre | `(estado, apellido_paterno, apellido_materno, nombre, matricula)` en `alumnos` | `EXPLAIN ANALYZE` con volumen de prueba y mejora p95 | eliminar solo ese índice por nombre explícito |
| Directorio por carrera y nombre | `(id_carrera, apellido_paterno, apellido_materno, nombre, matricula)` en `alumnos` | igual, sin empeorar escrituras | eliminar solo ese índice por nombre explícito |

No crear ambos candidatos por defecto. Primero hay que medir frecuencia de filtros y cardinalidad, comparar planes antes/después en la base aislada y obtener aprobación expresa. Toda migración deberá llevar respaldo, `SHOW CREATE TABLE`, `SHOW INDEX`, `EXPLAIN ANALYZE` y plan de reversión.

## QR posterior

La restricción única comprobada debe complementarse con transacción breve, vigencia de sesión, manejo idempotente del conflicto único, control de ráfaga y respuesta mínima. La meta p95 menor de 500 ms solo se valida con 100 escaneos/minuto junto con 100–250 lecturas concurrentes en entorno aislado.
