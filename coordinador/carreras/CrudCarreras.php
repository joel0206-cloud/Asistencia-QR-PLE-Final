<?php
/**
 * ASISTENCIA QR - Módulo de Carreras
 * Archivo: CrudCarreras.php
 * Responsabilidad: Capa lógica de validación, seguridad CSRF y operaciones de escritura (Alta, Edición y Cambio de Estado).
 * Regla fundamental: Prohibida la eliminación de carreras y garantizada la cero duplicación al cambiar de estado.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasCarreras.php';

const CSRF_CLAVE_CARRERAS = 'csrf_token_carreras';

/**
 * Genera u obtiene el token CSRF para el módulo de carreras.
 *
 * @return string Token CSRF activo en la sesión.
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
 *
 * @param string $tokenRecibido Token enviado desde el formulario.
 * @return bool True si coincide con el token de sesión.
 */
function validarCsrfCarreras(string $tokenRecibido): bool
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        session_start();
    }

    $tokenSesion = $_SESSION[CSRF_CLAVE_CARRERAS] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || $tokenRecibido === '') {
        return false;
    }

    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Procesa el registro de una nueva carrera académica.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array{exito: bool, nombre: string, mensaje: string, errores: array<int, string>}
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

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => implode(' ', $errores),
            'errores' => $errores,
        ];
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO carreras (nombre, estado) VALUES (:nombre, "Activo")');
        $stmt->execute([':nombre' => $nombre]);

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
                'mensaje' => "La carrera '{$nombre}' ya existe en el catálogo.",
                'errores' => ["La carrera '{$nombre}' ya existe en el catálogo."],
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
 * Procesa la edición del nombre de una carrera existente.
 * Actualiza únicamente el registro correspondiente a su id_carrera sin afectar relaciones.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array{exito: bool, nombre: string, mensaje: string, errores: array<int, string>}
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

    if (!empty($errores)) {
        return [
            'exito'   => false,
            'nombre'  => $nombre,
            'mensaje' => implode(' ', $errores),
            'errores' => $errores,
        ];
    }

    // Si el nombre es exactamente el mismo, retornar éxito sin consulta innecesaria
    if ((string) $carreraExistente['nombre'] === $nombre) {
        return [
            'exito'   => true,
            'nombre'  => $nombre,
            'mensaje' => "Se ha actualizado correctamente la carrera {$nombre}.",
            'errores' => [],
        ];
    }

    try {
        $stmt = $pdo->prepare('UPDATE carreras SET nombre = :nombre WHERE id_carrera = :id');
        $stmt->execute([
            ':nombre' => $nombre,
            ':id'     => $idCarrera,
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
                'mensaje' => "El nombre '{$nombre}' ya está en uso por otra carrera.",
                'errores' => ["El nombre '{$nombre}' ya está en uso por otra carrera."],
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
 * Actualiza exclusivamente la columna `estado` del mismo `id_carrera` sin duplicar filas
 * y conservando intactos todos los alumnos asociados y su historial.
 *
 * @param PDO $pdo Instancia PDO.
 * @return array{exito: bool, mensaje: string, tipo: string, accion: string, nombre: string}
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
        // Actualización directa en el mismo registro por su clave primaria id_carrera (cero duplicación)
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

