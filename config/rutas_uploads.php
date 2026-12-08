<?php
/**
 * ASISTENCIA QR - Configuración Centralizada de Rutas de Subida (Uploads)
 * Archivo: config/rutas_uploads.php
 *
 * Responsabilidad: Definir un único punto de almacenamiento (uploads/) para
 * materiales didácticos PLE, entregas de alumnos y fotografías de perfil.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

if (!defined('UPLOADS_DIR_BASE')) {
    define('UPLOADS_DIR_BASE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads');
}
if (!defined('UPLOADS_REL_MATERIALES')) {
    define('UPLOADS_REL_MATERIALES', 'uploads/materiales');
}
if (!defined('UPLOADS_REL_ENTREGAS')) {
    define('UPLOADS_REL_ENTREGAS', 'uploads/entregas');
}
if (!defined('UPLOADS_REL_ALUMNOS')) {
    define('UPLOADS_REL_ALUMNOS', 'uploads/alumnos');
}
if (!defined('UPLOADS_DIR_MATERIALES')) {
    define('UPLOADS_DIR_MATERIALES', UPLOADS_DIR_BASE . DIRECTORY_SEPARATOR . 'materiales');
}
if (!defined('UPLOADS_DIR_ENTREGAS')) {
    define('UPLOADS_DIR_ENTREGAS', UPLOADS_DIR_BASE . DIRECTORY_SEPARATOR . 'entregas');
}
if (!defined('UPLOADS_DIR_ALUMNOS')) {
    define('UPLOADS_DIR_ALUMNOS', UPLOADS_DIR_BASE . DIRECTORY_SEPARATOR . 'alumnos');
}

if (!function_exists('asegurarDirectorioUpload')) {
    /**
     * Crea el subdirectorio destino si no existe y devuelve su ruta física normalizada.
     */
    function asegurarDirectorioUpload(string $directorioFisico, int $permisos = 0755): ?string
    {
        if (!is_dir($directorioFisico) && !mkdir($directorioFisico, $permisos, true) && !is_dir($directorioFisico)) {
            return null;
        }

        $rutaReal = realpath($directorioFisico);
        return $rutaReal !== false ? $rutaReal : null;
    }
}

if (!function_exists('construirRutaRelativaUpload')) {
    /**
     * Construye la ruta relativa estándar (con '/') para almacenar en la base de datos.
     */
    function construirRutaRelativaUpload(string $subcarpetaRelativa, string $nombreArchivo): string
    {
        $base = rtrim(str_replace('\\', '/', $subcarpetaRelativa), '/');
        $archivo = ltrim(str_replace('\\', '/', $nombreArchivo), '/');

        return $base . '/' . $archivo;
    }
}

if (!function_exists('resolverFotoAlumnoUpload')) {
    /**
     * Resuelve de forma segura la fotografía de un alumno dentro de uploads/alumnos/.
     *
     * @return array{nombre:string, ruta_fisica:string, ruta_relativa:string, url:string}|null
     */
    function resolverFotoAlumnoUpload(?string $rutaGuardada, string $prefijoWebRaiz): ?array
    {
        $valor = trim((string) $rutaGuardada);
        if ($valor === '') {
            return null;
        }

        $nombreArchivo = basename($valor);
        if ($nombreArchivo === '' || $nombreArchivo === '.' || $nombreArchivo === '..') {
            return null;
        }

        $dirReal = realpath(UPLOADS_DIR_ALUMNOS);
        if ($dirReal === false) {
            return null;
        }

        $rutaFisica = realpath($dirReal . DIRECTORY_SEPARATOR . $nombreArchivo);
        if (
            $rutaFisica === false
            || strpos($rutaFisica, $dirReal . DIRECTORY_SEPARATOR) !== 0
            || !is_file($rutaFisica)
        ) {
            return null;
        }

        $version = function_exists('obtenerVersionRecurso')
            ? (string) obtenerVersionRecurso($rutaFisica)
            : (string) (@filemtime($rutaFisica) ?: '1');
        $rutaRelativa = construirRutaRelativaUpload(UPLOADS_REL_ALUMNOS, $nombreArchivo);
        $prefijoLimpio = rtrim(str_replace('\\', '/', $prefijoWebRaiz), '/');
        $prefijoWeb = $prefijoLimpio !== '' ? ($prefijoLimpio . '/') : '';

        return [
            'nombre'        => $nombreArchivo,
            'ruta_fisica'   => $rutaFisica,
            'ruta_relativa' => $rutaRelativa,
            'url'           => $prefijoWeb . UPLOADS_REL_ALUMNOS . '/' . rawurlencode($nombreArchivo) . '?v=' . rawurlencode($version),
        ];
    }
}
