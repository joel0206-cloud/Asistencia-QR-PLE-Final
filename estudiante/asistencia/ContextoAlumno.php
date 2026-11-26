<?php
declare(strict_types=1);

/**
 * Contexto del alumno autenticado - Portal Estudiantil
 * Archivo: estudiante/asistencia/ContextoAlumno.php
 *
 * No cierra la sesión: cada punto de entrada decide cuándo hacerlo.
 */

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

/**
 * Valida la sesión activa y verifica que corresponda estrictamente al rol Alumno.
 *
 * @return array{estado:'ok'|'no_autenticado'|'rol_no_permitido', matricula:string, id_rol:int}
 */
function contextoAlumno(PDO $pdo): array
{
    iniciarSesionSegura();

    if (!estaAutenticado()) {
        return ['estado' => 'no_autenticado', 'matricula' => '', 'id_rol' => 0];
    }

    $usuario = obtenerUsuarioSesion();
    if ($usuario === null) {
        return ['estado' => 'no_autenticado', 'matricula' => '', 'id_rol' => 0];
    }

    $idRol = (int) ($usuario['id_rol'] ?? 0);

    $stmtRol = $pdo->prepare(
        "SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno' LIMIT 1"
    );
    $stmtRol->execute();
    $idRolAlumno = (int) $stmtRol->fetchColumn();

    if ($idRolAlumno <= 0 || $idRol !== $idRolAlumno) {
        return ['estado' => 'rol_no_permitido', 'matricula' => '', 'id_rol' => $idRol];
    }

    $matricula = trim((string) ($usuario['matricula'] ?? $usuario['usuario_id'] ?? ''));

    if ($matricula === '') {
        return ['estado' => 'rol_no_permitido', 'matricula' => '', 'id_rol' => $idRol];
    }

    return ['estado' => 'ok', 'matricula' => $matricula, 'id_rol' => $idRol];
}

function tokenCsrfAsistencia(): string
{
    if (empty($_SESSION['csrf_asistencia_alumno'])
        || !is_string($_SESSION['csrf_asistencia_alumno'])) {
        $_SESSION['csrf_asistencia_alumno'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_asistencia_alumno'];
}

function validarCsrfAsistencia(string $token): bool
{
    return $token !== ''
        && isset($_SESSION['csrf_asistencia_alumno'])
        && is_string($_SESSION['csrf_asistencia_alumno'])
        && hash_equals($_SESSION['csrf_asistencia_alumno'], $token);
}
