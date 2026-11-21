<?php
/**
 * Guardia de Seguridad para el Coordinador (Rol 1) - ASISTENCIA QR
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Exige que el usuario tenga sesión activa y rol 1 (Coordinador)
$usuarioSesion = requerirRol(1);
require_once __DIR__ . '/../config/conexion.php';
$usuarioSesion = sincronizarIdentidadUsuarioSesion($pdo, $usuarioSesion);

if (!function_exists('obtenerVersionRecurso')) {
    /**
     * Obtiene la marca de tiempo Unix de un archivo físico para invalidación de caché.
     * Comprueba mediante is_file() y filemtime() de forma segura.
     *
     * @param string $rutaFisica Ruta absoluta en el sistema de archivos
     * @return string Marca de tiempo Unix o versión de respaldo '1.0'
     */
    function obtenerVersionRecurso(string $rutaFisica): string
    {
        if (is_file($rutaFisica)) {
            $mtime = filemtime($rutaFisica);
            if ($mtime !== false) {
                return (string) $mtime;
            }
        }
        return '1.0';
    }
}
