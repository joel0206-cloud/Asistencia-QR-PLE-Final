<?php
/**
 * ASISTENCIA QR - Módulo de Carreras y Grupos Académicos
 * Archivo: CrudCarreras.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones de escritura (Alta, Edición y Cambio de Estado de Carreras y Grupos Académicos).
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasCarreras.php';

const CSRF_CLAVE_CARRERAS = 'csrf_token_carreras';

/**
 * Genera u obtiene el token CSRF para el módulo de carreras.
 */
function obtenerCsrfTokenCarreras(): string
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION[CSRF_CLAVE_CARRERAS]) || !is_string($_SESSION[CSRF_CLAVE_CARRERAS])) {
        $_SESSION[CSRF_CLAVE_CARRERAS] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[CSRF_CLAVE_CARRERAS];
}

/**
 * Valida el token CSRF recibido en una petición POST.
 */
function validarCsrfCarreras(string $tokenRecibido): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    $tokenSesion = $_SESSION[CSRF_CLAVE_CARRERAS] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || !is_string($tokenRecibido) || $tokenRecibido === '') {
        return false;
    }

    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Procesa el registro de una nueva carrera académica.
 */
function procesarAltaCarrera(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfCarreras($token)) {
        return [
            'exito'   => false,
            'nombre'  => '',
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $nombre = normalizarNombreCarrera((string) ($_POST['nombre'] ?? ''));
    $rawTerm = trim((string) ($_POST['codigo_terminacion'] ?? ''));
    $codigoTerminacion = ($rawTerm !== '') ? $rawTerm : null;
    $errores = [];

    if ($nombre === '') {
        $errores[] = 'El nombre de la carrera es obligatorio.';
    } else {
        $longitud = mb_strlen($nombre, 'UTF-8');
        if ($longitud < 3 || $longitud > 120) {
            $errores[] = 'El nombre de la carrera debe tener entre 3 y 120 caracteres.';
        }
    }

    if (empty($errores)) {
        if (existeNombreCarrera($pdo, $nombre)) {
            $errores[] = "La carrera '{$nombre}' ya se encuentra registrada en el sistema.";
        }
    }

    if ($codigoTerminacion !== null) {
        if (!preg_match('/^\d{2}$/', $codigoTerminacion)) {
            $errores[] = 'La terminación institucional debe componerse exactamente de 2 dígitos numéricos (ej. 02, 04).';
        } elseif (existeCodigoTerminacion($pdo, $codigoTerminacion)) {
            $errores[] = "La terminación institucional '{$codigoTerminacion}' ya se encuentra asignada a otra carrera.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => implode(' ', $errores),
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO carreras (nombre, codigo_terminacion, estado) VALUES (:nombre, :terminacion, "Activo")');
        $stmt->execute([
            ':nombre'      => $nombre,
            ':terminacion' => $codigoTerminacion,
        ]);

        return [
            'exito'   => true,
            'nombre'  => $nombre,
            'mensaje' => "Se ha creado correctamente la carrera {$nombre}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarAltaCarrera: ' . $e->getMessage());

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '23000' || $driverCode === 1062) {
            return [
                'exito'   => false,
                'nombre'  => $nombre,
                'mensaje' => "El nombre o la terminación institucional ya existen en el catálogo.",
                'errores' => ["El nombre o la terminación institucional ya existen en el catálogo."],
            ];
        }

        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => 'Ocurrió un error en el servidor al intentar registrar la carrera.',
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la edición del nombre y terminación de una carrera existente.
 */
function procesarEdicionCarrera(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfCarreras($token)) {
        return [
            'exito'   => false,
            'nombre'  => '',
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $idCarrera = (int) ($_POST['id_carrera'] ?? 0);
    $nombre = normalizarNombreCarrera((string) ($_POST['nombre'] ?? ''));
    $rawTerm = trim((string) ($_POST['codigo_terminacion'] ?? ''));
    $codigoTerminacion = ($rawTerm !== '') ? $rawTerm : null;
    $errores = [];

    if ($idCarrera <= 0) {
        $errores[] = 'Identificador de carrera no válido.';
    }

    $carreraExistente = $idCarrera > 0 ? obtenerCarreraPorId($pdo, $idCarrera) : null;
    if ($carreraExistente === null) {
        $errores[] = 'La carrera que intenta editar no existe en el sistema.';
    }

    if ($nombre === '') {
        $errores[] = 'El nombre de la carrera es obligatorio.';
    } else {
        $longitud = mb_strlen($nombre, 'UTF-8');
        if ($longitud < 3 || $longitud > 120) {
            $errores[] = 'El nombre de la carrera debe tener entre 3 y 120 caracteres.';
        }
    }

    if (empty($errores)) {
        if (existeNombreCarrera($pdo, $nombre, $idCarrera)) {
            $errores[] = "El nombre '{$nombre}' ya pertenece a otra carrera registrada.";
        }
    }

    // Validación de terminación institucional
    if ($codigoTerminacion !== null) {
        if (!preg_match('/^\d{2}$/', $codigoTerminacion)) {
            $errores[] = 'La terminación institucional debe componerse exactamente de 2 dígitos numéricos (ej. 02, 04).';
        } elseif (existeCodigoTerminacion($pdo, $codigoTerminacion, $idCarrera)) {
            $errores[] = "La terminación '{$codigoTerminacion}' ya pertenece a otra carrera.";
        }
    }

    // Regla de Integridad de Terminación: Si la carrera ya tiene grupos académicos, no permitir alterar la terminación
    if ($carreraExistente !== null) {
        $terminacionOriginal = $carreraExistente['codigo_terminacion'] ?? null;
        if ($codigoTerminacion !== $terminacionOriginal) {
            if (carreraTieneGruposAcademicos($pdo, $idCarrera)) {
                $errores[] = "No se puede cambiar la terminación institucional (original: '{$terminacionOriginal}') porque la carrera ya tiene grupos académicos registrados. Modificarla invalidaría los códigos de los grupos existentes.";
            }
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => implode(' ', $errores),
            'errores' => $errores,
        ];
    }

    // Si los datos son idénticos, evitar consulta innecesaria
    if ((string) $carreraExistente['nombre'] === $nombre && ($carreraExistente['codigo_terminacion'] ?? null) === $codigoTerminacion) {
        return [
            'exito'   => true,
            'nombre'  => $nombre,
            'mensaje' => "Se ha actualizado correctamente la carrera {$nombre}.",
            'errores' => [],
        ];
    }

    try {
        $stmt = $pdo->prepare('UPDATE carreras SET nombre = :nombre, codigo_terminacion = :terminacion WHERE id_carrera = :id');
        $stmt->execute([
            ':nombre'      => $nombre,
            ':terminacion' => $codigoTerminacion,
            ':id'          => $idCarrera,
        ]);

        return [
            'exito'   => true,
            'nombre'  => $nombre,
            'mensaje' => "Se ha actualizado correctamente la carrera {$nombre}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarEdicionCarrera: ' . $e->getMessage());

        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        if ($sqlState === '23000' || $driverCode === 1062) {
            return [
                'exito'   => false,
                'nombre'  => $nombre,
                'mensaje' => "El nombre o la terminación institucional ya están en uso por otra carrera.",
                'errores' => ["El nombre o la terminación institucional ya están en uso por otra carrera."],
            ];
        }

        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => 'Ocurrió un error en el servidor al intentar actualizar la carrera.',
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa el cambio de estado (Activo <-> Inactivo) de una carrera existente.
 */
function procesarToggleEstadoCarrera(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfCarreras($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente de nuevo.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $idCarrera = (int) ($_POST['id_carrera'] ?? 0);
    if ($idCarrera <= 0) {
        return [
            'exito'   => false,
            'mensaje' => 'Identificador de carrera inválido.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $carrera = obtenerCarreraPorId($pdo, $idCarrera);
    if ($carrera === null) {
        return [
            'exito'   => false,
            'mensaje' => 'La carrera especificada no existe en el catálogo.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $estadoActual = (string) $carrera['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';
    $nombreCarrera = (string) $carrera['nombre'];

    try {
        $stmt = $pdo->prepare('UPDATE carreras SET estado = :nuevoEstado WHERE id_carrera = :id');
        $stmt->execute([
            ':nuevoEstado' => $nuevoEstado,
            ':id'          => $idCarrera,
        ]);

        $accionTipo = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';
        $mensajeTxt = ($nuevoEstado === 'Activo')
            ? "Se ha activado correctamente la carrera {$nombreCarrera}."
            : "Se ha desactivado correctamente la carrera {$nombreCarrera}.";

        return [
            'exito'   => true,
            'mensaje' => $mensajeTxt,
            'tipo'    => ($accionTipo === 'activar') ? 'success' : 'danger',
            'accion'  => $accionTipo,
            'nombre'  => $nombreCarrera,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarToggleEstadoCarrera: ' . $e->getMessage());

        return [
            'exito'   => false,
            'mensaje' => 'Error en el servidor al intentar cambiar el estado de la carrera.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => $nombreCarrera,
        ];
    }
}

// =============================================================================
// CRUD PARA GRUPOS ACADÉMICOS
// =============================================================================

/**
 * Procesa la creación de un nuevo grupo académico institucional.
 */
function procesarAltaGrupoAcademico(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfCarreras($token)) {
        return [
            'exito'   => false,
            'codigo'  => '',
            'mensaje' => 'Token de seguridad inválido o expirado.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $idCarrera = (int) ($_POST['id_carrera'] ?? 0);
    $semestre = (int) ($_POST['semestre'] ?? 0);
    $sede = strtoupper(trim((string) ($_POST['sede'] ?? '')));
    $nombreDescriptivo = trim((string) ($_POST['nombre_descriptivo'] ?? ''));
    $errores = [];

    if ($idCarrera <= 0) {
        $errores[] = 'Debe seleccionar una carrera válida.';
    }

    $carrera = $idCarrera > 0 ? obtenerCarreraPorId($pdo, $idCarrera) : null;
    if ($carrera === null) {
        $errores[] = 'La carrera seleccionada no existe en el sistema.';
    } elseif (empty($carrera['codigo_terminacion'])) {
        $errores[] = "La carrera '{$carrera['nombre']}' no cuenta con una terminación institucional configurada. Debe asignarle su terminación (ej. 02, 04) antes de poder crear grupos académicos.";
    }

    if ($semestre < 1 || $semestre > 9) {
        $errores[] = 'El semestre debe encontrarse en el rango de 1 a 9.';
    }

    if (!in_array($sede, ['A', 'C', 'E'], true)) {
        $errores[] = 'La sede seleccionada no es válida (debe ser A=Escolarizado, C=Sayula o E=Matías).';
    }

    if (empty($errores)) {
        $codigoTerm = (string) $carrera['codigo_terminacion'];
        $codigoCanonico = sprintf('%d%s-%s', $semestre, $codigoTerm, $sede);

        if (existeCodigoGrupoAcademico($pdo, $codigoCanonico)) {
            $errores[] = "El código de grupo institucional '{$codigoCanonico}' ya se encuentra registrado.";
        }

        if (existeGrupoPorCarreraSemestreSede($pdo, $idCarrera, $semestre, $sede)) {
            $errores[] = "Ya existe un grupo para esta carrera, semestre {$semestre} y sede {$sede}.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'codigo'  => '',
            'mensaje' => implode(' ', $errores),
            'errores' => $errores,
        ];
    }

    try {
        if ($nombreDescriptivo === '') {
            $nombreDescriptivo = sprintf('%s %s', $codigoCanonico, $carrera['nombre']);
        }

        $stmt = $pdo->prepare('INSERT INTO grupos_academicos (id_carrera, semestre, sede, codigo, nombre_descriptivo, estado)
                               VALUES (:carrera, :semestre, :sede, :codigo, :nombre, "Activo")');
        $stmt->execute([
            ':carrera'  => $idCarrera,
            ':semestre' => $semestre,
            ':sede'     => $sede,
            ':codigo'   => $codigoCanonico,
            ':nombre'   => $nombreDescriptivo,
        ]);

        return [
            'exito'   => true,
            'codigo'  => $codigoCanonico,
            'mensaje' => "Se ha creado correctamente el grupo académico institucional {$codigoCanonico}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarAltaGrupoAcademico: ' . $e->getMessage());
        return [
            'exito'   => false,
            'codigo'  => '',
            'mensaje' => 'Error en el servidor al intentar crear el grupo académico: ' . $e->getMessage(),
            'errores' => ['Error en base de datos al insertar el grupo.'],
        ];
    }
}

/**
 * Procesa el cambio de estado (Activo <-> Inactivo) de un grupo académico.
 */
function procesarToggleEstadoGrupoAcademico(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfCarreras($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'codigo'  => '',
        ];
    }

    $idGrupo = (int) ($_POST['id_grupo_academico'] ?? 0);
    if ($idGrupo <= 0) {
        return [
            'exito'   => false,
            'mensaje' => 'Identificador de grupo inválido.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'codigo'  => '',
        ];
    }

    $grupo = obtenerGrupoAcademicoPorId($pdo, $idGrupo);
    if ($grupo === null) {
        return [
            'exito'   => false,
            'mensaje' => 'El grupo académico no existe en el catálogo.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'codigo'  => '',
        ];
    }

    $estadoActual = (string) $grupo['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';
    $codigoGrupo = (string) $grupo['codigo'];

    try {
        $stmt = $pdo->prepare('UPDATE grupos_academicos SET estado = :nuevoEstado WHERE id_grupo_academico = :id');
        $stmt->execute([
            ':nuevoEstado' => $nuevoEstado,
            ':id'          => $idGrupo,
        ]);

        $accionTipo = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';
        $mensajeTxt = ($nuevoEstado === 'Activo')
            ? "Se ha activado correctamente el grupo académico {$codigoGrupo}."
            : "Se ha desactivado correctamente el grupo académico {$codigoGrupo}.";

        return [
            'exito'   => true,
            'mensaje' => $mensajeTxt,
            'tipo'    => ($accionTipo === 'activar') ? 'success' : 'danger',
            'accion'  => $accionTipo,
            'codigo'  => $codigoGrupo,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarToggleEstadoGrupoAcademico: ' . $e->getMessage());
        return [
            'exito'   => false,
            'mensaje' => 'Error en el servidor al intentar cambiar el estado del grupo.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'codigo'  => $codigoGrupo,
        ];
    }
}
