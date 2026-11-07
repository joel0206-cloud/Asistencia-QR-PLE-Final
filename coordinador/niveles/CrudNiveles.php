<?php
/**
 * ASISTENCIA QR - Módulo de Niveles
 * Archivo: CrudNiveles.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones de escritura (Alta, Edición, Toggle Estado).
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasNiveles.php';

const CSRF_CLAVE_NIVELES = 'csrf_token_niveles';

/**
 * Genera u obtiene el token CSRF para el módulo de niveles.
 */
function obtenerCsrfTokenNiveles(): string
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    if (empty($_SESSION[CSRF_CLAVE_NIVELES]) || !is_string($_SESSION[CSRF_CLAVE_NIVELES])) {
        $_SESSION[CSRF_CLAVE_NIVELES] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION[CSRF_CLAVE_NIVELES];
}

/**
 * Valida el token CSRF recibido en una petición POST.
 */
function validarCsrfNiveles(string $tokenRecibido): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    $tokenSesion = $_SESSION[CSRF_CLAVE_NIVELES] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || $tokenRecibido === '') {
        return false;
    }

    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Procesa el registro de un nuevo nivel educativo.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'mensaje' => string, 'errores' => array]
 */
function procesarAltaNivel(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfNiveles($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $codigo = strtoupper(trim((string) ($_POST['nombre_level'] ?? '')));
    $errores = [];

    // Validaciones del servidor
    if ($codigo === '') {
        $errores[] = 'El código del nivel es obligatorio.';
    } elseif (mb_strlen($codigo, 'UTF-8') > 10) {
        $errores[] = 'El código no puede superar los 10 caracteres.';
    } elseif (!preg_match('/^[A-Z0-9\-_]{1,10}$/', $codigo)) {
        $errores[] = 'El código solo puede contener letras mayúsculas, números, guiones y guiones bajos (ejemplo: A1-1, B2).';
    }

    if (empty($errores)) {
        if (existeCodigoNivel($pdo, $codigo)) {
            $errores[] = "El código de nivel '{$codigo}' ya se encuentra registrado en el sistema.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores de validación.',
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO niveles (nombre_level, estado) VALUES (:codigo, "Activo")');
        $stmt->execute([':codigo' => $codigo]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha creado correctamente el nivel {$codigo}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarAltaNivel: ' . $e->getMessage());

        $sqlState = (string) $e->getCode();
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($sqlState === '23000' || $driverCode === 1062) {
            return [
                'exito'   => false,
                'mensaje' => "El código de nivel '{$codigo}' ya existe.",
                'errores' => ["El código de nivel '{$codigo}' ya existe."],
            ];
        }

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar registrar el nivel.',
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa la edición del código de un nivel existente.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'mensaje' => string, 'errores' => array]
 */
function procesarEdicionNivel(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfNiveles($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente nuevamente.',
            'errores' => ['Token CSRF no válido.'],
        ];
    }

    $idNivel = (int) ($_POST['id_nivel'] ?? 0);
    $codigo = strtoupper(trim((string) ($_POST['nombre_level'] ?? '')));
    $errores = [];

    if ($idNivel <= 0) {
        $errores[] = 'Identificador de nivel no válido.';
    }

    $nivelExistente = $idNivel > 0 ? obtenerNivelPorId($pdo, $idNivel) : null;
    if ($nivelExistente === null) {
        $errores[] = 'El nivel que intenta editar no existe en el sistema.';
    }

    if ($codigo === '') {
        $errores[] = 'El código del nivel es obligatorio.';
    } elseif (mb_strlen($codigo, 'UTF-8') > 10) {
        $errores[] = 'El código no puede superar los 10 caracteres.';
    } elseif (!preg_match('/^[A-Z0-9\-_]{1,10}$/', $codigo)) {
        $errores[] = 'El código solo puede contener letras mayúsculas, números, guiones y guiones bajos (ejemplo: A1-1, B2).';
    }

    if (empty($errores)) {
        if (existeCodigoNivel($pdo, $codigo, $idNivel)) {
            $errores[] = "El código de nivel '{$codigo}' ya pertenece a otro registro existente.";
        }
    }

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'mensaje' => 'Se encontraron errores al editar el nivel.',
            'errores' => $errores,
        ];
    }

    // Si el nombre no cambió, informar sin error
    if ($nivelExistente['nombre_level'] === $codigo) {
        return [
            'exito'   => true,
            'mensaje' => "El código del nivel '{$codigo}' se conserva sin modificaciones.",
            'errores' => [],
        ];
    }

    try {
        $stmt = $pdo->prepare('UPDATE niveles SET nombre_level = :codigo WHERE id_nivel = :id');
        $stmt->execute([
            ':codigo' => $codigo,
            ':id'     => $idNivel,
        ]);

        return [
            'exito'   => true,
            'mensaje' => "Se ha actualizado correctamente el nivel {$codigo}.",
            'errores' => [],
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarEdicionNivel: ' . $e->getMessage());

        return [
            'exito'   => false,
            'mensaje' => 'Ocurrió un error en el servidor al intentar actualizar el nivel.',
            'errores' => ['Error interno en la base de datos.'],
        ];
    }
}

/**
 * Procesa el cambio de estado (Activo <-> Inactivo) respetando dependencias de integridad.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array ['exito' => bool, 'mensaje' => string, 'tipo' => string, 'accion' => string, 'nombre' => string]
 */
function procesarToggleEstadoNivel(PDO $pdo): array
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if (!validarCsrfNiveles($token)) {
        return [
            'exito'   => false,
            'mensaje' => 'Token de seguridad inválido o expirado. Por favor, recargue la página e intente de nuevo.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $idNivel = (int) ($_POST['id_nivel'] ?? 0);
    if ($idNivel <= 0) {
        return [
            'exito'   => false,
            'mensaje' => 'Identificador de nivel inválido.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $nivel = obtenerNivelPorId($pdo, $idNivel);
    if ($nivel === null) {
        return [
            'exito'   => false,
            'mensaje' => 'El nivel especificado no existe.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => '',
        ];
    }

    $estadoActual = $nivel['estado'];
    $nuevoEstado = ($estadoActual === 'Activo') ? 'Inactivo' : 'Activo';
    $codigoNivel = $nivel['nombre_level'];

    // REGLA DE SEGURIDAD ESTRICTA PARA DESACTIVACIÓN:
    // Si se pasa de Activo a Inactivo, comprobar si existen grupos activos asociados
    if ($nuevoEstado === 'Inactivo') {
        $gruposActivos = contarGruposAsociados($pdo, $idNivel, true);
        if ($gruposActivos > 0) {
            $cantidadTexto = ($gruposActivos === 1) ? '1 grupo activo asociado' : "{$gruposActivos} grupos activos asociados";
            $accionTexto   = ($gruposActivos === 1) ? 'desactivar el grupo asociado' : 'desactivar los grupos asociados';

            $mensaje = "No es posible desactivar el nivel '{$codigoNivel}' porque tiene {$cantidadTexto}.\n\nPara desactivar este nivel, primero debes {$accionTexto}. Esta medida evita afectar la organización académica.";

            return [
                'exito'   => false,
                'titulo'  => 'No se puede desactivar este nivel',
                'mensaje' => $mensaje,
                'tipo'    => 'danger',
                'accion'  => 'bloqueo',
                'nombre'  => $codigoNivel,
            ];
        }
    }

    try {
        $stmt = $pdo->prepare('UPDATE niveles SET estado = :nuevoEstado WHERE id_nivel = :id');
        $stmt->execute([
            ':nuevoEstado' => $nuevoEstado,
            ':id'          => $idNivel,
        ]);

        $accionTipo = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';
        $mensajeTxt = ($nuevoEstado === 'Activo')
            ? "Se ha activado correctamente el nivel {$codigoNivel}."
            : "Se ha desactivado correctamente el nivel {$codigoNivel}.";

        return [
            'exito'   => true,
            'mensaje' => $mensajeTxt,
            'tipo'    => ($accionTipo === 'activar') ? 'success' : 'danger',
            'accion'  => $accionTipo,
            'nombre'  => $codigoNivel,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error en procesarToggleEstadoNivel: ' . $e->getMessage());

        return [
            'exito'   => false,
            'mensaje' => 'Error en el servidor al intentar cambiar el estado del nivel.',
            'tipo'    => 'danger',
            'accion'  => 'error',
            'nombre'  => $codigoNivel,
        ];
    }
}
