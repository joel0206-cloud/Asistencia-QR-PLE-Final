<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: CrudAlumnos.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones de escritura (Crear, Editar, Toggle Estado).
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasAlumnos.php';

const CSRF_CLAVE_ALUMNOS = 'csrf_token_alumnos';

/**
 * Genera u obtiene el token CSRF para el módulo de alumnos.
 */
function obtenerCsrfTokenAlumnos(): string
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION[CSRF_CLAVE_ALUMNOS]) || !is_string($_SESSION[CSRF_CLAVE_ALUMNOS])) {
        $_SESSION[CSRF_CLAVE_ALUMNOS] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[CSRF_CLAVE_ALUMNOS];
}

/**
 * Valida el token CSRF recibido en una petición POST.
 */
function validarCsrfAlumnos(string $tokenRecibido): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    $tokenSesion = $_SESSION[CSRF_CLAVE_ALUMNOS] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || $tokenRecibido === '') {
        return false;
    }

    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Procesa el registro de un nuevo alumno en el catálogo institucional.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{exito: bool, mensaje: string, nombre: string, errores: array}
 */
function procesarCreacionAlumno(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? $_POST['token_csrf'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'nombre'  => '',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $matricula = strtoupper(trim((string) ($_POST['matricula'] ?? '')));
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $apellidoPaterno = trim((string) ($_POST['apellido_paterno'] ?? ''));
    $apellidoMaterno = trim((string) ($_POST['apellido_materno'] ?? ''));
    $correoInstitucional = strtolower(trim((string) ($_POST['correo_institucional'] ?? '')));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $semestreActual = (int) ($_POST['semestre_actual'] ?? 0);
    $grupoAcademico = strtoupper(trim((string) ($_POST['grupo_academico'] ?? '')));
    $idCarrera = (int) ($_POST['id_carrera'] ?? 0);
    $sedeModalidad = trim((string) ($_POST['sede_modalidad'] ?? ''));
    $estado = trim((string) ($_POST['estado'] ?? 'Activo'));
    $errores = [];

    // Validaciones de Matrícula (Clave Primaria)
    if ($matricula === '') {
        $errores[] = 'La matrícula del alumno es obligatoria.';
    } elseif (mb_strlen($matricula, 'UTF-8') < 3 || mb_strlen($matricula, 'UTF-8') > 30) {
        $errores[] = 'La matrícula debe tener entre 3 y 30 caracteres.';
    } elseif (!preg_match('/^[A-Z0-9\-_]+$/i', $matricula)) {
        $errores[] = 'La matrícula solo puede contener letras, números, guiones y guiones bajos.';
    } elseif (existeMatriculaAlumno($pdo, $matricula)) {
        $errores[] = "Ya existe un alumno registrado con la matrícula '{$matricula}'.";
    }

    // Validaciones de Nombre y Apellidos
    if ($nombre === '') {
        $errores[] = 'El nombre del alumno es obligatorio.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
        $errores[] = 'El nombre no puede superar los 80 caracteres.';
    }

    if ($apellidoPaterno === '') {
        $errores[] = 'El apellido paterno es obligatorio.';
    } elseif (mb_strlen($apellidoPaterno, 'UTF-8') > 60) {
        $errores[] = 'El apellido paterno no puede superar los 60 caracteres.';
    }

    if ($apellidoMaterno === '') {
        $errores[] = 'El apellido materno es obligatorio.';
    } elseif (mb_strlen($apellidoMaterno, 'UTF-8') > 60) {
        $errores[] = 'El apellido materno no puede superar los 60 caracteres.';
    }

    // Validación de Correo Institucional
    if ($correoInstitucional === '') {
        $correoInstitucional = strtolower($matricula) . '@itsjc.edu.mx';
    } elseif (mb_strlen($correoInstitucional, 'UTF-8') > 100) {
        $errores[] = 'El correo institucional no puede superar los 100 caracteres.';
    } elseif (!filter_var($correoInstitucional, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El formato del correo institucional no es válido.';
    }

    // Validación de Teléfono (Obligatorio en base de datos: NOT NULL, varchar(15))
    if ($telefono === '') {
        $errores[] = 'El número de teléfono del alumno es obligatorio.';
    } elseif (mb_strlen($telefono, 'UTF-8') > 15) {
        $errores[] = 'El número de teléfono no puede exceder los 15 caracteres.';
    } elseif (!preg_match('/^[0-9\s\+\-\(\)]{7,15}$/', $telefono)) {
        $errores[] = 'El formato del número de teléfono no es válido.';
    }

    // Validación de Semestre (Obligatorio)
    if ($semestreActual < 1 || $semestreActual > 14) {
        $errores[] = 'El semestre actual es obligatorio y debe ser un número entero entre 1 y 14.';
    }

    // Validación de Grupo Académico de Origen (Obligatorio)
    if ($grupoAcademico === '') {
        $errores[] = 'El grupo académico de origen es obligatorio (ej. 101, 302-A).';
    } elseif (mb_strlen($grupoAcademico, 'UTF-8') > 30) {
        $errores[] = 'El grupo académico no puede superar los 30 caracteres.';
    }

    // Validación de Carrera (Llave Foránea Obligatoria)
    if ($idCarrera <= 0) {
        $errores[] = 'Debe seleccionar una carrera válida para el alumno.';
    } else {
        $stmtCar = $pdo->prepare('SELECT COUNT(*) FROM carreras WHERE id_carrera = :id');
        $stmtCar->execute([':id' => $idCarrera]);
        if ((int) $stmtCar->fetchColumn() === 0) {
            $errores[] = 'La carrera seleccionada no existe en el catálogo del sistema.';
        }
    }

    // Validación de Modalidad (Obligatoria: Escolarizado o Sabatino)
    if ($sedeModalidad === '') {
        $errores[] = 'La modalidad de cursado es obligatoria.';
    } elseif (!in_array($sedeModalidad, ['Escolarizado', 'Sabatino'], true)) {
        $errores[] = 'La modalidad seleccionada no es válida (debe ser Escolarizado o Sabatino).';
    }

    if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
        $estado = 'Activo';
    }

    $nombreCompleto = trim($nombre . ' ' . $apellidoPaterno . ' ' . $apellidoMaterno);

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'nombre'  => $nombreCompleto,
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO alumnos (
            matricula,
            nombre,
            apellido_paterno,
            apellido_materno,
            correo_institucional,
            telefono,
            semestre_actual,
            grupo_academico,
            id_carrera,
            sede_modalidad,
            estado
        ) VALUES (
            :matricula,
            :nombre,
            :apellido_paterno,
            :apellido_materno,
            :correo_institucional,
            :telefono,
            :semestre_actual,
            :grupo_academico,
            :id_carrera,
            :sede_modalidad,
            :estado
        )');

        $stmt->execute([
            ':matricula'            => $matricula,
            ':nombre'               => $nombre,
            ':apellido_paterno'     => $apellidoPaterno,
            ':apellido_materno'     => $apellidoMaterno !== '' ? $apellidoMaterno : null,
            ':correo_institucional' => $correoInstitucional,
            ':telefono'             => $telefono,
            ':semestre_actual'      => $semestreActual,
            ':grupo_academico'      => $grupoAcademico,
            ':id_carrera'           => $idCarrera,
            ':sede_modalidad'       => $sedeModalidad !== '' ? $sedeModalidad : null,
            ':estado'               => $estado,
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha creado correctamente el alumno {$nombreCompleto} ({$matricula}).",
            'nombre'  => "{$nombreCompleto} ({$matricula})",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarCreacionAlumno: ' . $e->getMessage());

        if ($e->getCode() === '23000') {
            return [
                'exito'   => false,
                'mensaje' => "La matrícula '{$matricula}' ya se encuentra registrada.",
                'nombre'  => $nombreCompleto,
                'errores' => ["La matrícula '{$matricula}' ya está en uso."],
            ];
        }

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar registrar al alumno.',
            'nombre'  => $nombreCompleto,
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la actualización de los datos de un alumno existente.
 * La matrícula (clave primaria) es inmutable para proteger el historial académico.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{exito: bool, mensaje: string, nombre: string, errores: array}
 */
function procesarEdicionAlumno(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? $_POST['token_csrf'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'nombre'  => '',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $matricula = trim((string) ($_POST['matricula'] ?? ''));
    if ($matricula === '') {
        return [
            'exito'   => false,
            'mensaje' => 'Matrícula de alumno no válida.',
            'nombre'  => '',
            'errores' => ['Matrícula obligatoria.'],
        ];
    }

    $alumnoActual = obtenerAlumnoPorMatricula($pdo, $matricula);
    if (!$alumnoActual) {
        return [
            'exito'   => false,
            'mensaje' => 'El alumno seleccionado no existe o fue dado de baja.',
            'nombre'  => '',
            'errores' => ['Alumno no encontrado.'],
        ];
    }

    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $apellidoPaterno = trim((string) ($_POST['apellido_paterno'] ?? ''));
    $apellidoMaterno = trim((string) ($_POST['apellido_materno'] ?? ''));
    $correoInstitucional = strtolower(trim((string) ($_POST['correo_institucional'] ?? '')));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $semestreActual = (int) ($_POST['semestre_actual'] ?? 0);
    $grupoAcademico = strtoupper(trim((string) ($_POST['grupo_academico'] ?? '')));
    $idCarrera = (int) ($_POST['id_carrera'] ?? 0);
    $sedeModalidad = trim((string) ($_POST['sede_modalidad'] ?? ''));
    $errores = [];

    if ($nombre === '') {
        $errores[] = 'El nombre del alumno es obligatorio.';
    } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
        $errores[] = 'El nombre no puede superar los 80 caracteres.';
    }

    if ($apellidoPaterno === '') {
        $errores[] = 'El apellido paterno es obligatorio.';
    } elseif (mb_strlen($apellidoPaterno, 'UTF-8') > 60) {
        $errores[] = 'El apellido paterno no puede superar los 60 caracteres.';
    }

    if ($apellidoMaterno === '') {
        $errores[] = 'El apellido materno es obligatorio.';
    } elseif (mb_strlen($apellidoMaterno, 'UTF-8') > 60) {
        $errores[] = 'El apellido materno no puede superar los 60 caracteres.';
    }

    // Validación de Correo Institucional
    if ($correoInstitucional === '') {
        $correoInstitucional = strtolower($matricula) . '@itsjc.edu.mx';
    } elseif (mb_strlen($correoInstitucional, 'UTF-8') > 100) {
        $errores[] = 'El correo institucional no puede superar los 100 caracteres.';
    } elseif (!filter_var($correoInstitucional, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El formato del correo institucional no es válido.';
    }

    // Validación de Teléfono (Obligatorio en base de datos: NOT NULL, varchar(15))
    if ($telefono === '') {
        $errores[] = 'El número de teléfono del alumno es obligatorio.';
    } elseif (mb_strlen($telefono, 'UTF-8') > 15) {
        $errores[] = 'El número de teléfono no puede exceder los 15 caracteres.';
    } elseif (!preg_match('/^[0-9\s\+\-\(\)]{7,15}$/', $telefono)) {
        $errores[] = 'El formato del número de teléfono no es válido.';
    }

    if ($semestreActual < 1 || $semestreActual > 14) {
        $errores[] = 'El semestre actual es obligatorio y debe ser un número entero entre 1 y 14.';
    }

    if ($grupoAcademico === '') {
        $errores[] = 'El grupo académico de origen es obligatorio.';
    } elseif (mb_strlen($grupoAcademico, 'UTF-8') > 30) {
        $errores[] = 'El grupo académico no puede superar los 30 caracteres.';
    }

    if ($idCarrera <= 0) {
        $errores[] = 'Debe seleccionar una carrera válida.';
    } else {
        $stmtCar = $pdo->prepare('SELECT COUNT(*) FROM carreras WHERE id_carrera = :id');
        $stmtCar->execute([':id' => $idCarrera]);
        if ((int) $stmtCar->fetchColumn() === 0) {
            $errores[] = 'La carrera seleccionada no existe en el catálogo del sistema.';
        }
    }

    // Validación de Modalidad (Obligatoria: Escolarizado o Sabatino)
    if ($sedeModalidad === '') {
        $errores[] = 'La modalidad de cursado es obligatoria.';
    } elseif (!in_array($sedeModalidad, ['Escolarizado', 'Sabatino'], true)) {
        $errores[] = 'La modalidad seleccionada no es válida (debe ser Escolarizado o Sabatino).';
    }

    $nombreCompleto = trim($nombre . ' ' . $apellidoPaterno . ' ' . $apellidoMaterno);

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'nombre'  => $nombreCompleto,
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('UPDATE alumnos SET
            nombre = :nombre,
            apellido_paterno = :apellido_paterno,
            apellido_materno = :apellido_materno,
            correo_institucional = :correo_institucional,
            telefono = :telefono,
            semestre_actual = :semestre_actual,
            grupo_academico = :grupo_academico,
            id_carrera = :id_carrera,
            sede_modalidad = :sede_modalidad
            WHERE matricula = :matricula');

        $stmt->execute([
            ':nombre'               => $nombre,
            ':apellido_paterno'     => $apellidoPaterno,
            ':apellido_materno'     => $apellidoMaterno !== '' ? $apellidoMaterno : null,
            ':correo_institucional' => $correoInstitucional,
            ':telefono'             => $telefono,
            ':semestre_actual'      => $semestreActual,
            ':grupo_academico'      => $grupoAcademico,
            ':id_carrera'           => $idCarrera,
            ':sede_modalidad'       => $sedeModalidad !== '' ? $sedeModalidad : null,
            ':matricula'            => $matricula,
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha actualizado correctamente el alumno {$nombreCompleto} ({$matricula}).",
            'nombre'  => "{$nombreCompleto} ({$matricula})",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarEdicionAlumno: ' . $e->getMessage());

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar actualizar los datos del alumno.',
            'nombre'  => $nombreCompleto,
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa el cambio de estado (Toggle: Activo <-> Inactivo) de un alumno.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{exito: bool, accion: string, nombre: string, mensaje: string}
 */
function procesarToggleEstadoAlumno(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? $_POST['token_csrf'] ?? '');
    if (!validarCsrfAlumnos($token)) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'Token de seguridad inválido o expirado.',
        ];
    }

    $matricula = trim((string) ($_POST['matricula'] ?? ''));
    if ($matricula === '') {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'Matrícula de alumno no válida.',
        ];
    }

    $alumno = obtenerAlumnoPorMatricula($pdo, $matricula);
    if (!$alumno) {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => '',
            'mensaje' => 'El alumno seleccionado no existe.',
        ];
    }

    $estadoActual = (string) $alumno['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';
    $accion = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';

    // Verificación de dependencias activas
    $deps = contarDependenciasAlumno($pdo, $matricula);

    try {
        $stmt = $pdo->prepare('UPDATE alumnos SET estado = :nuevo WHERE matricula = :matricula');
        $stmt->execute([
            ':nuevo'     => $nuevoEstado,
            ':matricula' => $matricula,
        ]);

        $nombreCompleto = trim($alumno['nombre'] . ' ' . $alumno['apellido_paterno'] . ' ' . ($alumno['apellido_materno'] ?? ''));
        $nombreIdentificado = "{$nombreCompleto} ({$matricula})";

        if ($nuevoEstado === 'Activo') {
            $msg = "Se ha activado correctamente el alumno {$nombreIdentificado}.";
        } else {
            $msg = "Se ha desactivado correctamente el alumno {$nombreIdentificado}.";
            if ($deps['total'] > 0) {
                $msg .= " (Se conservan {$deps['asignaciones']} asignaciones y {$deps['asistencias']} asistencias en el historial)";
            }
        }

        return [
            'exito'   => true,
            'accion'  => $accion,
            'nombre'  => $nombreIdentificado,
            'mensaje' => $msg,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarToggleEstadoAlumno: ' . $e->getMessage());

        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $alumno['nombre'],
            'mensaje' => 'Ocurrió un error en el servidor al intentar cambiar el estado del alumno.',
        ];
    }
}
