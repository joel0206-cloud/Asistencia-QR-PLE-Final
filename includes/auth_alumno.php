<?php
/**
 * Guardia de Seguridad para el Estudiante - ASISTENCIA QR / PLE
 * Compatible con el contrato de sesión de login.php y estudiante/mi_informacion.php
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

iniciarSesionSegura();

if (!estaAutenticado()) {
    redirigirLogin();
}

$usuarioSesion = obtenerUsuarioSesion();
if ($usuarioSesion === null) {
    redirigirLogin();
}

$esRolAlumno = ($usuarioSesion['id_rol'] === 3)
    || (isset($_SESSION['rol_nombre']) && strtolower(trim((string) $_SESSION['rol_nombre'])) === 'alumno')
    || (!empty($_SESSION['matricula']) && empty($_SESSION['numero_docente']));

if (!$esRolAlumno) {
    redirigirLogin();
}
