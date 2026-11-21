# Bitácora: rendimiento y concurrencia — piloto Alumnos

**Fecha:** 2026-11-03  
**Alcance:** línea base de solo lectura y módulo piloto `coordinador/alumnos/`.
No se modificó esquema, datos de producción, QR ni otros módulos.

## Evidencia observada

- PHP CLI: 8.2.35; PDO conectado: MySQL 8.4.3.
- El cliente MariaDB local no pudo autenticarse con `caching_sha2_password`; la inspección se hizo por PDO de solo lectura.
- Conteos observados: `alumnos=3`, `asignaciones_alumno=0`, `asistencias=0`. No son representativos de carga.
- `EXPLAIN` del filtro por estado mostró exploración completa de `alumnos` (`ALL`, sin índice elegido).
- `asistencias` tiene `uq_asistencia_sesion_alumno(id_sesion, matricula)`, restricción única adecuada para evitar duplicados por sesión y alumno.

## Cambio reversible del piloto

- Se separaron conteo filtrado y consulta paginada; `LIMIT/OFFSET` son parámetros PDO enteros.
- La tabla usa 50 filas por defecto y un máximo de 100. Conserva filtros y tamaño de página; el orden termina por `matricula`.
- Las exportaciones siguen usando el resultado filtrado completo, no solo la página visible.
- Los filtros pasan al servidor para que una página no oculte resultados fuera de ella.

## Validación ejecutada

- `php -l coordinador/alumnos/ConsultasAlumnos.php`: correcto.
- `php -l coordinador/alumnos/Index.php`: correcto.
- `node --check assets/js/coordinador/alumnos.js`: correcto.
- Prueba PDO con límite 2: total 3, páginas de 2 y 1, sin matrículas repetidas ni omitidas.
- `git diff --check`: correcto.

## Pendiente

Medir p50/p95/p99, memoria, consultas y errores con volumen representativo en la base aislada; ejecutar regresión autenticada de permisos, CSRF, PRG, CRUD, estado, filtros y exportaciones; y definir el flujo QR antes de implementarlo.
