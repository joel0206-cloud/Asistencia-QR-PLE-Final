<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ConsultasDocentes.php
 * Responsabilidad: Consultas y operaciones de lectura a la base de datos para el módulo de docentes.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

/**
 * Verifica la existencia del rol docente en la base de datos.
 */
function verificarRolDocente(PDO $pdo): array
{
    $rolDocente = [
        'disponible' => false,
        'nombre' => NOMBRE_ROL_DOCENTE,
    ];

    try {
        $stmtRol = $pdo->prepare('SELECT id_rol, nombre FROM roles WHERE id_rol = :id LIMIT 1');
        $stmtRol->execute([':id' => ID_ROL_DOCENTE]);
        $filaRol = $stmtRol->fetch();

        if ($filaRol !== false) {
            $rolDocente['disponible'] = true;
            if (!empty($filaRol['nombre'])) {
                $rolDocente['nombre'] = (string) $filaRol['nombre'];
            }
        }
    } catch (PDOException $e) {
        error_log('[AltaDocentes] Error al consultar rol: ' . $e->getMessage());
        $rolDocente['disponible'] = false;
    }

    return $rolDocente;
}

/**
 * Obtiene el nombre de la base de datos activa.
 */
function obtenerNombreBaseDatos(PDO $pdo): string
{
    try {
        $stmtDb = $pdo->query('SELECT DATABASE() AS db_actual');
        $filaDb = $stmtDb ? $stmtDb->fetch(PDO::FETCH_ASSOC) : null;
        return ($filaDb && !empty($filaDb['db_actual'])) ? (string) $filaDb['db_actual'] : 'asistencia_qr';
    } catch (Throwable $e) {
        return 'asistencia_qr';
    }
}

/**
 * Obtiene todos los docentes registrados con rol docente (id_rol = 2).
 */
function obtenerTodosDocentes(PDO $pdo): array
{
    try {
        $stmtTodos = $pdo->query(
            'SELECT numero_docente, nombre, apellido_paterno, apellido_materno, correo_institucional, telefono, estado, fecha_registro
               FROM usuarios
              WHERE id_rol = 2
           ORDER BY fecha_registro DESC, nombre ASC'
        );
        return $stmtTodos ? $stmtTodos->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (PDOException $e) {
        error_log('[AltaDocentes] Error al obtener docentes: ' . $e->getMessage());
        return [];
    }
}
