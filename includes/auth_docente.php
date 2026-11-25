<?php
/**
 * Guardia de Seguridad para el Docente (Rol 2) - ASISTENCIA QR
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Exige que el usuario tenga sesión activa y rol 2 (Docente)
$usuarioSesion = requerirRol(2);
require_once __DIR__ . '/../config/conexion.php';
$usuarioSesion = sincronizarIdentidadUsuarioSesion($pdo, $usuarioSesion);
