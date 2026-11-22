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
    } elseif (!filter_var($correoInstitucional, FILTER_VALIDATE_EMAIL) || !str_ends_with($correoInstitucional, '@itsjc.edu.mx')) {
        $errores[] = 'El correo institucional debe ser válido y terminar en @itsjc.edu.mx.';
    }

    // Validación de Teléfono (Exactamente 10 dígitos, formato 972 109 2922, sin código de país 52)
    $digitosTel = preg_replace('/\D+/', '', $telefono);
    if ($telefono === '') {
        $errores[] = 'El número de teléfono del alumno es obligatorio.';
    } elseif (str_starts_with(trim($telefono), '+') || !preg_match('/^[0-9\s\-()]+$/', $telefono)) {
        $errores[] = 'El teléfono solo debe contener dígitos y espacios (sin prefijo +52).';
    } elseif (strlen($digitosTel) !== 10) {
        $errores[] = 'El número de teléfono debe contener exactamente 10 dígitos (ej. 972 109 2922).';
    } else {
        $telefono = substr($digitosTel, 0, 3) . ' ' . substr($digitosTel, 3, 3) . ' ' . substr($digitosTel, 6, 4);
    }

    // Validación de Semestre (Obligatorio: entero entre 1 y 9)
    $semestreRaw = trim((string) ($_POST['semestre_actual'] ?? ''));
    if ($semestreRaw === '' || !preg_match('/^\d+$/', $semestreRaw) || $semestreActual < 1 || $semestreActual > 9) {
        $errores[] = 'El semestre actual es obligatorio y debe ser un número entero entre 1 y 9.';
    }

    // Validación de Grupo Académico de Origen (Obligatorio)
    if ($grupoAcademico === '') {
        $errores[] = 'El grupo académico de origen es obligatorio (ej. 101, 302-A).';
    } elseif (mb_strlen($grupoAcademico, 'UTF-8') > 30) {
        $errores[] = 'El grupo académico no puede superar los 30 caracteres.';
    }

    // Validación de Carrera (Llave Foránea Obligatoria y en estado Activo para nuevas altas)
    if ($idCarrera <= 0) {
        $errores[] = 'Debe seleccionar una carrera válida para el alumno.';
    } else {
        $stmtCar = $pdo->prepare('SELECT estado FROM carreras WHERE id_carrera = :id LIMIT 1');
        $stmtCar->execute([':id' => $idCarrera]);
        $estadoCar = $stmtCar->fetchColumn();
        if ($estadoCar === false) {
            $errores[] = 'La carrera seleccionada no existe en el catálogo del sistema.';
        } elseif ($estadoCar !== 'Activo') {
            $errores[] = 'No es posible asignar una carrera inactiva a un nuevo alumno.';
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
            estado,
            contrasena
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
            :estado,
            :contrasena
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
            ':contrasena'           => '0',
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha creado correctamente el alumno {$nombreCompleto} ({$matricula}).",
            'nombre'  => "{$nombreCompleto} ({$matricula})",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarCreacionAlumno: ' . $e->getMessage());

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '23000' || $driverCode === 1062) {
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
    } elseif (!filter_var($correoInstitucional, FILTER_VALIDATE_EMAIL) || !str_ends_with($correoInstitucional, '@itsjc.edu.mx')) {
        $errores[] = 'El correo institucional debe ser válido y terminar en @itsjc.edu.mx.';
    }

    // Validación de Teléfono (Exactamente 10 dígitos, formato 972 109 2922, sin código de país 52)
    $digitosTel = preg_replace('/\D+/', '', $telefono);
    if ($telefono === '') {
        $errores[] = 'El número de teléfono del alumno es obligatorio.';
    } elseif (str_starts_with(trim($telefono), '+') || !preg_match('/^[0-9\s\-()]+$/', $telefono)) {
        $errores[] = 'El teléfono solo debe contener dígitos y espacios (sin prefijo +52).';
    } elseif (strlen($digitosTel) !== 10) {
        $errores[] = 'El número de teléfono debe contener exactamente 10 dígitos (ej. 972 109 2922).';
    } else {
        $telefono = substr($digitosTel, 0, 3) . ' ' . substr($digitosTel, 3, 3) . ' ' . substr($digitosTel, 6, 4);
    }

    $semestreRaw = trim((string) ($_POST['semestre_actual'] ?? ''));
    if ($semestreRaw === '' || !preg_match('/^\d+$/', $semestreRaw) || $semestreActual < 1 || $semestreActual > 9) {
        $errores[] = 'El semestre actual es obligatorio y debe ser un número entero entre 1 y 9.';
    }

    if ($grupoAcademico === '') {
        $errores[] = 'El grupo académico de origen es obligatorio.';
    } elseif (mb_strlen($grupoAcademico, 'UTF-8') > 30) {
        $errores[] = 'El grupo académico no puede superar los 30 caracteres.';
    }

    if ($idCarrera <= 0) {
        $errores[] = 'Debe seleccionar una carrera válida.';
    } else {
        $stmtCar = $pdo->prepare('SELECT estado FROM carreras WHERE id_carrera = :id LIMIT 1');
        $stmtCar->execute([':id' => $idCarrera]);
        $estadoCar = $stmtCar->fetchColumn();
        if ($estadoCar === false) {
            $errores[] = 'La carrera seleccionada no existe en el catálogo del sistema.';
        } elseif ($estadoCar !== 'Activo' && (int) ($alumnoActual['id_carrera'] ?? 0) !== $idCarrera) {
            $errores[] = 'No es posible cambiar la carrera del alumno a una carrera inactiva.';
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

    // Verificar si el alumno ya tiene cuenta en usuarios para sincronizar
    $tieneCuenta = false;
    try {
        $stmtCheckUsuario = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :matricula');
        $stmtCheckUsuario->execute([':matricula' => $matricula]);
        $tieneCuenta = ((int)$stmtCheckUsuario->fetchColumn() > 0);

        if ($tieneCuenta) {
            $stmtColision = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE correo_institucional = :correo AND numero_identificador != :matricula');
            $stmtColision->execute([':correo' => $correoInstitucional, ':matricula' => $matricula]);
            if ((int)$stmtColision->fetchColumn() > 0) {
                return [
                    'exito'   => false,
                    'mensaje' => "El correo institucional '{$correoInstitucional}' ya está en uso por otra cuenta en el sistema.",
                    'nombre'  => $nombreCompleto,
                    'errores' => ['El correo institucional pertenece a otra cuenta de usuario.'],
                ];
            }
        }
    } catch (PDOException $e) {
        error_log('[BD Error] Error al verificar cuenta de usuario del alumno: ' . $e->getMessage());
    }

    try {
        $pdo->beginTransaction();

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

        if ($tieneCuenta) {
            $stmtUpdUser = $pdo->prepare('UPDATE usuarios SET
                nombre = :nombre,
                apellido_paterno = :apellido_paterno,
                apellido_materno = :apellido_materno,
                telefono = :telefono,
                correo_institucional = :correo_institucional
                WHERE numero_identificador = :matricula');
            $stmtUpdUser->execute([
                ':nombre'               => $nombre,
                ':apellido_paterno'     => $apellidoPaterno,
                ':apellido_materno'     => $apellidoMaterno !== '' ? $apellidoMaterno : null,
                ':telefono'             => $telefono,
                ':correo_institucional' => $correoInstitucional,
                ':matricula'            => $matricula,
            ]);
        }

        $pdo->commit();

        return [
            'exito'   => true,
            'mensaje' => "Se ha actualizado correctamente el alumno {$nombreCompleto} ({$matricula}).",
            'nombre'  => "{$nombreCompleto} ({$matricula})",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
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
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('UPDATE alumnos SET estado = :nuevo WHERE matricula = :matricula');
        $stmt->execute([
            ':nuevo'     => $nuevoEstado,
            ':matricula' => $matricula,
        ]);

        // Sincronizar estado en usuarios si el alumno tiene cuenta
        $stmtUpdUser = $pdo->prepare('UPDATE usuarios SET estado = :nuevo WHERE numero_identificador = :matricula');
        $stmtUpdUser->execute([
            ':nuevo'     => $nuevoEstado,
            ':matricula' => $matricula,
        ]);

        $pdo->commit();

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
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarToggleEstadoAlumno: ' . $e->getMessage());

        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $alumno['nombre'],
            'mensaje' => 'Ocurrió un error en el servidor al intentar cambiar el estado del alumno.',
        ];
    }
}

/**
 * Procesa la baja de un alumno inactivo desvinculándolo de su grupo actual de inglés.
 * Conserva todo su historial de asistencias acumuladas y su registro en la base de datos.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{exito: bool, accion: string, nombre: string, mensaje: string}
 */
function procesarBajaAlumnoCatalogo(PDO $pdo): array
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

    // Solo se permite dar de baja a alumnos inactivos
    if ($alumno['estado'] !== 'Inactivo') {
        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $alumno['nombre'],
            'mensaje' => 'Solo es posible procesar la baja de alumnos que se encuentren en estado Inactivo.',
        ];
    }

    try {
        $pdo->beginTransaction();

        // 1. Obtener asignaciones activas en grupos
        $stmtAsig = $pdo->prepare('SELECT aa.id_asignacion_alumno, g.nombre_grupo
                                     FROM asignaciones_alumno aa
                               INNER JOIN grupos g ON g.id_grupo = aa.id_grupo
                                    WHERE aa.matricula = :mat AND aa.fecha_fin IS NULL');
        $stmtAsig->execute([':mat' => $matricula]);
        $asignacionesActivas = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);

        // 2. Si tiene asignaciones activas, registrarlas como finalizadas hoy
        if (!empty($asignacionesActivas)) {
            $stmtBaja = $pdo->prepare('UPDATE asignaciones_alumno SET fecha_fin = CURDATE() WHERE matricula = :mat AND fecha_fin IS NULL');
            $stmtBaja->execute([':mat' => $matricula]);
        }

        // 3. Confirmar que el estado permanezca inactivo en alumnos y usuarios
        $stmtUpd = $pdo->prepare('UPDATE alumnos SET estado = "Inactivo" WHERE matricula = :mat');
        $stmtUpd->execute([':mat' => $matricula]);

        $stmtUsr = $pdo->prepare('UPDATE usuarios SET estado = "Inactivo" WHERE numero_identificador = :mat');
        $stmtUsr->execute([':mat' => $matricula]);

        $pdo->commit();

        $nombreCompleto = trim($alumno['nombre'] . ' ' . $alumno['apellido_paterno'] . ' ' . ($alumno['apellido_materno'] ?? ''));
        $nombreIdentificado = "{$nombreCompleto} ({$matricula})";

        $cantDesvinculadas = count($asignacionesActivas);
        $detalleMsg = $cantDesvinculadas > 0
            ? " Se ha desvinculado de {$cantDesvinculadas} grupo(s). Tendrá que volver a ser reinscrito en Asignaciones para cursar inglés."
            : " No contaba con grupos activos asignados.";

        return [
            'exito'   => true,
            'accion'  => 'baja',
            'nombre'  => $nombreIdentificado,
            'mensaje' => "Se ha dado de baja correctamente al alumno {$nombreIdentificado}.{$detalleMsg}",
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarBajaAlumnoCatalogo: ' . $e->getMessage());

        return [
            'exito'   => false,
            'accion'  => 'error',
            'nombre'  => (string) $alumno['nombre'],
            'mensaje' => 'Ocurrió un error en el servidor al intentar procesar la baja del alumno.',
        ];
    }
}
