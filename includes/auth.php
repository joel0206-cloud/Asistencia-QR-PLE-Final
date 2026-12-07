<?php
/**
 * Módulo Central de Autenticación y Control de Roles - ASISTENCIA QR
 * Compatible con PHP 8.2+
 */

declare(strict_types=1);

date_default_timezone_set('America/Mexico_City');

/**
 * Inicia la sesión si no ha sido inicializada previamente.
 */
function iniciarSesionSegura(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        session_start();
    }
}

/**
 * Resuelve la URL o ruta relativa al archivo login.php
 * calculando la distancia de directorios entre el script en ejecución y la raíz.
 * No depende de nombres estáticos de carpetas ni de nombres de Virtual Hosts.
 */
function obtenerRutaLogin(): string {
    // Si se invoca desde CLI (por ejemplo en tests sintácticos)
    if (php_sapi_name() === 'cli' || empty($_SERVER['SCRIPT_FILENAME'])) {
        return 'login.php';
    }

    $raizProyecto = realpath(dirname(__DIR__));
    $scriptActual = realpath($_SERVER['SCRIPT_FILENAME']);

    if ($raizProyecto !== false && $scriptActual !== false) {
        $dirScript = dirname($scriptActual);

        // Si el script actual está exactamente en la raíz
        if ($dirScript === $raizProyecto) {
            return 'login.php';
        }

        // Si el script está dentro de un subdirectorio del proyecto
        if (str_starts_with($dirScript, $raizProyecto)) {
            $subRuta = substr($dirScript, strlen($raizProyecto));
            $subRuta = trim(str_replace('\\', '/', $subRuta), '/');
            $niveles = empty($subRuta) ? 0 : count(explode('/', $subRuta));
            return str_repeat('../', $niveles) . 'login.php';
        }
    }

    // Fallback relativo seguro
    return '../login.php';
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
 * Soporta usuario_id (identificador general), numero_docente o matricula.
 */
function estaAutenticado(): bool {
    iniciarSesionSegura();

    $identificador = $_SESSION['usuario_id'] ?? $_SESSION['numero_docente'] ?? $_SESSION['matricula'] ?? null;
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
 *     usuario_id: string,
 *     numero_identificador: string,
 *     numero_docente: string,
 *     matricula: string,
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

    $usuarioId       = (string)($_SESSION['usuario_id'] ?? $_SESSION['numero_docente'] ?? $_SESSION['matricula'] ?? '');
    $idRol           = (int)($_SESSION['id_rol'] ?? 0);
    $nombre          = (string)($_SESSION['nombre'] ?? '');
    $apellidoPaterno = (string)($_SESSION['apellido_paterno'] ?? '');
    $apellidoMaterno = (string)($_SESSION['apellido_materno'] ?? '');
    $correo          = (string)($_SESSION['correo'] ?? '');
    $matricula       = ($idRol === 3) ? $usuarioId : (string)($_SESSION['matricula'] ?? '');
    $numeroDocente   = ($idRol !== 3) ? ((string)($_SESSION['numero_docente'] ?? $usuarioId)) : '';

    $nombreCompleto = trim(preg_replace('/\s+/', ' ', $nombre . ' ' . $apellidoPaterno . ' ' . $apellidoMaterno));
    if ($nombreCompleto === '') {
        if ($idRol === 1) {
            $nombreCompleto = 'Coordinador General';
        } elseif ($idRol === 2) {
            $nombreCompleto = 'Docente';
        } elseif ($idRol === 3) {
            $nombreCompleto = 'Estudiante';
        } else {
            $nombreCompleto = 'Usuario';
        }
    }

    $inicialNombre   = $nombre !== '' ? mb_substr($nombre, 0, 1, 'UTF-8') : '';
    $inicialApellido = $apellidoPaterno !== '' ? mb_substr($apellidoPaterno, 0, 1, 'UTF-8') : '';
    $iniciales       = mb_strtoupper($inicialNombre . $inicialApellido, 'UTF-8');

    if ($iniciales === '') {
        if ($idRol === 1) {
            $iniciales = 'CO';
        } elseif ($idRol === 2) {
            $iniciales = 'DC';
        } elseif ($idRol === 3) {
            $iniciales = 'AL';
        } else {
            $iniciales = 'US';
        }
    }

    return [
        'usuario_id'           => $usuarioId,
        'numero_identificador' => $usuarioId,
        'numero_docente'       => $numeroDocente,
        'matricula'            => $matricula,
        'id_rol'               => $idRol,
        'nombre'               => $nombre,
        'apellido_paterno'     => $apellidoPaterno,
        'apellido_materno'     => $apellidoMaterno,
        'nombre_completo'      => $nombreCompleto,
        'correo'               => $correo,
        'iniciales'            => $iniciales,
    ];
}

/**
 * Sincroniza la identidad visible de la cuenta autenticada con usuarios.
 * Mantiene el identificador y rol de la sesión; solo actualiza datos de presentación.
 * Optimizado con ventana de caché de 60 segundos para evitar consultas SQL repetitivas en cada clic de navegación.
 */
function sincronizarIdentidadUsuarioSesion(PDO $pdo, array $usuario, bool $forzar = false): array {
    $identificador = (string) ($usuario['usuario_id'] ?? '');
    $rol = (int) ($usuario['id_rol'] ?? 0);
    if ($identificador === '' || !in_array($rol, [1, 2], true)) {
        return $usuario;
    }

    $ahora = time();
    $ultimoChequeo = (int) ($_SESSION['identidad_verificada_ts'] ?? 0);
    if (!$forzar && ($ahora - $ultimoChequeo) < 60 && !empty($_SESSION['nombre'])) {
        return obtenerUsuarioSesion() ?? $usuario;
    }

    try {
        $stmt = $pdo->prepare('SELECT nombre, apellido_paterno, apellido_materno, correo_institucional, estado FROM usuarios WHERE numero_identificador = :identificador AND id_rol = :rol LIMIT 1');
        $stmt->execute([':identificador' => $identificador, ':rol' => $rol]);
        $actual = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($actual)) {
            return $usuario;
        }

        if (isset($actual['estado']) && strtolower((string) $actual['estado']) !== 'activo') {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            redirigirLogin();
        }

        $_SESSION['nombre'] = (string) $actual['nombre'];
        $_SESSION['apellido_paterno'] = (string) $actual['apellido_paterno'];
        $_SESSION['apellido_materno'] = (string) ($actual['apellido_materno'] ?? '');
        $_SESSION['correo'] = (string) $actual['correo_institucional'];
        $_SESSION['identidad_verificada_ts'] = $ahora;

        return obtenerUsuarioSesion() ?? $usuario;
    } catch (PDOException $e) {
        error_log('[BD Error] No se pudo sincronizar la identidad de la sesión: ' . $e->getMessage());
        return $usuario;
    }
}

/**
 * Libera de forma no bloqueante el cerrojo de sesión PHP en peticiones GET
 * para permitir navegación paralela instantánea y evitar bloqueos en cola.
 */
function liberarBloqueoSesionLectura(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
}

/**
 * Exige que la sesión esté autenticada y corresponda exactamente al rol especificado.
 * Las sesiones sin acceso se redirigen en navegación HTML o reciben 403
 * en peticiones de operación y API.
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
        $paneles = [
            1 => 'coordinador/PanelCoordinador.php',
            2 => 'docentes/panel_docente.php',
            3 => 'estudiante/mi_informacion.php',
        ];
        if (isset($paneles[$rolActual])) {
            $metodo = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
            $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
            $peticionAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
            $peticionApi = isset($_GET['api']) || isset($_GET['accion'])
                || isset($_GET['exportar']) || isset($_GET['exportar_asig'])
                || isset($_GET['formato']) || isset($_GET['plantilla']);
            $aceptaHtml = $accept === '' || str_contains($accept, 'text/html') || str_contains($accept, '*/*');

            if (in_array($metodo, ['GET', 'HEAD'], true) && $aceptaHtml && !$peticionAjax && !$peticionApi) {
                $rutaRaiz = substr(obtenerRutaLogin(), 0, -strlen('login.php'));
                header('Location: ' . $rutaRaiz . $paneles[$rolActual], true, 302);
                exit;
            }

            http_response_code(403);
            if (str_contains($accept, 'application/json') || $peticionAjax || isset($_GET['api'])) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['error' => 'Acceso denegado'], JSON_UNESCAPED_UNICODE);
            } else {
                header('Content-Type: text/plain; charset=UTF-8');
                echo 'Acceso denegado';
            }
            exit;
        }
        redirigirLogin();
    }

    $usuario = obtenerUsuarioSesion();
    if ($usuario === null) {
        redirigirLogin();
    }

    return $usuario;
}

if (!function_exists('obtenerVersionRecurso')) {
    /**
     * Retorna el timestamp de modificación de un recurso para evitar caché del navegador.
     */
    function obtenerVersionRecurso(string $rutaFisica): string {
        if (is_file($rutaFisica)) {
            $mtime = filemtime($rutaFisica);
            if ($mtime !== false) {
                return (string) $mtime;
            }
        }
        return '1.0';
    }
}
