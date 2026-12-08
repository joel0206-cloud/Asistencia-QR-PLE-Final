<?php
/**
 * ASISTENCIA QR - Módulo de Asignaciones Académicas
 * Archivo: CrudAsignaciones.php
 * Responsabilidad: Operaciones de escritura (asignar docente, reasignar, cambiar estado, inscribir, cambiar grupo y baja de alumnos)
 *                  con estricto control transaccional, validaciones PDO y protección CSRF.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasAsignaciones.php';

const CSRF_CLAVE_ASIGNACIONES = 'csrf_token_asignaciones';

/**
 * Genera o recupera el token CSRF para el módulo de asignaciones.
 */
function obtenerCsrfTokenAsignaciones(): string
{
    if (empty($_SESSION[CSRF_CLAVE_ASIGNACIONES]) || !is_string($_SESSION[CSRF_CLAVE_ASIGNACIONES])) {
        $_SESSION[CSRF_CLAVE_ASIGNACIONES] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_CLAVE_ASIGNACIONES];
}

/**
 * Valida un token CSRF provisto contra la sesión actual.
 */
function csrfAsignacionesValido(?string $token): bool
{
    return is_string($token) && hash_equals((string) ($_SESSION[CSRF_CLAVE_ASIGNACIONES] ?? ''), $token);
}

/**
 * Estructura de retorno estandarizada para operaciones CRUD.
 */
function resultadoAsignacion(bool $exito, string $mensaje, string $tipo = '', string $nombre = '', string $accion = ''): array
{
    return [
        'exito'   => $exito,
        'mensaje' => $mensaje,
        'tipo'    => $tipo,
        'nombre'  => $nombre,
        'accion'  => $accion,
    ];
}

/**
 * Valida que el periodo y el grupo existan y pertenezcan a un contexto académico activo.
 */
function validarContextoAsignable(PDO $pdo, int $periodo, int $grupo): ?string
{
    $stmt = $pdo->prepare('SELECT p.estado AS periodo_estado,
                                  g.estado AS grupo_estado,
                                  n.estado AS nivel_estado,
                                  g.nombre_grupo,
                                  n.nombre_level
                             FROM periodos_escolares p 
                            CROSS JOIN grupos g 
                            INNER JOIN niveles n ON n.id_nivel = g.id_nivel 
                            WHERE p.id_periodo = :periodo 
                              AND g.id_grupo = :grupo 
                            LIMIT 1');
    $stmt->execute([':periodo' => $periodo, ':grupo' => $grupo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        return 'El periodo escolar o grupo seleccionado no existe en el sistema.';
    }

    if ($fila['periodo_estado'] === 'Pausado') {
        return 'El periodo escolar se encuentra en pausa. Reanude el periodo para realizar nuevas asignaciones o inscripciones.';
    }

    if ($fila['periodo_estado'] !== 'Activo') {
        return 'Solo es posible realizar o modificar asignaciones en periodos escolares activos.';
    }

    if ($fila['grupo_estado'] !== 'Activo' || $fila['nivel_estado'] !== 'Activo') {
        return 'Tanto el grupo como su nivel de inglés deben estar activos para gestionar asignaciones.';
    }

    return null;
}

/**
 * Crea una nueva asignación de docente a un grupo en un periodo escolar.
 * Regla: Un grupo solo puede tener un docente activo por periodo escolar.
 */
function crearAsignacionDocente(PDO $pdo, int $periodo, int $grupo, string $docente, string $diasSemana = '', string $horaInicio = '', string $horaFin = ''): array
{
    if ($periodo <= 0 || $grupo <= 0 || trim($docente) === '') {
        return resultadoAsignacion(false, 'Debe seleccionar un periodo escolar, un grupo y un docente válidos.');
    }

    $errorContexto = validarContextoAsignable($pdo, $periodo, $grupo);
    if ($errorContexto !== null) {
        return resultadoAsignacion(false, $errorContexto);
    }

    // Verificar docente activo (rol 2)
    $stmtDoc = $pdo->prepare("SELECT CONCAT(nombre, ' ', apellido_paterno) AS nom FROM usuarios WHERE numero_identificador = :docente AND id_rol = 2 AND estado = 'Activo'");
    $stmtDoc->execute([':docente' => $docente]);
    $docenteFila = $stmtDoc->fetch(PDO::FETCH_ASSOC);
    if (!$docenteFila) {
        return resultadoAsignacion(false, 'El docente seleccionado no existe o no se encuentra activo.');
    }

    // Obtener información del grupo para notificaciones comprensibles
    $stmtG = $pdo->prepare('SELECT g.nombre_grupo, n.nombre_level FROM grupos g INNER JOIN niveles n ON n.id_nivel = g.id_nivel WHERE g.id_grupo = :grupo');
    $stmtG->execute([':grupo' => $grupo]);
    $infoG = $stmtG->fetch(PDO::FETCH_ASSOC) ?: ['nombre_grupo' => (string) $grupo, 'nombre_level' => ''];
    $nombreDescriptivo = $infoG['nombre_level'] . ' - ' . $infoG['nombre_grupo'];

    // Comprobar si ya existe un docente activo en este grupo y periodo
    $stmtCheck = $pdo->prepare("SELECT 1 FROM asignaciones_docente WHERE id_grupo = :grupo AND id_periodo = :periodo AND estado = 'Activa'");
    $stmtCheck->execute([':grupo' => $grupo, ':periodo' => $periodo]);
    if ($stmtCheck->fetchColumn()) {
        return resultadoAsignacion(false, 'El grupo seleccionado ya cuenta con un docente activo asignado en este periodo.');
    }

    $diasVal = trim($diasSemana) !== '' ? trim($diasSemana) : null;
    $horaIniVal = trim($horaInicio) !== '' ? trim($horaInicio) : null;
    $horaFinVal = trim($horaFin) !== '' ? trim($horaFin) : null;

    try {
        $insert = $pdo->prepare("INSERT INTO asignaciones_docente (numero_docente, id_grupo, id_periodo, dias_semana, hora_inicio, hora_fin, estado) 
                                 VALUES (:docente, :grupo, :periodo, :dias_semana, :hora_inicio, :hora_fin, 'Activa')");
        $insert->execute([
            ':docente'     => $docente,
            ':grupo'       => $grupo,
            ':periodo'     => $periodo,
            ':dias_semana' => $diasVal,
            ':hora_inicio' => $horaIniVal,
            ':hora_fin'    => $horaFinVal,
        ]);

        return resultadoAsignacion(true, '', 'la asignación para el grupo', $nombreDescriptivo, 'crear');
    } catch (PDOException $e) {
        error_log('[BD Error] crearAsignacionDocente: ' . $e->getMessage());
        if (($e->errorInfo[0] ?? '') === '23000') {
            return resultadoAsignacion(false, 'El grupo ya cuenta con una asignación activa en este periodo escolar.');
        }
        return resultadoAsignacion(false, 'No fue posible registrar la asignación docente debido a un error interno.');
    }
}

/**
 * Reasigna el docente de un grupo actualizando el registro activo.
 */
function reasignarDocente(PDO $pdo, int $idAsignacionDocente, string $nuevoDocente, string $diasSemana = '', string $horaInicio = '', string $horaFin = ''): array
{
    $actual = obtenerAsignacionPorId($pdo, $idAsignacionDocente);
    if (!$actual || $actual['estado'] !== 'Activa') {
        return resultadoAsignacion(false, 'La asignación docente seleccionada no existe o ya no se encuentra activa.');
    }

    if (trim($nuevoDocente) === '') {
        return resultadoAsignacion(false, 'Debe especificar un docente activo.');
    }

    $errorContexto = validarContextoAsignable($pdo, (int) $actual['id_periodo'], (int) $actual['id_grupo']);
    if ($errorContexto !== null) {
        return resultadoAsignacion(false, $errorContexto);
    }

    $stmtDoc = $pdo->prepare("SELECT 1 FROM usuarios WHERE numero_identificador = :docente AND id_rol = 2 AND estado = 'Activo'");
    $stmtDoc->execute([':docente' => $nuevoDocente]);
    if (!$stmtDoc->fetchColumn()) {
        return resultadoAsignacion(false, 'El nuevo docente seleccionado no está disponible.');
    }

    $nombreDescriptivo = $actual['nombre_level'] . ' - ' . $actual['nombre_grupo'];

    $diasVal = trim($diasSemana) !== '' ? trim($diasSemana) : ($actual['dias_semana'] ?? null);
    $horaIniVal = trim($horaInicio) !== '' ? trim($horaInicio) : ($actual['hora_inicio'] ?? null);
    $horaFinVal = trim($horaFin) !== '' ? trim($horaFin) : ($actual['hora_fin'] ?? null);

    try {
        // Actualizar directamente el docente asignado y horario en el registro existente
        $upd = $pdo->prepare("UPDATE asignaciones_docente 
                                 SET numero_docente = :docente,
                                     dias_semana = :dias_semana,
                                     hora_inicio = :hora_inicio,
                                     hora_fin = :hora_fin
                               WHERE id_asignacion_docente = :id 
                                 AND estado = 'Activa'");
        $upd->execute([
            ':docente'     => $nuevoDocente,
            ':dias_semana' => $diasVal,
            ':hora_inicio' => $horaIniVal,
            ':hora_fin'    => $horaFinVal,
            ':id'          => $idAsignacionDocente,
        ]);

        return resultadoAsignacion(true, '', 'la reasignación docente para el grupo', $nombreDescriptivo, 'editar');
    } catch (Throwable $e) {
        error_log('[BD Error] reasignarDocente: ' . $e->getMessage());
        return resultadoAsignacion(false, 'No fue posible completar la reasignación docente.');
    }
}

/**
 * Activa o desactiva una asignación docente existente.
 */
function cambiarEstadoAsignacionDocente(PDO $pdo, int $idAsignacionDocente): array
{
    $actual = obtenerAsignacionPorId($pdo, $idAsignacionDocente);
    if (!$actual) {
        return resultadoAsignacion(false, 'La asignación seleccionada no existe en el sistema.');
    }

    $errorContexto = validarContextoAsignable($pdo, (int) $actual['id_periodo'], (int) $actual['id_grupo']);
    if ($errorContexto !== null) {
        return resultadoAsignacion(false, $errorContexto);
    }

    $nuevoEstado = ($actual['estado'] === 'Activa') ? 'Inactiva' : 'Activa';
    $nombreDescriptivo = $actual['nombre_level'] . ' - ' . $actual['nombre_grupo'];

    // Si se desea desactivar, bloquear si existe un pase de lista en curso
    if ($nuevoEstado === 'Inactiva') {
        $stmtSesionActiva = $pdo->prepare(
            "SELECT 1
               FROM sesiones_asistencia
              WHERE id_asignacion_docente = :id_asignacion
                AND estado = 'Iniciada'
              LIMIT 1"
        );
        $stmtSesionActiva->execute([':id_asignacion' => $idAsignacionDocente]);
        if ($stmtSesionActiva->fetchColumn()) {
            return resultadoAsignacion(
                false,
                'No se puede desactivar este grupo porque tiene un pase de lista en curso.'
            );
        }
    }

    // Si se desea activar, verificar que no haya otro docente activo en este grupo y periodo
    if ($nuevoEstado === 'Activa') {
        $stmtCheck = $pdo->prepare("SELECT 1 FROM asignaciones_docente 
                                     WHERE id_grupo = :grupo 
                                       AND id_periodo = :periodo 
                                       AND estado = 'Activa' 
                                       AND id_asignacion_docente <> :id");
        $stmtCheck->execute([
            ':grupo'   => $actual['id_grupo'],
            ':periodo' => $actual['id_periodo'],
            ':id'      => $idAsignacionDocente,
        ]);
        if ($stmtCheck->fetchColumn()) {
            return resultadoAsignacion(false, 'No es posible activar esta asignación porque el grupo ya cuenta con otro docente activo en este periodo.');
        }
    }

    try {
        $upd = $pdo->prepare('UPDATE asignaciones_docente SET estado = :estado WHERE id_asignacion_docente = :id');
        $upd->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $idAsignacionDocente,
        ]);

        $accion = ($nuevoEstado === 'Activa') ? 'activar' : 'desactivar';
        return resultadoAsignacion(true, '', 'la asignación docente del grupo', $nombreDescriptivo, $accion);
    } catch (PDOException $e) {
        error_log('[BD Error] cambiarEstadoAsignacionDocente: ' . $e->getMessage());
        return resultadoAsignacion(false, 'No fue posible cambiar el estado de la asignación.');
    }
}

/**
 * Inscribe uno o varios alumnos a un grupo en un periodo escolar.
 * Valida que el grupo tenga docente activo y que ningún alumno esté asignado a otro grupo en el mismo periodo.
 */
function inscribirAlumnos(PDO $pdo, int $periodo, int $grupo, array $matriculas): array
{
    $matriculasLimpias = array_values(array_unique(array_filter(array_map('trim', array_map('strval', $matriculas)))));
    if (empty($matriculasLimpias)) {
        return resultadoAsignacion(false, 'Seleccione al menos un alumno para inscribir en el grupo.');
    }

    $errorContexto = validarContextoAsignable($pdo, $periodo, $grupo);
    if ($errorContexto !== null) {
        return resultadoAsignacion(false, $errorContexto);
    }

    // Regla: El grupo debe tener docente activo asignado antes de inscribir alumnos
    $stmtDoc = $pdo->prepare("SELECT 1 FROM asignaciones_docente WHERE id_grupo = :grupo AND id_periodo = :periodo AND estado = 'Activa'");
    $stmtDoc->execute([':grupo' => $grupo, ':periodo' => $periodo]);
    if (!$stmtDoc->fetchColumn()) {
        return resultadoAsignacion(false, 'El grupo debe contar con un maestro activo asignado antes de poder inscribir alumnos.');
    }

    // Obtener nombre del grupo
    $stmtG = $pdo->prepare('SELECT g.nombre_grupo, n.nombre_level FROM grupos g INNER JOIN niveles n ON n.id_nivel = g.id_nivel WHERE g.id_grupo = :grupo');
    $stmtG->execute([':grupo' => $grupo]);
    $infoG = $stmtG->fetch(PDO::FETCH_ASSOC) ?: ['nombre_grupo' => (string) $grupo, 'nombre_level' => ''];
    $nombreGrupo = $infoG['nombre_level'] . ' - ' . $infoG['nombre_grupo'];

    $transaccionIniciadaAqui = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciadaAqui = true;
        }

        $stmtAlumno = $pdo->prepare("SELECT estado, CONCAT(nombre, ' ', apellido_paterno) AS nombre_completo FROM alumnos WHERE matricula = :mat LIMIT 1");

        $stmtAsigActiva = $pdo->prepare("
            SELECT aa.id_periodo, p.nombre AS periodo_nombre, g.nombre_grupo, n.nombre_level
              FROM asignaciones_alumno aa
             INNER JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
             INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
             INNER JOIN niveles n ON n.id_nivel = g.id_nivel
             WHERE aa.matricula = :mat
               AND aa.fecha_fin IS NULL
             LIMIT 1
        ");

        $stmtInserta = $pdo->prepare('INSERT INTO asignaciones_alumno (matricula, id_grupo, id_periodo, fecha_inicio) 
                                      VALUES (:mat, :grupo, :periodo, CURDATE())');

        foreach ($matriculasLimpias as $mat) {
            $stmtAlumno->execute([':mat' => $mat]);
            $infoAlumno = $stmtAlumno->fetch(PDO::FETCH_ASSOC);
            if (!$infoAlumno) {
                throw new RuntimeException("El alumno con matrícula '{$mat}' no existe en el sistema.");
            }
            if ($infoAlumno['estado'] !== 'Activo') {
                throw new RuntimeException("El alumno con matrícula '{$mat}' ({$infoAlumno['nombre_completo']}) se encuentra inactivo.");
            }

            // Regla: Un alumno no puede tener dos asignaciones activas simultáneamente en ningún periodo
            $stmtAsigActiva->execute([':mat' => $mat]);
            $asigActiva = $stmtAsigActiva->fetch(PDO::FETCH_ASSOC);
            if ($asigActiva) {
                if ((int) $asigActiva['id_periodo'] === $periodo) {
                    throw new RuntimeException("El alumno '{$infoAlumno['nombre_completo']}' ({$mat}) ya está inscrito en este periodo en el grupo {$asigActiva['nombre_level']} - {$asigActiva['nombre_grupo']}.");
                } else {
                    throw new RuntimeException("El alumno '{$infoAlumno['nombre_completo']}' ({$mat}) tiene una inscripción activa en el periodo '{$asigActiva['periodo_nombre']}' ({$asigActiva['nombre_level']} - {$asigActiva['nombre_grupo']}). Cierre o finalice dicha asignación antes de inscribirlo a un nuevo periodo.");
                }
            }

            $stmtInserta->execute([
                ':mat'     => $mat,
                ':grupo'   => $grupo,
                ':periodo' => $periodo,
            ]);
        }

        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->commit();
        }
        $totalInscritos = count($matriculasLimpias);
        return resultadoAsignacion(true, '', 'la inscripción de ' . $totalInscritos . ' alumno(s) en', $nombreGrupo, 'crear');
    } catch (Throwable $e) {
        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] inscribirAlumnos: ' . $e->getMessage());

        // Control defensivo de duplicidad (1062) ante operaciones simultáneas en la base de datos
        if ($e instanceof PDOException && (($e->errorInfo[0] ?? '') === '23000' || ($e->errorInfo[1] ?? 0) === 1062)) {
            return resultadoAsignacion(false, 'Uno o más alumnos ya cuentan con una asignación activa registrada en el sistema o fueron inscritos de manera concurrente.');
        }

        return resultadoAsignacion(false, ($e instanceof RuntimeException) ? $e->getMessage() : 'No fue posible completar la inscripción de los alumnos.');
    }
}

/**
 * Da de baja a un alumno de su grupo actual conservando el historial (registra fecha_fin = CURDATE()).
 */
function darBajaAlumno(PDO $pdo, int $idAsignacionAlumno): array
{
    $stmt = $pdo->prepare('SELECT aa.*, p.estado AS periodo_estado,
                                  CONCAT(a.nombre, " ", a.apellido_paterno) AS nombre_alumno,
                                  g.nombre_grupo, n.nombre_level
                             FROM asignaciones_alumno aa 
                             INNER JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo 
                             INNER JOIN alumnos a ON a.matricula = aa.matricula
                             INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
                             INNER JOIN niveles n ON n.id_nivel = g.id_nivel
                            WHERE aa.id_asignacion_alumno = :id 
                              AND aa.fecha_fin IS NULL 
                            LIMIT 1');
    $stmt->execute([':id' => $idAsignacionAlumno]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        return resultadoAsignacion(false, 'La inscripción seleccionada no existe o ya fue desactivada.');
    }

    if (!in_array((string) $fila['periodo_estado'], ['Activo', 'Pausado'], true)) {
        return resultadoAsignacion(false, 'Solo es posible desactivar inscripciones en periodos escolares vigentes.');
    }

    try {
        $upd = $pdo->prepare('UPDATE asignaciones_alumno SET fecha_fin = CURDATE() WHERE id_asignacion_alumno = :id');
        $upd->execute([':id' => $idAsignacionAlumno]);

        return resultadoAsignacion(true, '', 'la inscripción de', (string) $fila['nombre_alumno'], 'desactivar');
    } catch (PDOException $e) {
        error_log('[BD Error] darBajaAlumno: ' . $e->getMessage());
        return resultadoAsignacion(false, 'No fue posible desactivar la inscripción.');
    }
}

/**
 * Cambia a un alumno de grupo en el mismo periodo conservando el historial.
 * Cierra la inscripción previa (fecha_fin = CURDATE()) y crea una nueva en el grupo destino.
 */
function cambiarGrupoAlumno(PDO $pdo, int $idAsignacionAlumno, int $nuevoGrupo): array
{
    $stmt = $pdo->prepare('SELECT aa.*, 
                                  CONCAT(a.nombre, " ", a.apellido_paterno) AS nombre_alumno
                             FROM asignaciones_alumno aa 
                             INNER JOIN alumnos a ON a.matricula = aa.matricula
                            WHERE aa.id_asignacion_alumno = :id 
                              AND aa.fecha_fin IS NULL 
                            LIMIT 1');
    $stmt->execute([':id' => $idAsignacionAlumno]);
    $actual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$actual) {
        return resultadoAsignacion(false, 'La inscripción del alumno seleccionada no se encuentra activa.');
    }

    if ($nuevoGrupo <= 0 || $nuevoGrupo === (int) $actual['id_grupo']) {
        return resultadoAsignacion(false, 'Seleccione un grupo destino diferente al grupo actual.');
    }

    $errorContexto = validarContextoAsignable($pdo, (int) $actual['id_periodo'], $nuevoGrupo);
    if ($errorContexto !== null) {
        return resultadoAsignacion(false, $errorContexto);
    }

    // Regla: El nuevo grupo debe tener un docente activo en este periodo
    $stmtDoc = $pdo->prepare("SELECT 1 FROM asignaciones_docente WHERE id_grupo = :grupo AND id_periodo = :periodo AND estado = 'Activa'");
    $stmtDoc->execute([':grupo' => $nuevoGrupo, ':periodo' => $actual['id_periodo']]);
    if (!$stmtDoc->fetchColumn()) {
        return resultadoAsignacion(false, 'El grupo destino no cuenta con un maestro activo asignado.');
    }

    // Nombre descriptivo del nuevo grupo
    $stmtG = $pdo->prepare('SELECT g.nombre_grupo, n.nombre_level FROM grupos g INNER JOIN niveles n ON n.id_nivel = g.id_nivel WHERE g.id_grupo = :grupo');
    $stmtG->execute([':grupo' => $nuevoGrupo]);
    $infoG = $stmtG->fetch(PDO::FETCH_ASSOC) ?: ['nombre_grupo' => (string) $nuevoGrupo, 'nombre_level' => ''];
    $nombreGrupoDestino = $infoG['nombre_level'] . ' - ' . $infoG['nombre_grupo'];

    $transaccionIniciadaAqui = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $transaccionIniciadaAqui = true;
        }

        // 1. Finalizar asignación previa
        $upd = $pdo->prepare('UPDATE asignaciones_alumno SET fecha_fin = CURDATE() WHERE id_asignacion_alumno = :id');
        $upd->execute([':id' => $idAsignacionAlumno]);

        // 2. Crear nueva asignación en el grupo destino
        $ins = $pdo->prepare('INSERT INTO asignaciones_alumno (matricula, id_grupo, id_periodo, fecha_inicio) 
                              VALUES (:mat, :grupo, :periodo, CURDATE())');
        $ins->execute([
            ':mat'     => $actual['matricula'],
            ':grupo'   => $nuevoGrupo,
            ':periodo' => $actual['id_periodo'],
        ]);

        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->commit();
        }
        return resultadoAsignacion(true, '', 'el cambio de grupo del alumno ' . $actual['nombre_alumno'] . ' hacia', $nombreGrupoDestino, 'editar');
    } catch (Throwable $e) {
        if ($transaccionIniciadaAqui && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] cambiarGrupoAlumno: ' . $e->getMessage());
        return resultadoAsignacion(false, 'No fue posible realizar el cambio de grupo del alumno.');
    }
}
