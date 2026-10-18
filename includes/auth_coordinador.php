<?php
/**
 * Guardia de Seguridad para el Coordinador (Rol 1) - ASISTENCIA QR
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

// Exige que el usuario tenga sesión activa y rol 1 (Coordinador)
$usuarioSesion = requerirRol(1);
