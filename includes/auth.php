<?php
/**
 * Módulo Central de Autenticación y Control de Roles - ASISTENCIA QR
 * Compatible con PHP 8.2+
 */

declare(strict_types=1);

/**
 * Inicia la sesión si no ha sido inicializada previamente.
 */
function iniciarSesionSegura(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Resuelve la URL o ruta relativa al archivo index.php (login)
 * calculando la distancia de directorios entre el script en ejecución y la raíz.
 * No depende de nombres estáticos de carpetas ni de nombres de Virtual Hosts.
 */
function obtenerRutaLogin(): string {
    // Si se invoca desde CLI (por ejemplo en tests sintácticos)
    if (php_sapi_name() === 'cli' || empty($_SERVER['SCRIPT_FILENAME'])) {
        return 'index.php';
    }

    $raizProyecto = realpath(dirname(__DIR__));
    $scriptActual = realpath($_SERVER['SCRIPT_FILENAME']);

    if ($raizProyecto !== false && $scriptActual !== false) {
        $dirScript = dirname($scriptActual);

        // Si el script actual está exactamente en la raíz
        if ($dirScript === $raizProyecto) {
            return 'index.php';
        }

        // Si el script está dentro de un subdirectorio del proyecto
        if (str_starts_with($dirScript, $raizProyecto)) {
            $subRuta = substr($dirScript, strlen($raizProyecto));
            $subRuta = trim(str_replace('\\', '/', $subRuta), '/');
            $niveles = empty($subRuta) ? 0 : count(explode('/', $subRuta));
            return str_repeat('../', $niveles) . 'index.php';
        }
    }

    // Fallback relativo seguro
    return '../index.php';
}

/**
 * Redirige al login de la raíz y termina la ejecución inmediatamente.
 */
function redirigirLogin(): void {
    header('Location: ' . obtenerRutaLogin());
    exit;
}

/**
 * Comprueba si existe una sesión autenticada con un identificador válido.
 * Utiliza 'numero_docente' como identificador real principal del usuario.
 */
function estaAutenticado(): bool {
    iniciarSesionSegura();

    $identificador = $_SESSION['numero_docente'] ?? $_SESSION['usuario_id'] ?? null;
    return !empty($identificador) && is_string($identificador);
}

/**
 * Obtiene el rol del usuario en sesión o null si no existe.
 */
function obtenerRolSesion(): ?int {
    iniciarSesionSegura();

    if (!isset($_SESSION['id_rol']) || !is_numeric($_SESSION['id_rol'])) {
        return null;
    }

    return (int)$_SESSION['id_rol'];
}

/**
 * Obtiene los datos del usuario activo desde la sesión de forma estructurada.
 *
 * @return array{
 *     numero_docente: string,
 *     id_rol: int,
 *     nombre: string,
 *     apellido_paterno: string,
 *     apellido_materno: string,
 *     nombre_completo: string,
 *     correo: string,
 *     iniciales: string
 * }|null
 */
function obtenerUsuarioSesion(): ?array {
    if (!estaAutenticado()) {
        return null;
    }

    $numeroDocente   = (string)($_SESSION['numero_docente'] ?? $_SESSION['usuario_id'] ?? '');
    $idRol           = (int)($_SESSION['id_rol'] ?? 0);
    $nombre          = (string)($_SESSION['nombre'] ?? '');
    $apellidoPaterno = (string)($_SESSION['apellido_paterno'] ?? '');
    $apellidoMaterno = (string)($_SESSION['apellido_materno'] ?? '');
    $correo          = (string)($_SESSION['correo'] ?? '');

    $nombreCompleto = trim($nombre . ' ' . $apellidoPaterno);
    if ($nombreCompleto === '') {
        $nombreCompleto = ($idRol === 1) ? 'Coordinador General' : 'Docente';
    }

    $inicialNombre   = $nombre !== '' ? mb_substr($nombre, 0, 1, 'UTF-8') : '';
    $inicialApellido = $apellidoPaterno !== '' ? mb_substr($apellidoPaterno, 0, 1, 'UTF-8') : '';
    $iniciales       = mb_strtoupper($inicialNombre . $inicialApellido, 'UTF-8');

    if ($iniciales === '') {
        $iniciales = ($idRol === 1) ? 'CO' : 'DC';
    }

    return [
        'numero_docente'   => $numeroDocente,
        'id_rol'           => $idRol,
        'nombre'           => $nombre,
        'apellido_paterno' => $apellidoPaterno,
        'apellido_materno' => $apellidoMaterno,
        'nombre_completo'  => $nombreCompleto,
        'correo'           => $correo,
        'iniciales'        => $iniciales,
    ];
}

/**
 * Exige que la sesión esté autenticada y corresponda exactamente al rol especificado.
 * Si la comprobación falla, redirige al login y finaliza la ejecución.
 *
 * @param int $rolEsperado Rol requerido (1 = Coordinador, 2 = Docente)
 * @return array Datos estructurados del usuario autenticado
 */
function requerirRol(int $rolEsperado): array {
    iniciarSesionSegura();

    if (!estaAutenticado()) {
        redirigirLogin();
    }

    $rolActual = obtenerRolSesion();
    if ($rolActual === null || $rolActual !== $rolEsperado) {
        redirigirLogin();
    }

    $usuario = obtenerUsuarioSesion();
    if ($usuario === null) {
        redirigirLogin();
    }

    return $usuario;
}
